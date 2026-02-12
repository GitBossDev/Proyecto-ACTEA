<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource para detalle completo de una noticia
 * 
 * Devuelve todos los campos necesarios para la vista de detalle
 * incluyendo contenido completo con HTML y archivos adjuntos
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
        
        // Obtener imagen principal y PDF
        $mainImage = $this->mainImage();
        $pdfFile = $this->pdfFile();
        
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
            'pdf' => $pdfFile ? [
                'url' => $pdfFile->url,
                'filename' => $pdfFile->filename,
                'size_formatted' => $pdfFile->formatted_size,
                'size_bytes' => $pdfFile->size,
            ] : null,
            'published_at' => $this->published_at?->format('Y-m-d'),
            'published_at_formatted' => $this->published_at?->format('d/m/Y'),
            'meta' => [
                'locale' => $locale,
                'available_languages' => $this->getAvailableLanguages(),
                'has_english' => !empty($this->title_en) && !empty($this->content_en),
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
