<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crear tabla de otras actividades (negocios locales)
     */
    public function up(): void
    {
        Schema::create('other_activities', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Nombre de la actividad/negocio');
            $table->string('slug')->unique()->comment('URL amigable');
            $table->longText('description')->comment('Descripción de la actividad');
            $table->longText('description_en')->nullable()->comment('Descripción en inglés');
            $table->string('category', 100)->comment('Categoría de la actividad');
            $table->string('category_en', 100)->nullable()->comment('Categoría en inglés');
            $table->unsignedInteger('category_order')->default(0)->comment('Orden de la categoría');
            $table->enum('status', ['borrador', 'pendiente', 'publicado'])->default('borrador')->comment('Estado de publicación');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete()->comment('Usuario creador');
            $table->timestamps();
            $table->softDeletes();

            // Índices para búsquedas y ordenamiento
            $table->index('slug');
            $table->index('category');
            $table->index('category_order');
            $table->index('status');
        });
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        Schema::dropIfExists('other_activities');
    }
};
