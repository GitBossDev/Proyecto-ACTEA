<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crear tabla pivot: recursos asociados a noticias
     */
    public function up(): void
    {
        Schema::create('news_resource', function (Blueprint $table) {
            $table->id();
            $table->foreignId('news_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resource_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['main', 'gallery', 'pdf'])->default('gallery')->comment('Tipo: imagen principal, galería o PDF');
            $table->timestamps();

            // Índices
            $table->index(['news_id', 'type']);
            $table->index(['resource_id', 'news_id']);
        });
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        Schema::dropIfExists('news_resource');
    }
};
