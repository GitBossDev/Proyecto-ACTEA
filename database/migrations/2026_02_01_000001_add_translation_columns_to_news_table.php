<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Añadir columnas de traducción al inglés en tabla news
     */
    public function up(): void
    {
        Schema::table('news', function (Blueprint $table) {
            $table->string('title_en')->nullable()->after('title')->comment('Título en inglés');
            $table->longText('content_en')->nullable()->after('content')->comment('Contenido en inglés');
        });
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        Schema::table('news', function (Blueprint $table) {
            $table->dropColumn(['title_en', 'content_en']);
        });
    }
};
