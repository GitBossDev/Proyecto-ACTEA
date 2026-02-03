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
        Schema::table('routes', function (Blueprint $table) {
            // Verificar si existe la columna antes de renombrarla
            if (Schema::hasColumn('routes', 'duration_hours')) {
                $table->renameColumn('duration_hours', 'duration_minutes');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('routes', function (Blueprint $table) {
            // Revertir el cambio
            if (Schema::hasColumn('routes', 'duration_minutes')) {
                $table->renameColumn('duration_minutes', 'duration_hours');
            }
        });
    }
};
