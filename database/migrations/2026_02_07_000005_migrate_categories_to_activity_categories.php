<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Vincular other_activities con las categorías predeterminadas
     * Las categorías ya existen en la migración anterior
     */
    public function up(): void
    {
        // PASO 1: Agregar columna activity_category_id y order a other_activities
        Schema::table('other_activities', function (Blueprint $table) {
            $table->foreignId('activity_category_id')
                ->nullable()
                ->after('description_en')
                ->constrained('activity_categories')
                ->cascadeOnDelete();
                
            $table->integer('order')->default(0)->after('activity_category_id');
                
            $table->index('activity_category_id');
            $table->index('order');
        });
        
        // PASO 2: Vincular actividades existentes con las categorías correspondientes
        $this->linkActivitiesToPredefinedCategories();
        
        // PASO 3: Hacer activity_category_id NOT NULL
        Schema::table('other_activities', function (Blueprint $table) {
            $table->foreignId('activity_category_id')->nullable(false)->change();
        });
        
        // PASO 4: Eliminar columnas antiguas de categoría
        Schema::table('other_activities', function (Blueprint $table) {
            $table->dropColumn(['category', 'category_en', 'category_order']);
        });
    }

    /**
     * Revertir los cambios
     */
    public function down(): void
    {
        // Restaurar columnas antiguas
        Schema::table('other_activities', function (Blueprint $table) {
            $table->string('category', 100)->nullable();
            $table->string('category_en', 100)->nullable();
            $table->unsignedInteger('category_order')->default(0);
        });
        
        // Copiar datos de vuelta desde activity_categories
        $activities = DB::table('other_activities')
            ->join('activity_categories', 'other_activities.activity_category_id', '=', 'activity_categories.id')
            ->select('other_activities.id', 'activity_categories.name', 'activity_categories.name_en', 'activity_categories.order')
            ->get();
            
        foreach ($activities as $activity) {
            DB::table('other_activities')
                ->where('id', $activity->id)
                ->update([
                    'category' => $activity->name,
                    'category_en' => $activity->name_en,
                    'category_order' => $activity->order,
                ]);
        }
        
        // Eliminar foreign key y columnas
        Schema::table('other_activities', function (Blueprint $table) {
            $table->dropForeign(['activity_category_id']);
            $table->dropColumn(['activity_category_id', 'order']);
        });
    }
    
    /**
     * Vincular actividades existentes con las categorías predeterminadas
     * Mapea las categorías antiguas a las 4 categorías predefinidas
     */
    protected function linkActivitiesToPredefinedCategories(): void
    {
        // Obtener todas las categorías predefinidas
        $categories = DB::table('activity_categories')
            ->select('id', 'name', 'slug')
            ->get()
            ->keyBy('slug');
        
        // Mapeo de categorías antiguas a las nuevas categorías predefinidas
        $categoryMapping = [
            // Negocios locales (orden 1)
            'negocios-locales' => ['negocios', 'tienda', 'comercio', 'shop', 'store', 'local'],
            // Donde alojarse (orden 2)
            'donde-alojarse' => ['alojamiento', 'hotel', 'hostal', 'accommodation', 'lodge', 'stay'],
            // Gastronomía (orden 3)
            'gastronomia' => ['restaurante', 'bar', 'cafetería', 'comida', 'restaurant', 'food', 'drink', 'cafe'],
            // Cultura (orden 4)
            'cultura' => ['museo', 'cultura', 'arte', 'historia', 'culture', 'museum', 'art', 'history'],
        ];
        
        // Obtener actividades existentes
        $activities = DB::table('other_activities')
            ->whereNotNull('category')
            ->get();
        
        foreach ($activities as $activity) {
            $categoryAssigned = false;
            $categoryLower = strtolower($activity->category);
            
            // Intentar asignar a una de las 4 categorías predefinidas
            foreach ($categoryMapping as $slug => $keywords) {
                foreach ($keywords as $keyword) {
                    if (strpos($categoryLower, $keyword) !== false) {
                        if (isset($categories[$slug])) {
                            DB::table('other_activities')
                                ->where('id', $activity->id)
                                ->update(['activity_category_id' => $categories[$slug]->id]);
                            $categoryAssigned = true;
                            break 2;
                        }
                    }
                }
            }
            
            // Si no se pudo asignar, usar la primera categoría por defecto (Negocios locales)
            if (!$categoryAssigned && isset($categories['negocios-locales'])) {
                DB::table('other_activities')
                    ->where('id', $activity->id)
                    ->update(['activity_category_id' => $categories['negocios-locales']->id]);
            }
        }
    }
};
