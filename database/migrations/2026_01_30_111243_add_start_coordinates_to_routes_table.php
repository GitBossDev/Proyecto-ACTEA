<?php

declare(strict_types=1);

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
            // Solo agregar si las columnas no existen
            if (!Schema::hasColumn('routes', 'start_latitude')) {
                $table->decimal('start_latitude', 10, 8)
                    ->nullable()
                    ->after('min_altitude')
                    ->comment('Latitud del punto inicial de la ruta');
            }
            
            if (!Schema::hasColumn('routes', 'start_longitude')) {
                $table->decimal('start_longitude', 11, 8)
                    ->nullable()
                    ->after('start_latitude')
                    ->comment('Longitud del punto inicial de la ruta');
            }
            
            // Índice para búsquedas por coordenadas
            if (!Schema::hasIndex('routes', 'routes_start_coords_index')) {
                $table->index(['start_latitude', 'start_longitude'], 'routes_start_coords_index');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('routes', function (Blueprint $table) {
            $table->dropIndex('routes_start_coords_index');
            $table->dropColumn(['start_latitude', 'start_longitude']);
        });
    }
};
