<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agregar campos adicionales a points_of_interest
     */
    public function up(): void
    {
        Schema::table('points_of_interest', function (Blueprint $table) {
            $table->text('description_en')->nullable()->after('description')->comment('Descripción en inglés');
            $table->string('youtube_url')->nullable()->after('longitude')->comment('URL de video de YouTube');
        });
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        Schema::table('points_of_interest', function (Blueprint $table) {
            $table->dropColumn(['description_en', 'youtube_url']);
        });
    }
};
