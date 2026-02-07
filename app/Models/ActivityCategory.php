<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ActivityCategory extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'name_en',
        'slug',
        'description',
        'description_en',
        'order',
        'status',
        'user_id',
    ];

    protected $casts = [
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

        static::creating(function ($category) {
            // Siempre generar slug único
            $category->slug = static::generateUniqueSlug($category->name);
            
            // Asignar usuario autenticado automáticamente
            if (empty($category->user_id) && auth()->check()) {
                $category->user_id = auth()->id();
            }
            
            // Asignar orden si no está definido
            if (empty($category->order)) {
                $maxOrder = static::max('order');
                $category->order = ($maxOrder ?? 0) + 1;
            }
        });

        static::updating(function ($category) {
            // Regenerar slug si el nombre cambia
            if ($category->isDirty('name')) {
                $category->slug = static::generateUniqueSlug($category->name, $category->id);
            }
        });
    }

    /**
     * Genera un slug único para la categoría
     * 
     * Si el slug ya existe, agrega un número incremental al final
     * 
     * @param string $name Nombre de la categoría
     * @param int|null $ignoreId ID del registro a ignorar (para actualizaciones)
     * @return string Slug único
     */
    public static function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $slug = Str::slug($name);
        $originalSlug = $slug;
        $counter = 2;

        $query = static::where('slug', $slug);
        
        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }
        
        if (!$query->exists()) {
            return $slug;
        }
        
        while (true) {
            $slug = $originalSlug . '-' . $counter;
            
            $query = static::where('slug', $slug);
            
            if ($ignoreId) {
                $query->where('id', '!=', $ignoreId);
            }
            
            if (!$query->exists()) {
                break;
            }
            
            $counter++;
        }

        return $slug;
    }

    /**
     * Usuario creador de la categoría
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Recursos multimedia de la categoría (principalmente imagen)
     */
    public function resources(): BelongsToMany
    {
        return $this->belongsToMany(Resource::class, 'activity_category_resource')
            ->withPivot('type')
            ->withTimestamps();
    }

    /**
     * Actividades que pertenecen a esta categoría
     */
    public function activities(): HasMany
    {
        return $this->hasMany(OtherActivity::class, 'activity_category_id');
    }

    /**
     * Actividades publicadas que pertenecen a esta categoría
     */
    public function publishedActivities(): HasMany
    {
        return $this->activities()->where('status', 'publicado');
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
     * Categorías publicadas
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'publicado');
    }

    /**
     * Categorías pendientes de aprobación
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
     * Ordenar por campo order
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('order')
                     ->orderBy('name');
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

    /**
     * Contar actividades publicadas en esta categoría
     */
    public function publishedActivitiesCount(): int
    {
        return $this->publishedActivities()->count();
    }
}
