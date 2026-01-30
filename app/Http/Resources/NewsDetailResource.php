<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource para detalle completo de una noticia
 * 
 * Devuelve todos los campos necesarios para la vista de detalle
 * incluyendo contenido completo y metadatos
 */
class NewsDetailResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = $request->query('lang', 'es');
        
        // Obtener imagen principal y PDFs desde la relación precargada
        $mainImage = $this->resources->firstWhere('pivot.type', 'main');
        $pdf = $this->resources->firstWhere('pivot.type', 'pdf');
        
        return [
            'id' => $this->id,
            'title' => $locale === 'en' && $this->title_en 
                ? $this->title_en 
                : $this->title,
            'slug' => $this->slug,
            'content' => $locale === 'en' && $this->content_en 
                ? $this->content_en 
                : $this->content,
            'image' => $mainImage ? [
                'url' => $mainImage->url,
                'preview_url' => $mainImage->preview_url,
                'description' => $mainImage->description,
            ] : null,
            'pdf' => $pdf ? [
                'url' => $pdf->url,
                'filename' => $pdf->filename,
                'size' => $pdf->formatted_size,
            ] : null,
            'published_at' => $this->published_at?->toIso8601String(),
            'author' => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ],
            'meta' => [
                'created_at' => $this->created_at->toIso8601String(),
                'updated_at' => $this->updated_at->toIso8601String(),
                'available_languages' => $this->getAvailableLanguages(),
            ],
        ];
    }

    /**
     * Obtiene los idiomas disponibles para esta noticia
     * 
     * @return array
     */
    private function getAvailableLanguages(): array
    {
        $languages = ['es']; // Español siempre disponible
        
        if ($this->title_en && $this->content_en) {
            $languages[] = 'en';
        }
        
        return $languages;
    }
}
