<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class OtherActivity extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'description_en',
        'activity_category_id',
        'order',
        'status',
        'user_id',
    ];

    protected $casts = [
        'activity_category_id' => 'integer',
        'order' => 'integer',
    ];

    /**
     * Atributos que deben ser agregados a las representaciones del modelo
     */
    protected $appends = ['main_image_url', 'main_image_preview_url'];

    /**
     * Generar slug automáticamente al crear o actualizar
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($activity) {
            // Siempre generar slug único, incluso si ya tiene uno
            $activity->slug = static::generateUniqueSlug($activity->name);
            
            // Asignar usuario autenticado automáticamente
            if (empty($activity->user_id) && auth()->check()) {
                $activity->user_id = auth()->id();
            }
            
            // Asignar orden automáticamente (al final de su categoría)
            if (empty($activity->order) && !empty($activity->activity_category_id)) {
                $maxOrder = static::where('activity_category_id', $activity->activity_category_id)
                    ->max('order');
                $activity->order = ($maxOrder ?? 0) + 1;
            }
        });

        static::updating(function ($activity) {
            // Regenerar slug si el nombre cambia
            if ($activity->isDirty('name')) {
                $activity->slug = static::generateUniqueSlug($activity->name, $activity->id);
            }
        });
    }

    /**
     * Genera un slug único para la actividad
     * 
     * Si el slug ya existe, agrega un número incremental al final
     * 
     * @param string $name Nombre de la actividad
     * @param int|null $ignoreId ID del registro a ignorar (para actualizaciones)
     * @return string Slug único
     */
    public static function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $slug = Str::slug($name);
        $originalSlug = $slug;
        $counter = 2; // Comenzar desde 2 para el primer duplicado

        // Verificar si el slug existe, excluyendo el registro actual si es una actualización
        $query = static::where('slug', $slug);
        
        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }
        
        // Si el slug original no existe, usarlo
        if (!$query->exists()) {
            return $slug;
        }
        
        // Si existe, buscar el siguiente disponible
        while (true) {
            $slug = $originalSlug . '-' . $counter;
            
            $query = static::where('slug', $slug);
            
            if ($ignoreId) {
                $query->where('id', '!=', $ignoreId);
            }
            
            // Si no existe, usar este slug
            if (!$query->exists()) {
                break;
            }
            
            $counter++;
        }

        return $slug;
    }

    /**
     * Usuario creador de la actividad
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Categoría de la actividad
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ActivityCategory::class, 'activity_category_id');
    }

    /**
     * Recursos multimedia de la actividad (principalmente imagen)
     */
    public function resources(): BelongsToMany
    {
        return $this->belongsToMany(Resource::class, 'other_activity_resource')
            ->withPivot(['type', 'order'])
            ->withTimestamps()
            ->orderByPivot('order');
    }

    /**
     * Obtener imagen principal
     */
    public function mainImage(): ?Resource
    {
        return $this->resources()->wherePivot('type', 'main')->first();
    }

    /**
     * Accessor para URL de imagen principal
     */
    protected function mainImageUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->mainImage()?->url,
        );
    }

    /**
     * Accessor para URL de preview de imagen principal
     */
    protected function mainImagePreviewUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->mainImage()?->preview_url,
        );
    }

    // Scopes

    /**
     * Actividades publicadas
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'publicado');
    }

    /**
     * Actividades pendientes de aprobación
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pendiente');
    }

    /**
     * Borradores
     */
    public function scopeDraft($query)
    {
        return $query->where('status', 'borrador');
    }

    /**
     * Ordenar por categoría y orden interno
     */
    public function scopeOrdered($query)
    {
        return $query->join('activity_categories', 'other_activities.activity_category_id', '=', 'activity_categories.id')
                     ->orderBy('activity_categories.order')
                     ->orderBy('other_activities.order')
                     ->orderBy('other_activities.name')
                     ->select('other_activities.*');
    }

    /**
     * Filtrar por categoría
     */
    public function scopeByCategory($query, int $categoryId)
    {
        return $query->where('activity_category_id', $categoryId);
    }

    // Métodos auxiliares

    /**
     * Verificar si está publicada
     */
    public function isPublished(): bool
    {
        return $this->status === 'publicado';
    }

    /**
     * Verificar si está pendiente de aprobación
     */
    public function isPending(): bool
    {
        return $this->status === 'pendiente';
    }

    /**
     * Verificar si es borrador
     */
    public function isDraft(): bool
    {
        return $this->status === 'borrador';
    }
}
