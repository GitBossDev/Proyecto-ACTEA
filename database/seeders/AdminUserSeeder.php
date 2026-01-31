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
        User::create([
            'name' => 'Admin ACTEA',
            'email' => 'admin@actea.com',
            'password' => Hash::make('Actea@2026'),
            'email_verified_at' => now(),
            'role' => 'admin', // Asegurar que sea administrador
            'active' => true,
        ]);
    }
}
