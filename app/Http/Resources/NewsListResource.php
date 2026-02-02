<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource para listado de noticias (vista resumida)
 * 
 * Devuelve solo los campos necesarios para la lista de noticias
 * optimizando el tamaño de la respuesta
 */
class NewsListResource extends JsonResource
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
            'title' => $locale === 'en' && $this->title_en 
                ? $this->title_en 
                : $this->title,
            'slug' => $this->slug,
            'excerpt' => $this->getExcerpt($locale),
            'image_preview' => $mainImage ? $mainImage->preview_url : null,
            'published_at' => $this->published_at?->format('Y-m-d'),
            'published_at_formatted' => $this->published_at?->format('d/m/Y'),
        ];
    }

    /**
     * Genera un extracto del contenido sin HTML
     * 
     * @param string $locale Idioma (es|en)
     * @return string
     */
    private function getExcerpt(string $locale): string
    {
        $content = $locale === 'en' && $this->content_en 
            ? $this->content_en 
            : $this->content;
        
        // Remover etiquetas HTML
        $text = strip_tags($content);
        
        // Remover espacios múltiples y saltos de línea
        $text = preg_replace('/\s+/', ' ', $text);
        $text = trim($text);
        
        // Limitar a 250 caracteres para la tarjeta
        return mb_strlen($text) > 250 
            ? mb_substr($text, 0, 250) . '...' 
            : $text;
    }
    
    /**
     * Agregar metadata de paginación
     *
     * @param Request $request
     * @return array
     */
    public function with(Request $request): array
    {
        return [
            'meta' => [
                'locale' => $request->query('lang', 'es'),
            ],
        ];
    }
}
