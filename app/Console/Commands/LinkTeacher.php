<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Modules\InstitutionalAccess\TeacherAdminConnection;
use App\Modules\InstitutionalAccess\TeacherLinkAdministration;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

final class LinkTeacher extends Command
{
    protected $signature = 'cuaderno:link-teacher {operator_id?} {user_id?} {teacher_id?} {--revoke} {--check}';

    protected $description = 'Crea o revoca un vínculo docente con autorización y evidencia institucional';

    public function handle(TeacherLinkAdministration $administration, TeacherAdminConnection $connections): int
    {
        if ($this->option('check')) {
            try {
                $db = $connections->open();
                $identity = $db->selectOne('select current_database() as database, current_user as role');
                $this->line(json_encode($identity, JSON_THROW_ON_ERROR));

                return self::SUCCESS;
            } catch (\RuntimeException) {
                $this->error('La conexión administrativa CLI no está disponible.');

                return self::FAILURE;
            }
        }

        $ids = Validator::make($this->arguments(), [
            'operator_id' => 'required|integer|min:1',
            'user_id' => 'required|integer|min:1',
            'teacher_id' => ['required', 'regex:/\A[1-9][0-9]{0,39}\z/'],
        ]);
        if ($ids->fails() || ! $this->input->isInteractive()) {
            $this->error('Usa identificadores válidos y una terminal interactiva.');

            return self::FAILURE;
        }

        try {
            $db = $connections->open();
            $operator = User::on($db->getName())->find($this->argument('operator_id'));
        } catch (\RuntimeException) {
            $this->error('La conexión administrativa CLI no está disponible.');

            return self::FAILURE;
        }
        $password = $this->secret('Contraseña del operador', false);
        if (! $operator?->hasInstitutionalAccess() || ! is_string($password) || ! Hash::check($password, $operator->password)) {
            $this->error('No se pudo autenticar al operador.');

            return self::FAILURE;
        }

        $evidence = [
            'official_record_reference' => trim((string) $this->ask('Referencia del registro oficial de CuadernoNota')),
            'school_confirmation_reference' => trim((string) $this->ask('Referencia de la confirmación del colegio')),
            'reason' => trim((string) $this->ask('Motivo')),
        ];

        try {
            $recorded = $administration->change($db, $operator, (string) (int) $this->argument('user_id'),
                $this->argument('teacher_id'), $evidence, (bool) $this->option('revoke'));
        } catch (AuthorizationException) {
            $this->error('El operador carece de autorización para este vínculo.');

            return self::FAILURE;
        } catch (QueryException) {
            $this->error('No se pudo guardar la operación y su auditoría.');

            return self::FAILURE;
        }

        if (! $recorded) {
            $this->error('Verifica la evidencia, la cuenta y el estado del vínculo.');

            return self::FAILURE;
        }

        $this->info('Operación y auditoría registradas.');

        return self::SUCCESS;
    }
}
