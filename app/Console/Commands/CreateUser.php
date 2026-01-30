<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateUser extends Command
{
    protected $signature = 'user:create
                            {--name= : Nombre del usuario}
                            {--email= : Email del usuario}
                            {--password= : Contraseña del usuario}
                            {--role=editor : Rol del usuario (admin o editor)}';

    protected $description = 'Crear un nuevo usuario (admin o editor)';

    public function handle(): int
    {
        $name = $this->option('name') ?? $this->ask('Nombre del usuario');
        $email = $this->option('email') ?? $this->ask('Email del usuario');
        $password = $this->option('password') ?? $this->secret('Contraseña');
        $role = $this->option('role') ?? $this->choice(
            'Rol del usuario',
            ['admin', 'editor'],
            'editor'
        );

        // Validar datos
        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => $role,
        ], [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|in:admin,editor',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return self::FAILURE;
        }

        try {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'role' => $role,
                'is_active' => true,
            ]);

            $this->newLine();
            $this->info('✅ Usuario creado exitosamente:');
            $this->table(
                ['Campo', 'Valor'],
                [
                    ['ID', $user->id],
                    ['Nombre', $user->name],
                    ['Email', $user->email],
                    ['Rol', $user->role],
                    ['Estado', $user->is_active ? 'Activo' : 'Inactivo'],
                ]
            );

            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error('Error al crear usuario: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}

