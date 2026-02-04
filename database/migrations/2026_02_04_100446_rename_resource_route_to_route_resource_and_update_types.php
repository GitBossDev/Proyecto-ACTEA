<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Renombrar tabla resource_route a route_resource 
     * y actualizar enum de types de ['hero', 'gallery', 'gpx'] a ['hero', 'pdf', 'gpx']
     */
    public function up(): void
    {
        // Paso 1: Renombrar la tabla
        Schema::rename('resource_route', 'route_resource');
        
        // Paso 2: Actualizar los valores existentes de 'gallery' a 'pdf' (si existen)
        DB::table('route_resource')
            ->where('type', 'gallery')
            ->update(['type' => 'pdf']);
        
        // Paso 3: Modificar la columna type para actualizar el enum
        DB::statement("ALTER TABLE route_resource MODIFY COLUMN type ENUM('hero', 'pdf', 'gpx') NOT NULL DEFAULT 'pdf' COMMENT 'Tipo de recurso: hero (imagen principal), pdf (documento PDF), gpx (archivo de ruta)'");
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        // Paso 1: Restaurar valores de 'pdf' a 'gallery'
        DB::table('route_resource')
            ->where('type', 'pdf')
            ->update(['type' => 'gallery']);
        
        // Paso 2: Restaurar el enum original
        DB::statement("ALTER TABLE route_resource MODIFY COLUMN type ENUM('hero', 'gallery', 'gpx') NOT NULL DEFAULT 'gallery' COMMENT 'Tipo de relación'");
        
        // Paso 3: Renombrar de vuelta la tabla
        Schema::rename('route_resource', 'resource_route');
    }
};
