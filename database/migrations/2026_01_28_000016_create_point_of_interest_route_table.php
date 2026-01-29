<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crear tabla pivot: puntos de interés asociados a rutas
     */
    public function up(): void
    {
        Schema::create('point_of_interest_route', function (Blueprint $table) {
            $table->id();
            $table->foreignId('point_of_interest_id')->constrained('points_of_interest')->cascadeOnDelete();
            $table->foreignId('route_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('order')->default(0)->comment('Orden del punto en la ruta');
            $table->timestamps();

            // Índices
            $table->index(['route_id', 'order']);
            $table->index(['point_of_interest_id', 'route_id'], 'poi_route_poi_route');
        });
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        Schema::dropIfExists('point_of_interest_route');
    }
};
