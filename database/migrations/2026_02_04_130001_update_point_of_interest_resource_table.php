<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Actualizar tabla pivot point_of_interest_resource para incluir type y title
     */
    public function up(): void
    {
        Schema::table('point_of_interest_resource', function (Blueprint $table) {
            $table->enum('type', ['image', 'audio'])->default('image')->after('resource_id')->comment('Tipo de recurso');
            $table->string('title')->nullable()->after('type')->comment('Título o nombre del recurso');
            
            // Agregar índice compuesto
            $table->index(['point_of_interest_id', 'type'], 'poi_resource_poi_type');
        });
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        Schema::table('point_of_interest_resource', function (Blueprint $table) {
            $table->dropIndex('poi_resource_poi_type');
            $table->dropColumn(['type', 'title']);
        });
    }
};
