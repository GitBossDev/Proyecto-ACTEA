<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Route extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'description_en',
        'distance_km',
        'duration_minutes',
        'difficulty',
        'elevation_positive',
        'elevation_negative',
        'max_altitude',
        'min_altitude',
        'start_latitude',
        'start_longitude',
        'google_maps_url',
        'views_count',
        'status',
        'user_id',
    ];

    protected $casts = [
        'distance_km' => 'decimal:2',
        'duration_minutes' => 'decimal:0',
        'elevation_positive' => 'integer',
        'elevation_negative' => 'integer',
        'max_altitude' => 'integer',
        'min_altitude' => 'integer',
        'start_latitude' => 'decimal:8',
        'start_longitude' => 'decimal:8',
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

        static::creating(function ($route) {
            // Siempre generar slug único, incluso si ya tiene uno
            $route->slug = static::generateUniqueSlug($route->name);

            // Asignar usuario autenticado automáticamente
            if (empty($route->user_id) && auth()->check()) {
                $route->user_id = auth()->id();
            }
        });

        static::updating(function ($route) {
            // Regenerar slug si el nombre cambia
            if ($route->isDirty('name')) {
                $route->slug = static::generateUniqueSlug($route->name, $route->id);
            }
        });
    }

    /**
     * Genera un slug único para la ruta
     * 
     * Si el slug ya existe, agrega un número incremental al final
     * 
     * @param string $name Nombre de la ruta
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
     * Usuario creador de la ruta
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Recursos multimedia de la ruta
     */
    public function resources(): BelongsToMany
    {
        return $this->belongsToMany(Resource::class, 'route_resource')
            ->withPivot(['type', 'order'])
            ->withTimestamps();
    }

    /**
     * Puntos de interés asociados a la ruta
     */
    public function pointsOfInterest(): BelongsToMany
    {
        return $this->belongsToMany(PointOfInterest::class, 'point_of_interest_route')
            ->withPivot(['order'])
            ->withTimestamps()
            ->orderByPivot('order');
    }

    /**
     * Obtener imagen principal
     */
    public function mainImage(): ?Resource
    {
        return $this->resources()->wherePivot('type', 'hero')->first();
    }

    /**
     * Obtener archivo PDF de la ruta
     */
    public function pdfFile(): ?Resource
    {
        return $this->resources()
            ->wherePivot('type', 'pdf')
            ->where('resources.type', 'document')
            ->first();
    }

    /**
     * Obtener todos los archivos PDF
     */
    public function pdfs(): Collection
    {
        return $this->resources()
            ->wherePivot('type', 'pdf')
            ->where('resources.type', 'document')
            ->get();
    }

    /**
     * Obtener archivo GPX
     */
    public function gpxFile(): ?Resource
    {
        return $this->resources()
            ->wherePivot('type', 'gpx')
            ->where('resources.type', 'document')
            ->first();
    }

    /**
     * Obtener todos los archivos GPX
     */
    public function gpxs(): Collection
    {
        return $this->resources()
            ->wherePivot('type', 'gpx')
            ->where('resources.type', 'document')
            ->get();
    }

    // Scopes

    /**
     * Rutas publicadas
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'publicado');
    }

    /**
     * Rutas pendientes de aprobación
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
     * Filtrar por dificultad
     */
    public function scopeByDifficulty($query, string $difficulty)
    {
        return $query->where('difficulty', $difficulty);
    }

    /**
     * Ordenar por más recientes
     */
    public function scopeRecent($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    // Métodos auxiliares

    /**
     * Obtener URL completa de la imagen principal desde MinIO
     */
    protected function mainImageUrl(): Attribute
    {
        return Attribute::make(
            get: fn() => $this->mainImage()?->url
        );
    }

    /**
     * Obtener URL completa de la imagen preview desde MinIO
     */
    protected function mainImagePreviewUrl(): Attribute
    {
        return Attribute::make(
            get: fn() => $this->mainImage()?->preview_url
        );
    }

    /**
     * Obtener URL completa del PDF desde MinIO
     */
    public function getPdfUrlAttribute(): ?string
    {
        return $this->pdfFile()?->url;
    }

    /**
     * Obtener URL completa del GPX desde MinIO
     */
    public function getGpxUrlAttribute(): ?string
    {
        return $this->gpxFile()?->url;
    }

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
     * Verificar si es un borrador
     */
    public function isDraft(): bool
    {
        return $this->status === 'borrador';
    }

    /**
     * Formatear duración en horas y minutos
     */
    public function getFormattedDurationAttribute(): ?string
    {
        if (!$this->duration_hours) {
            return null;
        }

        $hours = floor($this->duration_hours);
        $minutes = ($this->duration_hours - $hours) * 60;

        if ($hours > 0 && $minutes > 0) {
            return "{$hours}h {$minutes}m";
        } elseif ($hours > 0) {
            return "{$hours}h";
        } else {
            return "{$minutes}m";
        }
    }

    /**
     * Formatear distancia
     */
    public function getFormattedDistanceAttribute(): ?string
    {
        if (!$this->distance_km) {
            return null;
        }

        return number_format($this->distance_km, 1) . ' km';
    }

    /**
     * Obtener texto de dificultad legible
     */
    public function getDifficultyLabelAttribute(): string
    {
        return match ($this->difficulty) {
            'facil' => 'Fácil',
            'moderada' => 'Moderada',
            'dificil' => 'Difícil',
            default => ucfirst($this->difficulty),
        };
    }
}
