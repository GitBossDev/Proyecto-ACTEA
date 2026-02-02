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
        
        // Obtener imagen principal desde la relación precargada
        $mainImage = $this->resources->firstWhere('pivot.type', 'main');
        
        return [
            'id' => $this->id,
            'title' => $locale === 'en' && $this->title_en 
                ? $this->title_en 
                : $this->title,
            'slug' => $this->slug,
            'excerpt' => $this->getExcerpt($locale),
            'image' => $mainImage ? [
                'url' => $mainImage->url,
                'preview_url' => $mainImage->preview_url,
            ] : null,
            'published_at' => $this->published_at?->toIso8601String(),
            'author' => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ],
        ];
    }

    /**
     * Genera un extracto del contenido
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
        
        // Limitar a 200 caracteres
        return mb_strlen($text) > 200 
            ? mb_substr($text, 0, 200) . '...' 
            : $text;
    }
}
