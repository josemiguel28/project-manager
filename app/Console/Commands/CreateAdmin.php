<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin {--name= : Nombre del usuario} {--email= : Correo electrónico}';

    protected $description = 'Crea o actualiza el usuario administrador único de la aplicación';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Nombre', 'Admin');
        $email = $this->option('email') ?: $this->ask('Correo electrónico');
        $password = $this->secret('Contraseña (mínimo 8 caracteres)');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::updateOrCreate(
            ['email' => strtolower(trim($email))],
            [
                'name' => trim($name),
                'password' => $password,
                'email_verified_at' => now(),
            ],
        );

        $this->info("Usuario listo: {$user->email}");

        return self::SUCCESS;
    }
}
