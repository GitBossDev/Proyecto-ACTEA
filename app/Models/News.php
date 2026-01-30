<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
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
        'main_image',
        'main_image_filename',
        'pdf_file',
        'pdf_filename',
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
    protected $appends = ['main_image_preview_url'];

    /**
     * Generar slug automáticamente al crear o actualizar
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($news) {
            if (empty($news->slug)) {
                $news->slug = static::generateUniqueSlug($news->title);
            }
            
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
    protected static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $slug = Str::slug($title);
        $originalSlug = $slug;
        $counter = 1;

        // Verificar si el slug existe, excluyendo el registro actual si es una actualización
        $query = static::where('slug', $slug);
        
        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        // Si existe, agregar número incremental hasta encontrar uno único
        while ($query->exists()) {
            $counter++;
            $slug = $originalSlug . '-' . $counter;
            
            $query = static::where('slug', $slug);
            
            if ($ignoreId) {
                $query->where('id', '!=', $ignoreId);
            }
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
    public function getMainImageUrlAttribute(): ?string
    {
        if (!$this->main_image) {
            return null;
        }

        $bucket = config('filesystems.disks.minio.bucket');
        $endpoint = config('filesystems.disks.minio.endpoint');
        
        return "{$endpoint}/{$bucket}/{$this->main_image}";
    }

    /**
     * Obtener URL completa de la imagen preview desde MinIO
     * 
     * Genera automáticamente el path del preview reemplazando la extensión
     * por _preview + extensión
     */
    public function getMainImagePreviewUrlAttribute(): ?string
    {
        if (!$this->main_image) {
            return null;
        }

        // Generar path del preview: imagen.jpg -> imagen_preview.jpg
        $pathInfo = pathinfo($this->main_image);
        $previewPath = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '_preview.' . $pathInfo['extension'];
        
        $bucket = config('filesystems.disks.minio.bucket');
        $endpoint = config('filesystems.disks.minio.endpoint');
        
        return "{$endpoint}/{$bucket}/{$previewPath}";
    }

    /**
     * Obtener URL completa del PDF desde MinIO
     */
    public function getPdfUrlAttribute(): ?string
    {
        if (!$this->pdf_file) {
            return null;
        }

        return \Storage::disk('minio')->url($this->pdf_file);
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
