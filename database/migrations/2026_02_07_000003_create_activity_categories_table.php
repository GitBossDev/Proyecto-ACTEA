<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Crear tabla de categorías de actividades
     * Tabla de solo consulta con categorías predeterminadas
     */
    public function up(): void
    {
        Schema::create('activity_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Nombre de la categoría en español');
            $table->string('name_en')->comment('Nombre de la categoría en inglés');
            $table->string('slug')->unique()->comment('URL amigable');
            $table->unsignedInteger('order')->comment('Orden de visualización (1-4)');
            $table->timestamps();

            // Índices para búsquedas y ordenamiento
            $table->index('slug');
            $table->index('order');
        });
        
        // Poblar categorías predeterminadas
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
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_categories');
    }
};
