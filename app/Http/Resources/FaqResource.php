<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource para transformar modelo Faq a formato API
 * 
 * Retorna datos de FAQ ajustados al idioma solicitado
 */
class FaqResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $lang = $request->query('lang', 'es');
        
        return [
            'id' => $this->id,
            'question' => $lang === 'en' && $this->question_en 
                ? $this->question_en 
                : $this->question,
            'answer' => $lang === 'en' && $this->answer_en 
                ? $this->answer_en 
                : $this->answer,
            'category' => $lang === 'en' && $this->category_en 
                ? $this->category_en 
                : $this->category,
            'order' => $this->question_order,
            'meta' => [
                'locale' => $lang,
                'has_english' => !empty($this->question_en) && !empty($this->answer_en),
                'available_languages' => $this->getAvailableLanguages(),
            ],
        ];
    }

    /**
     * Obtener idiomas disponibles para esta FAQ
     */
    private function getAvailableLanguages(): array
    {
        $languages = ['es']; // Español siempre disponible
        
        // Verificar si tiene traducción completa al inglés
        if (!empty($this->question_en) && !empty($this->answer_en) && !empty($this->category_en)) {
            $languages[] = 'en';
        }
        
        return $languages;
    }
}
