<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Llamar al seeder de usuario administrador
        $this->call([
            AdminUserSeeder::class,
        ]);

        // Descomentar para crear usuarios de prueba adicionales
        // User::factory(10)->create();
    }
}
