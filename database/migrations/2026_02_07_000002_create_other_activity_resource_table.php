<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Crear tabla pivot: recursos asociados a otras actividades
     */
    public function up(): void
    {
        Schema::create('other_activity_resource', function (Blueprint $table) {
            $table->id();
            $table->foreignId('other_activity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resource_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['main'])->default('main')->comment('Tipo: imagen principal');
            $table->unsignedInteger('order')->default(0)->comment('Orden de visualización');
            $table->timestamps();

            // Índices
            $table->index(['other_activity_id', 'type']);
            $table->index(['resource_id', 'other_activity_id']);
            $table->index('order');
        });
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        Schema::dropIfExists('other_activity_resource');
    }
};
