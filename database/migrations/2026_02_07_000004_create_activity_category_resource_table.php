<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crear tabla pivot: recursos asociados a categorías de actividades
     */
    public function up(): void
    {
        Schema::create('activity_category_resource', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resource_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['main'])->default('main')->comment('Tipo: imagen principal');
            $table->timestamps();

            // Índices
            $table->index(['activity_category_id', 'type'], 'ac_resource_category_type_idx');
            $table->index(['resource_id', 'activity_category_id'], 'ac_resource_res_cat_idx');
        });
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_category_resource');
    }
};
