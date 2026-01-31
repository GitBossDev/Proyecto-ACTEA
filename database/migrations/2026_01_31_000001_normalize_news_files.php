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
        // Verificar si las columnas existen antes de eliminarlas
        Schema::table('news', function (Blueprint $table) {
            // Solo eliminar columnas si existen
            if (Schema::hasColumn('news', 'main_image')) {
                $table->dropColumn('main_image');
            }
            if (Schema::hasColumn('news', 'main_image_filename')) {
                $table->dropColumn('main_image_filename');
            }
            if (Schema::hasColumn('news', 'pdf_file')) {
                $table->dropColumn('pdf_file');
            }
            if (Schema::hasColumn('news', 'pdf_filename')) {
                $table->dropColumn('pdf_filename');
            }
        });

        // Actualizar enum en news_resource para incluir tipo 'pdf' (solo si la tabla existe)
        if (Schema::hasTable('news_resource')) {
            DB::statement("ALTER TABLE news_resource MODIFY type ENUM('main', 'gallery', 'pdf') DEFAULT 'gallery' COMMENT 'Tipo de recurso asociado'");
        }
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
