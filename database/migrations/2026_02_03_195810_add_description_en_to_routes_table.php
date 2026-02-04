<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agregar campo de descripción en inglés a la tabla routes
     */
    public function up(): void
    {
        Schema::table('routes', function (Blueprint $table) {
            // Solo agregar si la columna no existe
            if (!Schema::hasColumn('routes', 'description_en')) {
                $table->text('description_en')
                    ->nullable()
                    ->after('description')
                    ->comment('Descripción de la ruta en inglés (traducción automática)');
            }
        });
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        Schema::table('routes', function (Blueprint $table) {
            $table->dropColumn('description_en');
        });
    }
};
