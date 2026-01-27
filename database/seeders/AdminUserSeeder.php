<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Crear usuario administrador por defecto
        // IMPORTANTE: Cambiar estos datos en producción
        User::create([
            'name' => 'Administrador ACTEA',
            'email' => 'admin@actea.com',
            'password' => Hash::make('password'), // Cambiar en producción
            'email_verified_at' => now(),
        ]);

        // Puedes crear más usuarios de prueba aquí si lo necesitas
        User::create([
            'name' => 'Usuario de Prueba',
            'email' => 'test@actea.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);
    }
}
