<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PointOfInterest extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'points_of_interest';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'description_en',
        'latitude',
        'longitude',
        'youtube_url',
        'order',
        'views_count',
        'status',
        'user_id',
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
    ];

    /**
     * Generar slug automáticamente al crear o actualizar
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($poi) {
            $poi->slug = static::generateUniqueSlug($poi->name);
            
            // Asignar usuario autenticado automáticamente
            if (empty($poi->user_id) && auth()->check()) {
                $poi->user_id = auth()->id();
            }
        });

        static::updating(function ($poi) {
            // Regenerar slug si el nombre cambia
            if ($poi->isDirty('name')) {
                $poi->slug = static::generateUniqueSlug($poi->name, $poi->id);
            }
        });
    }

    /**
     * Genera un slug único para el punto de interés
     * 
     * @param string $name Nombre del punto de interés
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
     * Usuario creador del punto de interés
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Recursos multimedia del punto de interés (imágenes y audio)
     */
    public function resources(): BelongsToMany
    {
        return $this->belongsToMany(Resource::class, 'point_of_interest_resource')
            ->withPivot(['type', 'title', 'order'])
            ->withTimestamps()
            ->orderByPivot('order');
    }

    /**
     * Rutas asociadas al punto de interés
     */
    public function routes(): BelongsToMany
    {
        return $this->belongsToMany(Route::class, 'point_of_interest_route')
            ->withTimestamps();
    }

    /**
     * Obtener imagen principal del punto de interés
     */
    public function mainImage(): ?Resource
    {
        return $this->resources()
            ->wherePivot('type', 'image')
            ->orderByPivot('order')
            ->first();
    }

    /**
     * Obtener todas las imágenes del punto de interés
     */
    public function images(): BelongsToMany
    {
        return $this->resources()
            ->wherePivot('type', 'image')
            ->orderByPivot('order');
    }

    /**
     * Obtener archivo de audio del punto de interés
     */
    public function audioFile(): ?Resource
    {
        return $this->resources()
            ->wherePivot('type', 'audio')
            ->where('resources.type', 'document')
            ->first();
    }

    // Scopes

    /**
     * Puntos de interés publicados
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'publicado');
    }

    /**
     * Puntos de interés pendientes de aprobación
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
     * Filtrar por área geográfica (bounding box)
     * 
     * @param mixed $query Query builder
     * @param float $minLat Latitud mínima
     * @param float $maxLat Latitud máxima
     * @param float $minLng Longitud mínima
     * @param float $maxLng Longitud máxima
     */
    public function scopeInArea($query, float $minLat, float $maxLat, float $minLng, float $maxLng)
    {
        return $query->whereBetween('latitude', [$minLat, $maxLat])
            ->whereBetween('longitude', [$minLng, $maxLng]);
    }
}
