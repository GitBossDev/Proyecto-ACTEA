<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\PointOfInterest;
use Filament\Widgets\Widget;

/**
 * Widget TOP 5 Puntos de Interés más visitados
 * Engagement y popularidad de POIs
 */
class TopPOIsWidget extends Widget
{
    protected static ?int $sort = 3;
    
    protected static string $view = 'filament.widgets.top-pois-widget';
    
    protected int | string | array $columnSpan = 'full';

    public function getTopPOIs(): array
    {
        $pois = PointOfInterest::where('status', 'publicado')
            ->orderBy('views_count', 'DESC')
            ->limit(5)
            ->get()
            ->map(function ($poi) {
                // Obtener imagen principal
                $imageResource = $poi->resources()
                    ->wherePivot('type', 'image')
                    ->first();
                
                // Construir URL para imagen preview
                $imageUrl = null;
                if ($imageResource) {
                    $pathInfo = pathinfo($imageResource->filename);
                    $previewFilename = $pathInfo['filename'] . '_preview.' . $pathInfo['extension'];
                    $previewPath = dirname($imageResource->path) . '/' . $previewFilename;
                    $imageUrl = url("minio-proxy/{$previewPath}");
                }

                return [
                    'id' => $poi->id,
                    'name' => $poi->name,
                    'views_count' => $poi->views_count,
                    'has_audio' => $poi->resources()->wherePivot('type', 'audio')->exists(),
                    'has_video' => !empty($poi->youtube_url),
                    'image_url' => $imageUrl,
                    'percentage' => 0,
                ];
            })
            ->toArray();

        // Calcular porcentajes relativos al máximo
        if (!empty($pois)) {
            $maxViews = max(array_column($pois, 'views_count'));
            foreach ($pois as &$poi) {
                $poi['percentage'] = $maxViews > 0 
                    ? round(($poi['views_count'] / $maxViews) * 100) 
                    : 0;
            }
        }

        return $pois;
    }
}
