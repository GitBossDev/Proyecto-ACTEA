<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource para listado de puntos de interés (lista simplificada)
 * 
 * Devuelve información resumida de puntos de interés
 * para mostrar en relaciones con rutas
 */
class PointOfInterestListResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Obtener imagen principal
        $mainImage = $this->mainImage();
        
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'image_preview' => $mainImage ? $mainImage->preview_url : null,
            'latitude' => (float) $this->latitude,
            'longitude' => (float) $this->longitude,
            'order' => $this->pivot->order ?? null,
        ];
    }
}
