<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Modificar la columna type para incluir 'pdf'
        DB::statement("ALTER TABLE news_resource MODIFY COLUMN type ENUM('main', 'gallery', 'pdf') NOT NULL DEFAULT 'gallery' COMMENT 'Tipo: imagen principal, galería o PDF'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revertir al estado anterior (sin 'pdf')
        DB::statement("ALTER TABLE news_resource MODIFY COLUMN type ENUM('main', 'gallery') NOT NULL DEFAULT 'gallery' COMMENT 'Imagen principal o galería'");
    }
};
