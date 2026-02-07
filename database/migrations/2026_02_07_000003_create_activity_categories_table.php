<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crear tabla de categorías de actividades
     */
    public function up(): void
    {
        Schema::create('activity_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Nombre de la categoría');
            $table->string('name_en')->nullable()->comment('Nombre en inglés');
            $table->string('slug')->unique()->comment('URL amigable');
            $table->longText('description')->comment('Descripción de la categoría');
            $table->longText('description_en')->nullable()->comment('Descripción en inglés');
            $table->unsignedInteger('order')->default(0)->comment('Orden de visualización');
            $table->enum('status', ['borrador', 'pendiente', 'publicado'])->default('borrador')->comment('Estado de publicación');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete()->comment('Usuario creador');
            $table->timestamps();
            $table->softDeletes();

            // Índices para búsquedas y ordenamiento
            $table->index('slug');
            $table->index('order');
            $table->index('status');
        });
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_categories');
    }
};
