<?php

namespace App\Console\Commands;

use App\Modules\InstitutionalAccess\AccountAccessLock;
use App\Modules\InstitutionalAccess\InstitutionalEmail;
use App\Modules\InstitutionalAccess\LocalPasswordCustody;
use App\Modules\InstitutionalAccess\TeacherLinkAdministration;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class AuthorizeInstitutionalAccount extends Command
{
    protected $signature = 'exam-omr:authorize-account {user_id} {operation}';

    protected $description = 'Registra una decisión institucional autorizada mediante la conexión de custodia';

    public function handle(LocalPasswordCustody $custody): int
    {
        $id = filter_var($this->argument('user_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $operation = $this->argument('operation');
        if (PHP_SAPI !== 'cli' || ! $this->input->isInteractive() || $id === false
            || ! in_array($operation, ['activate', 'suspend', 'revoke', 'bootstrap-admin'], true)) {
            $this->error('Se requiere un ID válido, una operación autorizada y una terminal interactiva.');

            return self::FAILURE;
        }

        try {
            $db = DB::connection();
            if (! $custody->allows($db)) {
                $this->error('Se requiere la conexión de custodia local.');

                return self::FAILURE;
            }

            $evidence = [
                'approver_reference' => trim((string) $this->ask('Referencia del aprobador institucional')),
                'custodian_reference' => trim((string) $this->ask('Referencia del custodio independiente')),
                'approval_reference' => trim((string) $this->ask('Referencia de autorización y verificación de identidad')),
                'reason' => trim((string) $this->ask('Motivo autorizado')),
            ];
            foreach ($evidence as $key => $value) {
                if ($value === '' || mb_strlen($value) > ($key === 'reason' ? 500 : 200)) {
                    $this->error('Se requieren motivo y referencias de evidencia válidos.');

                    return self::FAILURE;
                }
            }

            $changed = $db->transaction(function () use ($db, $id, $operation, $evidence): bool {
                if ($db->getDriverName() === 'pgsql') {
                    if ($operation === 'bootstrap-admin') {
                        if (! in_array($db->scalar('show transaction_isolation'), ['read committed', 'repeatable read'], true)) {
                            throw new \RuntimeException('Aislamiento no admitido para el bootstrap.');
                        }
                    } else {
                        $db->statement('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
                    }
                }
                $institution = $db->table('institutions')->where('code', config('cuaderno.institution_code'))->lockForUpdate()->first();
                AccountAccessLock::acquire($db, $id);
                $user = $db->table('users')->where('id', $id)->lockForUpdate()->first();
                if (! $institution || ! $user) {
                    return false;
                }

                $previous = $user->access_status;
                $status = match ($operation) {
                    'activate' => in_array($previous, ['pending', 'suspended'], true) ? 'active' : null,
                    'suspend' => $previous === 'active' ? 'suspended' : null,
                    'revoke' => in_array($previous, ['pending', 'active', 'suspended'], true) ? 'revoked' : null,
                    'bootstrap-admin' => in_array($previous, ['pending', 'active'], true) ? 'active' : null,
                };
                if ($status === null || ($status === 'active'
                    && (! InstitutionalEmail::allows($user->email)
                        || $user->email !== InstitutionalEmail::normalize($user->email)
                        || ! in_array($user->remember_token, [null, ''], true)))) {
                    return false;
                }

                $grants = $db->table('institutional_permission_grants')->where('institution_id', $institution->id)
                    ->where('permission', TeacherLinkAdministration::PERMISSION);
                $accountGrant = (clone $grants)->where('user_id', $id)->whereNull('revoked_at');
                $accountGrant->lockForUpdate()->first();
                $now = now();
                if ($operation === 'bootstrap-admin') {
                    if ($grants->exists()) {
                        return false;
                    }

                    $db->table('institutional_permission_grants')->insert([
                        'institution_id' => $institution->id, 'user_id' => $id,
                        'permission' => TeacherLinkAdministration::PERMISSION,
                        'approval_reference' => $evidence['approval_reference'], 'granted_at' => $now, 'is_initial' => true,
                    ]);
                }
                if ($status === 'revoked') {
                    $accountGrant->update(['revoked_at' => $now]);
                }

                $db->table('users')->where('id', $id)->update(['access_status' => $status, 'updated_at' => $now]);
                $db->table('sessions')->where('user_id', $id)->delete();
                $db->table('institutional_account_audits')->insert($evidence + [
                    'institution_id' => $institution->id, 'user_id' => $id, 'operation' => $operation,
                    'previous_status' => $previous, 'resulting_status' => $status, 'occurred_at' => $now,
                ]);

                return true;
            });
        } catch (\RuntimeException) {
            $this->error('No se completó la operación custodial.');

            return self::FAILURE;
        }

        if (! $changed) {
            $this->error('La cuenta, la institución o la transición no cumplen las condiciones.');

            return self::FAILURE;
        }

        $this->info('Operación institucional registrada.');

        return self::SUCCESS;
    }
}
