<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource para detalle completo de punto de interés (página individual)
 * 
 * Devuelve toda la información necesaria para la página de detalle
 * de un punto de interés específico
 */
class PointOfInterestDetailResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = $request->query('lang', 'es');
        
        // Obtener imagen principal
        $mainImage = $this->mainImage();
        
        // Obtener archivo de audio
        $audioFile = $this->audioFile();
        
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $locale === 'en' && $this->description_en 
                ? $this->description_en 
                : $this->description,
            'image' => $mainImage ? [
                'url' => $mainImage->url,
                'preview_url' => $mainImage->preview_url,
            ] : null,
            'latitude' => (float) $this->latitude,
            'longitude' => (float) $this->longitude,
            'youtube_url' => $this->youtube_url,
            'audio_url' => $audioFile ? $audioFile->url : null,
            'views_count' => (int) $this->views_count,
            'related_routes' => $this->routes->map(function ($route) {
                $mainImage = $route->mainImage();
                return [
                    'id' => $route->id,
                    'name' => $route->name,
                    'slug' => $route->slug,
                    'preview_image' => $mainImage ? $mainImage->preview_url : null,
                ];
            }),
            'meta' => [
                'locale' => $locale,
                'has_english' => !empty($this->description_en),
                'available_languages' => !empty($this->description_en) ? ['es', 'en'] : ['es'],
                'has_youtube' => !empty($this->youtube_url),
                'has_audio' => $audioFile !== null,
            ],
        ];
    }
}
