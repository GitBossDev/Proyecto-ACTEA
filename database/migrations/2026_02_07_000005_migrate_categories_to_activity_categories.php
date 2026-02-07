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
     * Migrar categorías de texto a tabla activity_categories
     * y actualizar other_activities para usar foreign key
     */
    public function up(): void
    {
        // PASO 1: Crear categorías únicas desde other_activities existentes
        $this->migrateCategoriesFromActivities();
        
        // PASO 2: Agregar columna activity_category_id y order a other_activities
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
        
        // PASO 3: Vincular actividades existentes con las categorías creadas
        $this->linkActivitiesToCategories();
        
        // PASO 4: Hacer activity_category_id NOT NULL
        Schema::table('other_activities', function (Blueprint $table) {
            $table->foreignId('activity_category_id')->nullable(false)->change();
        });
        
        // PASO 5: Eliminar columnas antiguas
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
        
        // Eliminar foreign key y columna
        Schema::table('other_activities', function (Blueprint $table) {
            $table->dropForeign(['activity_category_id']);
            $table->dropColumn(['activity_category_id', 'order']);
        });
    }
    
    /**
     * Migrar categorías únicas desde other_activities a activity_categories
     */
    protected function migrateCategoriesFromActivities(): void
    {
        // Obtener categorías únicas con su información
        $uniqueCategories = DB::table('other_activities')
            ->select('category', 'category_en', 'category_order', 'user_id')
            ->distinct()
            ->whereNotNull('category')
            ->orderBy('category_order')
            ->orderBy('category')
            ->get();
        
        $order = 1;
        foreach ($uniqueCategories as $cat) {
            $slug = Str::slug($cat->category);
            
            // Verificar si ya existe el slug
            $existingCount = DB::table('activity_categories')
                ->where('slug', $slug)
                ->count();
            
            if ($existingCount > 0) {
                $slug = $slug . '-' . ($existingCount + 1);
            }
            
            // Crear categoría
            DB::table('activity_categories')->insert([
                'name' => $cat->category,
                'name_en' => $cat->category_en ?? $cat->category,
                'slug' => $slug,
                'description' => '<p>Categoría: ' . $cat->category . '</p>',
                'description_en' => '<p>Category: ' . ($cat->category_en ?? $cat->category) . '</p>',
                'order' => $order++,
                'status' => 'publicado',
                'user_id' => $cat->user_id ?? 1, // Usuario por defecto si no existe
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
    
    /**
     * Vincular actividades existentes con las categorías creadas
     */
    protected function linkActivitiesToCategories(): void
    {
        $activities = DB::table('other_activities')
            ->whereNotNull('category')
            ->get();
        
        foreach ($activities as $activity) {
            // Buscar la categoría correspondiente
            $category = DB::table('activity_categories')
                ->where('name', $activity->category)
                ->first();
            
            if ($category) {
                DB::table('other_activities')
                    ->where('id', $activity->id)
                    ->update(['activity_category_id' => $category->id]);
            }
        }
    }
};
