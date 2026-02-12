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
     * Categorías predeterminadas con sus actividades relacionadas
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->lang === 'en' && !empty($this->name_en) ? $this->name_en : $this->name,
            'slug' => $this->slug,
            'order' => $this->order,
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
                    'published_at' => $activity->created_at->toDateTimeString(),
                ];
            })->values(),
            'meta' => [
                'locale' => $this->lang,
                'total_activities' => $this->activitiesCount(),
                'published_activities' => $this->publishedActivitiesCount(),
            ],
        ];
    }
}
