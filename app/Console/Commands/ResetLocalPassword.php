<?php

namespace App\Console\Commands;

use App\Modules\InstitutionalAccess\LocalPasswordCustody;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class ResetLocalPassword extends Command
{
    protected $signature = 'exam-omr:reset-local-password {user_id}';

    protected $description = 'Restablece la contraseña de una cuenta local verificada por el custodio';

    public function handle(LocalPasswordCustody $custody): int
    {
        $id = filter_var($this->argument('user_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (PHP_SAPI !== 'cli' || ! $this->input->isInteractive() || $id === false) {
            $this->error('Se requiere una terminal interactiva y un ID de usuario válido.');

            return self::FAILURE;
        }

        try {
            $db = DB::connection();
            if (! $custody->allows($db)) {
                $this->error('Se requiere la conexión de custodia local.');

                return self::FAILURE;
            }

            $password = $this->secret('Nueva contraseña', false);
            $confirmation = $this->secret('Confirma la nueva contraseña', false);
            if (! is_string($password) || strlen($password) < 12 || strlen($password) > 72 || $password !== $confirmation) {
                $this->error('La contraseña debe coincidir y contener entre 12 y 72 bytes.');

                return self::FAILURE;
            }

            $changed = $db->transaction(function () use ($db, $id, $password): bool {
                $user = $db->table('users')->where('id', $id)->lockForUpdate()->first(['email']);
                if (! $user) {
                    return false;
                }
                $db->table('users')->where('id', $id)->update([
                    'password' => Hash::make($password), 'remember_token' => null, 'updated_at' => now(),
                ]);
                $db->table('sessions')->where('user_id', $id)->delete();
                $db->table('password_reset_tokens')->where('email', $user->email)->delete();

                return true;
            });
        } catch (\RuntimeException) {
            $this->error('No se completó el restablecimiento.');

            return self::FAILURE;
        }

        if (! $changed) {
            $this->error('La cuenta local no existe.');

            return self::FAILURE;
        }

        $this->info('Contraseña restablecida y sesiones anteriores revocadas.');

        return self::SUCCESS;
    }
}
