<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource para detalle completo de ruta (página individual)
 * 
 * Devuelve toda la información necesaria para la página de detalle
 * de una ruta específica con estadísticas completas
 */
class RouteDetailResource extends JsonResource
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
        
        // Obtener archivos PDF y GPX
        $pdfFile = $this->pdfFile();
        $gpxFile = $this->gpxFile();
        
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'start_latitude' => $this->start_latitude !== null ? (float) $this->start_latitude : null,
            'start_longitude' => $this->start_longitude !== null ? (float) $this->start_longitude : null,
            'description' => $locale === 'en' && $this->description_en 
                ? $this->description_en 
                : $this->description,
            'image' => $mainImage ? [
                'url' => $mainImage->url,
                'preview_url' => $mainImage->preview_url,
            ] : null,
            'distance_km' => (float) $this->distance_km,
            'duration_minutes' => (int) $this->duration_minutes,
            'difficulty' => $this->difficulty,
            'elevation_positive' => $this->elevation_positive,
            'elevation_negative' => $this->elevation_negative,
            'max_altitude' => $this->max_altitude,
            'min_altitude' => $this->min_altitude,
            'pdf_url' => $pdfFile ? $pdfFile->url : null,
            'gpx_url' => $gpxFile ? $gpxFile->url : null,
            'google_maps_url' => $this->google_maps_url,
            'views_count' => (int) $this->views_count,
            'points_of_interest' => PointOfInterestListResource::collection($this->whenLoaded('pointsOfInterest')),
            'meta' => [
                'locale' => $locale,
                'has_english' => !empty($this->description_en),
                'available_languages' => !empty($this->description_en) ? ['es', 'en'] : ['es'],
            ],
        ];
    }
}
