<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crear tabla pivot: recursos asociados a rutas
     * Una ruta puede tener múltiples recursos (hero, gallery, gpx)
     */
    public function up(): void
    {
        Schema::create('resource_route', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resource_id')->constrained()->cascadeOnDelete();
            $table->foreignId('route_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['hero', 'gallery', 'gpx'])->default('gallery')->comment('Tipo de relación');
            $table->unsignedInteger('order')->default(0)->comment('Orden en la galería');
            $table->timestamps();

            // Índices
            $table->index(['route_id', 'type']);
            $table->index(['resource_id', 'route_id']);
        });
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        Schema::dropIfExists('resource_route');
    }
};
