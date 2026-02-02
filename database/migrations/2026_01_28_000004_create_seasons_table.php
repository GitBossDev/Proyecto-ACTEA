<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crear tabla de temporadas (verano, invierno, etc.)
     */
    public function up(): void
    {
        Schema::create('seasons', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique()->comment('Nombre técnico (summer, winter)');
            $table->string('label', 100)->comment('Etiqueta visible (Verano, Invierno)');
            $table->timestamps();
        });
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        Schema::dropIfExists('seasons');
    }
};
