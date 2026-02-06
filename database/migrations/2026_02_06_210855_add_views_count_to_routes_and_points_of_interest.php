<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Añadir contador de visitas a la tabla routes
        Schema::table('routes', function (Blueprint $table) {
            $table->unsignedBigInteger('views_count')->default(0)->after('status');
            $table->index('views_count');
        });

        // Añadir contador de visitas a la tabla points_of_interest
        Schema::table('points_of_interest', function (Blueprint $table) {
            $table->unsignedBigInteger('views_count')->default(0)->after('status');
            $table->index('views_count');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('routes', function (Blueprint $table) {
            $table->dropIndex(['views_count']);
            $table->dropColumn('views_count');
        });

        Schema::table('points_of_interest', function (Blueprint $table) {
            $table->dropIndex(['views_count']);
            $table->dropColumn('views_count');
        });
    }
};
