<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OtherActivityDetailResource extends JsonResource
{
    protected string $lang;

    public function __construct($resource, string $lang = 'es')
    {
        parent::__construct($resource);
        $this->lang = $lang;
    }

    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        $mainImage = $this->mainImage();

        return [
            'id' => $this->id,
            'name' => $this->lang === 'en' && !empty($this->name_en) ? $this->name_en : $this->name,
            'slug' => $this->slug,
            'description' => $this->lang === 'en' && !empty($this->description_en) 
                ? $this->description_en 
                : $this->description,
            'image' => $mainImage ? [
                'url' => $mainImage->url,
                'preview_url' => $mainImage->preview_url,
            ] : null,
            'meta' => [
                'locale' => $this->lang,
                'has_english' => !empty($this->name_en) && !empty($this->description_en),
                'available_languages' => $this->getAvailableLanguages(),
            ],
        ];
    }

    /**
     * Obtiene los idiomas disponibles para esta actividad
     */
    protected function getAvailableLanguages(): array
    {
        $languages = ['es'];

        if (!empty($this->name_en) && !empty($this->description_en)) {
            $languages[] = 'en';
        }

        return $languages;
    }
}
