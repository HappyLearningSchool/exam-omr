<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Modules\InstitutionalAccess\InstitutionalEmail;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Validator;

final class CreateLocalUser extends Command
{
    protected $signature = 'exam-omr:create-user {email} {name}';

    protected $description = 'Crea una cuenta local sin acceso académico hasta verificar su vínculo docente';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Ejecuta el comando en una terminal interactiva.');

            return self::FAILURE;
        }

        $validator = Validator::make([
            'email' => InstitutionalEmail::normalize($this->argument('email')),
            'name' => $this->argument('name'),
            'password' => $this->secret('Contraseña', false),
            'password_confirmation' => $this->secret('Repite la contraseña', false),
        ], [
            'email' => 'required|email|max:255',
            'name' => 'required|string|max:255',
            'password' => 'required|string|min:12|confirmed',
        ]);

        if ($validator->fails() || ! InstitutionalEmail::allows($validator->getData()['email']) || strlen((string) $validator->getData()['password']) > 72) {
            $this->error('Verifica correo, nombre y contraseña. La contraseña debe coincidir, tener 12 caracteres como mínimo y ocupar hasta 72 bytes.');

            return self::FAILURE;
        }

        try {
            User::create($validator->safe()->only(['email', 'name', 'password']));
        } catch (UniqueConstraintViolationException) {
            $this->error('Ya existe una cuenta con ese correo.');

            return self::FAILURE;
        }

        $this->info('Cuenta local creada. El acceso queda pendiente de autorización institucional.');

        return self::SUCCESS;
    }
}
