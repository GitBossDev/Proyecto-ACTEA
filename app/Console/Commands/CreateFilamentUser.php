<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateFilamentUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'create:filament-user';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Crea un nuevo usuario de Filament con selección de rol (admin o creator)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('🚀 Creación de Usuario de Filament');
        $this->newLine();

        // Solicitar nombre
        $name = $this->ask('Nombre completo');
        if (empty($name)) {
            $this->error('❌ El nombre es obligatorio');
            return self::FAILURE;
        }

        // Solicitar email con validación
        $email = $this->ask('Email');
        $validator = Validator::make(['email' => $email], [
            'email' => ['required', 'email', 'unique:users,email'],
        ]);

        if ($validator->fails()) {
            $this->error('❌ Email inválido o ya existe en el sistema');
            foreach ($validator->errors()->all() as $error) {
                $this->line("  • {$error}");
            }
            return self::FAILURE;
        }

        // Solicitar contraseña
        $password = $this->secret('Contraseña (mínimo 8 caracteres)');
        if (empty($password) || strlen($password) < 8) {
            $this->error('❌ La contraseña debe tener al menos 8 caracteres');
            return self::FAILURE;
        }

        // Seleccionar rol mediante menú
        $this->newLine();
        $role = $this->choice(
            'Rol del usuario',
            [
                'admin' => '🔴 Administrador (puede aprobar/publicar contenido)',
                'creator' => '🔵 Editor/Creador (solo puede crear borradores)',
            ],
            'creator'
        );

        // Confirmar si el usuario estará activo
        $isActive = $this->confirm('¿Usuario activo?', true);

        // Crear usuario
        try {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'role' => $role,
                'is_active' => $isActive,
                'email_verified_at' => now(),
            ]);

            $this->newLine();
            $this->info('✅ Usuario creado exitosamente');
            $this->table(
                ['Campo', 'Valor'],
                [
                    ['ID', $user->id],
                    ['Nombre', $user->name],
                    ['Email', $user->email],
                    ['Rol', $role === 'admin' ? '🔴 Administrador' : '🔵 Editor/Creador'],
                    ['Estado', $isActive ? '✅ Activo' : '❌ Inactivo'],
                ]
            );

            $this->newLine();
            $this->info("🌐 Puede iniciar sesión en: http://localhost/admin/login");

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error('❌ Error al crear usuario: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}
