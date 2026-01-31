<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crear tabla de actividades disponibles en las rutas
     */
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique()->comment('Nombre técnico');
            $table->string('label', 100)->comment('Etiqueta visible');
            $table->string('icon', 50)->nullable()->comment('Icono representativo');
            $table->timestamps();
        });
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
