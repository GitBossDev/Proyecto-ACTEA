<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource para listado de rutas (marcadores en mapa)
 * 
 * Devuelve solo los campos necesarios para poblar el mapa inicial
 * con marcadores de rutas y aplicar filtros
 */
class RouteListResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = $request->query('lang', 'es');
        
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'start_latitude' => (float) $this->start_latitude,
            'start_longitude' => (float) $this->start_longitude,
            'difficulty' => $this->difficulty,
            'duration_minutes' => (int) $this->duration_minutes,
        ];
    }
}
