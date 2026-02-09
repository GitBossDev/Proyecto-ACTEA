<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Eliminar columna order de other_activities
     * Las actividades ahora se ordenan por fecha de creación/publicación
     */
    public function up(): void
    {
        Schema::table('other_activities', function (Blueprint $table) {
            $table->dropIndex(['order']);
            $table->dropColumn('order');
        });
    }

    /**
     * Restaurar columna order
     */
    public function down(): void
    {
        Schema::table('other_activities', function (Blueprint $table) {
            $table->integer('order')->default(0)->after('activity_category_id');
            $table->index('order');
        });
    }
};
