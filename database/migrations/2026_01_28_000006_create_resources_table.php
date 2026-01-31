<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crear tabla de recursos multimedia (imágenes, videos, archivos)
     */
    public function up(): void
    {
        Schema::create('resources', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['image', 'video', 'document', 'gpx'])->comment('Tipo de recurso');
            $table->string('path')->comment('Ruta del archivo en storage');
            $table->string('filename')->comment('Nombre original del archivo');
            $table->string('mime_type', 100)->comment('Tipo MIME (image/jpeg, video/mp4, etc.)');
            $table->unsignedBigInteger('size')->nullable()->comment('Tamaño en bytes');
            $table->text('description')->nullable()->comment('Descripción del recurso');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete()->comment('Usuario que subió el recurso');
            $table->timestamps();
            $table->softDeletes();

            // Índices para búsquedas
            $table->index('type');
            $table->index('user_id');
        });
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        Schema::dropIfExists('resources');
    }
};
