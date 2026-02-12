<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\Route;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Storage;

/**
 * Widget que muestra las TOP 5 rutas más visitadas
 * Enfoque en engagement y popularidad del contenido
 */
class TopRoutesWidget extends Widget
{
    protected static ?int $sort = 2;
    
    protected static string $view = 'filament.widgets.top-routes-widget';
    
    protected int | string | array $columnSpan = 'full';

    public function getTopRoutes(): array
    {
        $routes = Route::where('status', 'publicado')
            ->orderBy('views_count', 'DESC')
            ->limit(5)
            ->get()
            ->map(function ($route) {
                // Obtener imagen principal
                $imageResource = $route->resources()
                    ->wherePivot('type', 'hero')
                    ->first();
                
                // Construir URL para imagen preview a través de minio-proxy
                $imageUrl = null;
                if ($imageResource) {
                    $pathInfo = pathinfo($imageResource->filename);
                    $previewFilename = $pathInfo['filename'] . '_preview.' . $pathInfo['extension'];
                    $previewPath = dirname($imageResource->path) . '/' . $previewFilename;
                    $imageUrl = url("minio-proxy/{$previewPath}");
                }

                return [
                    'id' => $route->id,
                    'name' => $route->name,
                    'views_count' => $route->views_count,
                    'difficulty' => $route->difficulty,
                    'distance_km' => $route->distance_km,
                    'duration_minutes' => $route->duration_minutes,
                    'image_url' => $imageUrl,
                    'percentage' => 0, // Calcularemos después
                ];
            })
            ->toArray();

        // Calcular porcentajes relativos al máximo
        if (count($routes) > 0) {
            $maxViews = $routes[0]['views_count'];
            
            foreach ($routes as &$route) {
                $route['percentage'] = $maxViews > 0 
                    ? round(($route['views_count'] / $maxViews) * 100) 
                    : 0;
            }
        }

        return $routes;
    }

    public function getDifficultyColor(string $difficulty): string
    {
        return match($difficulty) {
            'facil' => 'success',
            'moderada' => 'warning',
            'dificil' => 'danger',
            default => 'gray',
        };
    }

    public function getDifficultyLabel(string $difficulty): string
    {
        return match($difficulty) {
            'facil' => 'Fácil',
            'moderada' => 'Moderada',
            'dificil' => 'Difícil',
            default => $difficulty,
        };
    }

    public function formatDuration(int $minutes): string
    {
        $hours = floor($minutes / 60);
        $mins = $minutes % 60;
        
        if ($hours > 0 && $mins > 0) {
            return "{$hours}h {$mins}m";
        } elseif ($hours > 0) {
            return "{$hours}h";
        }
        
        return "{$mins}m";
    }
}
