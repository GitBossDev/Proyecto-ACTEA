<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agregar campos de traducción y archivos a la tabla news
     */
    public function up(): void
    {
        Schema::table('news', function (Blueprint $table) {
            // Campos de traducción al inglés
            $table->string('title_en')->nullable()->after('title')->comment('Título en inglés (traducción)');
            $table->longText('content_en')->nullable()->after('content')->comment('Contenido en inglés (traducción)');
            
            // Archivos adjuntos
            $table->string('main_image')->nullable()->after('content_en')->comment('Ruta de la imagen principal');
            $table->string('pdf_file')->nullable()->after('main_image')->comment('Ruta del archivo PDF opcional');
            $table->string('pdf_filename')->nullable()->after('pdf_file')->comment('Nombre original del PDF');
        });
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        Schema::table('news', function (Blueprint $table) {
            $table->dropColumn(['title_en', 'content_en', 'main_image', 'pdf_file', 'pdf_filename']);
        });
    }
};
