<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crear tabla de puntos de interés
     */
    public function up(): void
    {
        Schema::create('points_of_interest', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Nombre del punto de interés');
            $table->string('slug')->unique()->comment('URL amigable');
            $table->text('description')->nullable()->comment('Descripción detallada');
            $table->decimal('latitude', 10, 8)->comment('Latitud GPS');
            $table->decimal('longitude', 11, 8)->comment('Longitud GPS');
            $table->enum('status', ['borrador', 'pendiente', 'publicado'])->default('borrador')->comment('Estado de publicación');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete()->comment('Usuario creador');
            $table->timestamps();
            $table->softDeletes();

            // Índices para búsquedas
            $table->index('slug');
            $table->index('status');
            $table->index(['latitude', 'longitude']);
        });
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        Schema::dropIfExists('points_of_interest');
    }
};
