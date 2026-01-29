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
     * Generar slug automáticamente al crear o actualizar
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($news) {
            if (empty($news->slug)) {
                $news->slug = Str::slug($news->title);
            }
            
            // Asignar usuario autenticado automáticamente
            if (empty($news->user_id) && auth()->check()) {
                $news->user_id = auth()->id();
            }
        });

        static::updating(function ($news) {
            // Regenerar slug si el título cambia
            if ($news->isDirty('title')) {
                $news->slug = Str::slug($news->title);
            }
        });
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
     * Obtener URL completa de la imagen principal
     */
    public function getMainImageUrlAttribute(): ?string
    {
        return $this->main_image ? asset('storage/' . $this->main_image) : null;
    }

    /**
     * Obtener URL completa del PDF
     */
    public function getPdfUrlAttribute(): ?string
    {
        return $this->pdf_file ? asset('storage/' . $this->pdf_file) : null;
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
