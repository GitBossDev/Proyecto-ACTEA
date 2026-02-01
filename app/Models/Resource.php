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
     * Obtener URL completa del recurso desde MinIO
     * Usa proxy de Laravel si MinIO no es accesible públicamente
     */
    public function getUrlAttribute(): string
    {
        $awsUrl = config('filesystems.disks.minio.url');
        $endpoint = config('filesystems.disks.minio.endpoint');
        
        // Si AWS_URL y ENDPOINT son diferentes, MinIO es accesible públicamente
        // En ese caso, usar la URL directa de Storage
        if ($awsUrl && $awsUrl !== $endpoint && !str_contains($endpoint, 'minio:')) {
            try {
                return \Illuminate\Support\Facades\Storage::disk('minio')->url($this->path);
            } catch (\Exception $e) {
                // Fallback a proxy
            }
        }
        
        // Usar proxy de Laravel (cuando MinIO es interno)
        return url('/minio-proxy/' . urlencode($this->path));
    }

    /**
     * Obtener URL completa de la imagen preview desde MinIO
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
        
        $awsUrl = config('filesystems.disks.minio.url');
        $endpoint = config('filesystems.disks.minio.endpoint');
        
        // Si MinIO es accesible públicamente
        if ($awsUrl && $awsUrl !== $endpoint && !str_contains($endpoint, 'minio:')) {
            try {
                return \Illuminate\Support\Facades\Storage::disk('minio')->url($previewPath);
            } catch (\Exception $e) {
                // Fallback a proxy
            }
        }
        
        // Usar proxy de Laravel
        return url('/minio-proxy/' . urlencode($previewPath));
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
