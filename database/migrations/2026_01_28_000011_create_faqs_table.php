<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crear tabla de preguntas frecuentes (FAQs)
     */
    public function up(): void
    {
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question')->comment('Pregunta');
            $table->text('answer')->comment('Respuesta');
            $table->string('category', 100)->comment('Categoría de la pregunta');
            $table->unsignedInteger('category_order')->default(0)->comment('Orden de la categoría');
            $table->unsignedInteger('question_order')->default(0)->comment('Orden de la pregunta dentro de la categoría');
            $table->enum('status', ['borrador', 'pendiente', 'publicado'])->default('borrador')->comment('Estado de publicación');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete()->comment('Usuario creador');
            $table->timestamps();
            $table->softDeletes();

            // Índices para búsquedas y ordenamiento
            $table->index('category');
            $table->index(['category_order', 'question_order']);
            $table->index('status');
        });
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        Schema::dropIfExists('faqs');
    }
};
