<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crear tabla pivot: recursos asociados a puntos de interés
     */
    public function up(): void
    {
        Schema::create('point_of_interest_resource', function (Blueprint $table) {
            $table->id();
            $table->foreignId('point_of_interest_id')->constrained('points_of_interest')->cascadeOnDelete();
            $table->foreignId('resource_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('order')->default(0)->comment('Orden en la galería');
            $table->timestamps();

            // Índices
            $table->index('point_of_interest_id', 'poi_resource_poi_id');
            $table->index(['resource_id', 'point_of_interest_id'], 'poi_resource_resource_poi');
        });
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        Schema::dropIfExists('point_of_interest_resource');
    }
};
