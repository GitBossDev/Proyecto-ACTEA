<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crear tabla de páginas estáticas (sobre nosotros, contacto, etc.)
     */
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['about', 'contact', 'services', 'other'])->comment('Tipo de página');
            $table->string('title')->comment('Título de la página');
            $table->string('slug')->unique()->comment('URL amigable');
            $table->longText('content')->comment('Contenido HTML de la página');
            $table->enum('status', ['borrador', 'pendiente', 'publicado'])->default('borrador')->comment('Estado de publicación');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete()->comment('Usuario creador');
            $table->timestamps();
            $table->softDeletes();

            // Índices para búsquedas
            $table->index('slug');
            $table->index('type');
            $table->index('status');
        });
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
