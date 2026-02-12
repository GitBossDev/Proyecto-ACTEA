<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ActivityCategorySeeder extends Seeder
{
    /**
     * Poblar categorías de actividades predeterminadas
     * 
     * Estas categorías son fijas y no deben ser editadas desde el CMS
     * Solo sirven para categorizar "other_activities"
     */
    public function run(): void
    {
        // Verificar si ya existen categorías
        $existingCount = DB::table('activity_categories')->count();
        
        if ($existingCount > 0) {
            $this->command->info('Las categorías de actividades ya existen. Omitiendo seeder.');
            return;
        }
        
        // Insertar las 4 categorías predeterminadas
        DB::table('activity_categories')->insert([
            [
                'name' => 'Negocios locales',
                'name_en' => 'Buy local',
                'slug' => 'negocios-locales',
                'order' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Donde alojarse',
                'name_en' => 'Where to stay',
                'slug' => 'donde-alojarse',
                'order' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Gastronomía',
                'name_en' => 'Food and drink',
                'slug' => 'gastronomia',
                'order' => 3,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Cultura',
                'name_en' => 'Culture',
                'slug' => 'cultura',
                'order' => 4,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
        
        $this->command->info('4 categorías de actividades creadas exitosamente.');
    }
}
