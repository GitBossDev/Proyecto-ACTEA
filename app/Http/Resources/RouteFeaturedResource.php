<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class RouteFeaturedResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        $lang = $request->input('lang', 'es');
        $mainImage = $this->mainImage();
        
        // Obtener descripción según idioma
        $description = $lang === 'en' && !empty($this->description_en) 
            ? $this->description_en 
            : $this->description;

        return [
            'id' => $this->id,
            'name' => $lang === 'en' && !empty($this->name_en) ? $this->name_en : $this->name,
            'slug' => $this->slug,
            'duration_minutes' => $this->duration_minutes,
            'distance_km' => $this->distance_km,
            'difficulty' => $this->difficulty,
            'description' => Str::limit(strip_tags($description), 500, '...'),
            'image_preview' => $mainImage ? $mainImage->preview_url : null,
        ];
    }
}
