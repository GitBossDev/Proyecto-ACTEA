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

class News extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'content',
        'title_en',
        'content_en',
        'published_at',
        'status',
        'user_id',
    ];

    protected $casts = [
        'published_at' => 'datetime',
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

        static::creating(function ($news) {
            // Siempre generar slug único, incluso si ya tiene uno
            $news->slug = static::generateUniqueSlug($news->title);
            
            // Asignar usuario autenticado automáticamente
            if (empty($news->user_id) && auth()->check()) {
                $news->user_id = auth()->id();
            }
        });

        static::updating(function ($news) {
            // Regenerar slug si el título cambia
            if ($news->isDirty('title')) {
                $news->slug = static::generateUniqueSlug($news->title, $news->id);
            }
        });
    }

    /**
     * Genera un slug único para la noticia
     * 
     * Si el slug ya existe, agrega un número incremental al final
     * 
     * @param string $title Título de la noticia
     * @param int|null $ignoreId ID del registro a ignorar (para actualizaciones)
     * @return string Slug único
     */
    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $slug = Str::slug($title);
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
     * Usuario creador de la noticia
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Recursos multimedia adicionales de la noticia
     */
    public function resources(): BelongsToMany
    {
        return $this->belongsToMany(Resource::class, 'news_resource')
            ->withPivot('type')
            ->withTimestamps();
    }

    /**
     * Obtener imagen principal
     */
    public function mainImage(): ?Resource
    {
        return $this->resources()->wherePivot('type', 'main')->first();
    }

    /**
     * Obtener imágenes de galería
     */
    public function galleryImages(): Collection
    {
        return $this->resources()
            ->wherePivot('type', 'gallery')
            ->where('resources.type', 'image')
            ->get();
    }

    /**
     * Obtener archivos PDF
     */
    public function pdfs(): Collection
    {
        return $this->resources()
            ->wherePivot('type', 'pdf')
            ->where('resources.type', 'document')
            ->get();
    }
            
    /**
     * Obtener el primer archivo PDF (más común para noticias con un solo PDF)
     */
    public function pdfFile(): ?Resource
    {
        return $this->resources()
            ->wherePivot('type', 'pdf')
            ->where('resources.type', 'document')
            ->first();
    }

    /**
     * Etiquetas de la noticia
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'news_tag')
            ->withTimestamps();
    }

    // Scopes

    /**
     * Noticias publicadas
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'publicado')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * Noticias pendientes de aprobación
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
     * Ordenar por más recientes
     */
    public function scopeRecent($query)
    {
        return $query->orderBy('published_at', 'desc');
    }

    // Métodos auxiliares

    /**
     * Obtener URL completa de la imagen principal desde MinIO
     */
    protected function mainImageUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->mainImage()?->url
        );
    }

    /**
     * Obtener URL completa de la imagen preview desde MinIO
     */
    protected function mainImagePreviewUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->mainImage()?->preview_url
        );
    }

    /**
     * Obtener URL completa del PDF desde MinIO
     */
    public function getPdfUrlAttribute(): ?string
    {
        $pdf = $this->pdfs()->first();
        return $pdf?->url;
    }

    /**
     * Verificar si está publicada
     */
    public function isPublished(): bool
    {
        return $this->status === 'publicado' 
            && $this->published_at !== null 
            && $this->published_at->isPast();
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
}
