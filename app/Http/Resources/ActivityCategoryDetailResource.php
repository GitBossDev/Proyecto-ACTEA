<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class ActivityCategoryDetailResource extends JsonResource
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
            'activities' => $this->publishedActivities->map(function ($activity) {
                $activityImage = $activity->mainImage();
                $description = $this->lang === 'en' && !empty($activity->description_en)
                    ? $activity->description_en
                    : $activity->description;

                return [
                    'id' => $activity->id,
                    'name' => $this->lang === 'en' && !empty($activity->name_en) 
                        ? $activity->name_en 
                        : $activity->name,
                    'slug' => $activity->slug,
                    'description' => Str::limit(strip_tags($description), 500, '...'),
                    'image_preview' => $activityImage ? $activityImage->preview_url : null,
                    'order' => $activity->order,
                ];
            })->values(),
            'meta' => [
                'locale' => $this->lang,
                'has_english' => !empty($this->name_en) && !empty($this->description_en),
                'available_languages' => $this->getAvailableLanguages(),
            ],
        ];
    }

    /**
     * Obtiene los idiomas disponibles para esta categoría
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
