<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivityCategoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        $lang = $request->input('lang', 'es');

        return [
            'id' => $this->id,
            'name' => $lang === 'en' && !empty($this->name_en) ? $this->name_en : $this->name,
            'slug' => $this->slug,
            'image_preview' => $this->mainImage() ? $this->mainImage()->preview_url : null,
        ];
    }
}
