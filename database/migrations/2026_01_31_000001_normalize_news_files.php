<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Normalizar archivos de noticias: eliminar columnas redundantes
     * Los archivos deben almacenarse en la tabla resources
     */
    public function up(): void
    {
        // Eliminar columnas de archivos de la tabla news
        Schema::table('news', function (Blueprint $table) {
            $table->dropColumn([
                'main_image',
                'main_image_filename',
                'pdf_file',
                'pdf_filename',
            ]);
        });

        // Actualizar enum en news_resource para incluir tipo 'pdf'
        DB::statement("ALTER TABLE news_resource MODIFY type ENUM('main', 'gallery', 'pdf') DEFAULT 'gallery' COMMENT 'Tipo de recurso asociado'");
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        // Restaurar columnas
        Schema::table('news', function (Blueprint $table) {
            $table->string('main_image')->nullable()->after('content_en')->comment('Ruta de la imagen principal');
            $table->string('main_image_filename', 255)->nullable()->after('main_image')->comment('Nombre original de la imagen');
            $table->string('pdf_file')->nullable()->after('main_image_filename')->comment('Ruta del archivo PDF opcional');
            $table->string('pdf_filename')->nullable()->after('pdf_file')->comment('Nombre original del PDF');
        });

        // Revertir enum
        DB::statement("ALTER TABLE news_resource MODIFY type ENUM('main', 'gallery') DEFAULT 'gallery' COMMENT 'Imagen principal o galería'");
    }
};
