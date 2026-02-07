<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * Resource para listado público de puntos de interés
 * 
 * Devuelve información de puntos de interés ordenados por visitas
 * con descripción limitada a 500 caracteres
 */
class PointOfInterestResource extends JsonResource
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
        
        return [
            'id' => $this->id,
            'name' => $locale === 'en' && $this->name_en 
                ? $this->name_en 
                : $this->name,
            'slug' => $this->slug,
            'image_preview' => $mainImage ? $mainImage->preview_url : null,
            'description' => $this->getDescription($locale),
            'views_count' => $this->views_count ?? 0,
        ];
    }

    /**
     * Obtiene la descripción limitada a 500 caracteres sin HTML
     * 
     * @param string $locale Idioma (es|en)
     * @return string
     */
    private function getDescription(string $locale): string
    {
        $description = $locale === 'en' && $this->description_en 
            ? $this->description_en 
            : $this->description;
        
        // Remover etiquetas HTML
        $text = strip_tags($description);
        
        // Remover espacios múltiples y saltos de línea
        $text = preg_replace('/\s+/', ' ', $text);
        $text = trim($text);
        
        // Limitar a 500 caracteres
        return Str::limit($text, 500, '...');
    }
}
