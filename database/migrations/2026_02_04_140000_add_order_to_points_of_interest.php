<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agregar campo order a points_of_interest para ordenamiento
     */
    public function up(): void
    {
        Schema::table('points_of_interest', function (Blueprint $table) {
            $table->unsignedInteger('order')->default(0)->after('youtube_url')->comment('Orden de visualización');
            
            // Índice para ordenamiento
            $table->index('order');
        });
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        Schema::table('points_of_interest', function (Blueprint $table) {
            $table->dropIndex(['order']);
            $table->dropColumn('order');
        });
    }
};
