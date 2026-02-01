<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Resource extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'type',
        'path',
        'filename',
        'mime_type',
        'size',
        'description',
        'user_id',
    ];

    protected $casts = [
        'size' => 'integer',
    ];

    /**
     * Usuario que subió el recurso
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Noticias asociadas a este recurso
     */
    public function news(): BelongsToMany
    {
        return $this->belongsToMany(News::class, 'news_resource')
            ->withPivot('type')
            ->withTimestamps();
    }

    /**
     * Páginas asociadas a este recurso
     */
    public function pages(): BelongsToMany
    {
        return $this->belongsToMany(Page::class, 'page_resource')
            ->withTimestamps();
    }

    /**
     * Rutas asociadas a este recurso
     */
    public function routes(): BelongsToMany
    {
        return $this->belongsToMany(Route::class, 'resource_route')
            ->withPivot(['type', 'order'])
            ->withTimestamps();
    }

    /**
     * Puntos de interés asociados a este recurso
     */
    public function pointsOfInterest(): BelongsToMany
    {
        return $this->belongsToMany(PointOfInterest::class, 'point_of_interest_resource')
            ->withPivot('order')
            ->withTimestamps();
    }

    // Accessors

    /**
     * Obtener URL completa del recurso
     * Usa URL pública de MinIO directamente
     */
    public function getUrlAttribute(): string
    {
        try {
            // Usar URL pública de MinIO directamente
            $url = \Storage::disk('minio')->url($this->path);
            
            // Si la URL generada es local (http://minio:9000), reemplazar con la URL pública
            if (str_contains($url, 'minio:9000') || str_contains($url, 'localhost')) {
                $publicUrl = config('filesystems.disks.minio.url', 'https://storage.proyectoactea.com');
                $bucket = config('filesystems.disks.minio.bucket', 'actea');
                return rtrim($publicUrl, '/') . '/' . ltrim($this->path, '/');
            }
            
            return $url;
        } catch (\Exception $e) {
            // Fallback directo a storage.proyectoactea.com
            return 'https://storage.proyectoactea.com/' . ltrim($this->path, '/');
        }
    }

    /**
     * Obtener URL completa de la imagen preview
     * Solo aplica para imágenes
     */
    public function getPreviewUrlAttribute(): ?string
    {
        // Solo generar preview para imágenes
        if ($this->type !== 'image') {
            return null;
        }

        // Generar path del preview: imagen.jpg -> imagen_preview.jpg
        $pathInfo = pathinfo($this->path);
        $previewPath = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '_preview.' . $pathInfo['extension'];
        
        try {
            // Usar URL pública de MinIO directamente
            $url = \Storage::disk('minio')->url($previewPath);
            
            // Si la URL generada es local (http://minio:9000), reemplazar con la URL pública
            if (str_contains($url, 'minio:9000') || str_contains($url, 'localhost')) {
                return 'https://storage.proyectoactea.com/' . ltrim($previewPath, '/');
            }
            
            return $url;
        } catch (\Exception $e) {
            // Fallback directo a storage.proyectoactea.com
            return 'https://storage.proyectoactea.com/' . ltrim($previewPath, '/');
        }
    }

    /**
     * Obtener tamaño formateado
     */
    public function getFormattedSizeAttribute(): string
    {
        $bytes = $this->size;
        
        if ($bytes < 1024) {
            return $bytes . ' B';
        } elseif ($bytes < 1048576) {
            return round($bytes / 1024, 2) . ' KB';
        } elseif ($bytes < 1073741824) {
            return round($bytes / 1048576, 2) . ' MB';
        } else {
            return round($bytes / 1073741824, 2) . ' GB';
        }
    }

    // Scopes

    /**
     * Filtrar por tipo de recurso
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Solo imágenes
     */
    public function scopeImages($query)
    {
        return $query->where('type', 'image');
    }

    /**
     * Solo videos
     */
    public function scopeVideos($query)
    {
        return $query->where('type', 'video');
    }

    /**
     * Solo documentos
     */
    public function scopeDocuments($query)
    {
        return $query->where('type', 'document');
    }

    /**
     * Solo archivos GPX
     */
    public function scopeGpx($query)
    {
        return $query->where('type', 'gpx');
    }
}
