<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crear tabla de rutas (senderismo, ciclismo, etc.)
     */
    public function up(): void
    {
        Schema::create('routes', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Nombre de la ruta');
            $table->string('slug')->unique()->comment('URL amigable');
            $table->text('description')->nullable()->comment('Descripción detallada');
            $table->decimal('distance_km', 8, 2)->nullable()->comment('Distancia en kilómetros');
            $table->decimal('duration_hours', 5, 1)->nullable()->comment('Duración estimada en horas');
            $table->enum('difficulty', ['facil', 'moderada', 'dificil'])->default('moderada')->comment('Nivel de dificultad');
            $table->unsignedInteger('elevation_positive')->nullable()->comment('Desnivel positivo en metros');
            $table->unsignedInteger('elevation_negative')->nullable()->comment('Desnivel negativo en metros');
            $table->unsignedInteger('max_altitude')->nullable()->comment('Altitud máxima en metros');
            $table->unsignedInteger('min_altitude')->nullable()->comment('Altitud mínima en metros');
            $table->enum('status', ['borrador', 'pendiente', 'publicado'])->default('borrador')->comment('Estado de publicación');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete()->comment('Usuario creador');
            $table->timestamps();
            $table->softDeletes();

            // Índices para búsquedas y filtros
            $table->index('slug');
            $table->index('status');
            $table->index('difficulty');
            $table->index('user_id');
        });
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        Schema::dropIfExists('routes');
    }
};
