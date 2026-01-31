<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crear tabla pivot: tipos de ruta asociados a rutas
     * Una ruta puede ser de varios tipos (senderismo + ciclismo)
     */
    public function up(): void
    {
        Schema::create('route_route_type', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_id')->constrained()->cascadeOnDelete();
            $table->foreignId('route_type_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            // Índices
            $table->index(['route_id', 'route_type_id']);
            $table->index(['route_type_id', 'route_id']);
        });
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        Schema::dropIfExists('route_route_type');
    }
};
