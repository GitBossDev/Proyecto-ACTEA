<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crear tabla de tipos de ruta (senderismo, ciclismo, etc.)
     */
    public function up(): void
    {
        Schema::create('route_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique()->comment('Nombre técnico (hiking, cycling)');
            $table->string('label', 100)->comment('Etiqueta visible (Senderismo, Ciclismo)');
            $table->timestamps();
        });
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        Schema::dropIfExists('route_types');
    }
};
