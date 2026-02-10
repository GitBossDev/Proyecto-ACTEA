<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource para detalle de ruta en modal
 * 
 * Devuelve información para mostrar en el modal al hacer click
 * en un marcador de ruta, incluyendo puntos de interés relacionados
 */
class RouteModalResource extends JsonResource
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
        
        // Obtener archivo GPX
        $gpxFile = $this->gpxFile();
        
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'image_preview' => $mainImage ? $mainImage->preview_url : null,
            'distance_km' => (float) $this->distance_km,
            'duration_minutes' => (int) $this->duration_minutes,
            'difficulty' => $this->difficulty,
            'gpx_url' => $gpxFile ? $gpxFile->url : null,
            'start_latitude' => $this->start_latitude !== null ? (float) $this->start_latitude : null,
            'start_longitude' => $this->start_longitude !== null ? (float) $this->start_longitude : null,
            'points_of_interest' => PointOfInterestListResource::collection($this->whenLoaded('pointsOfInterest')),
            'meta' => [
                'locale' => $locale,
            ],
        ];
    }
}
