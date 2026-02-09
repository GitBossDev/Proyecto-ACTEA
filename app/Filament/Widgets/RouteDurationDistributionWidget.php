<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\Route;
use Filament\Widgets\ChartWidget;

/**
 * Widget de distribución de rutas por duración
 * Categoriza rutas en: Corta (<2h), Media (2-4h), Larga (>4h)
 */
class RouteDurationDistributionWidget extends ChartWidget
{
    protected static ?int $sort = 5;
    
    protected static ?string $heading = 'Distribución de Rutas por Duración';
    
    protected static ?string $description = 'Clasificación de rutas según tiempo estimado';
    
    protected int | string | array $columnSpan = 'full';

    protected function getData(): array
    {
        $routes = Route::where('status', 'publicado')->get();

        $cortas = 0;   // < 120 minutos (2 horas)
        $medias = 0;   // 120-240 minutos (2-4 horas)
        $largas = 0;   // > 240 minutos (4+ horas)

        foreach ($routes as $route) {
            $duration = $route->duration_minutes;
            
            if ($duration < 120) {
                $cortas++;
            } elseif ($duration <= 240) {
                $medias++;
            } else {
                $largas++;
            }
        }

        return [
            'datasets' => [
                [
                    'label' => 'Rutas',
                    'data' => [$cortas, $medias, $largas],
                    'backgroundColor' => [
                        'rgb(34, 197, 94)',   // green-500 - Cortas
                        'rgb(251, 146, 60)',  // orange-400 - Medias
                        'rgb(239, 68, 68)',   // red-500 - Largas
                    ],
                    'borderColor' => [
                        'rgb(21, 128, 61)',
                        'rgb(234, 88, 12)',
                        'rgb(185, 28, 28)',
                    ],
                    'borderWidth' => 2,
                ],
            ],
            'labels' => [
                "Cortas (< 2h): {$cortas} rutas",
                "Medias (2-4h): {$medias} rutas",
                "Largas (> 4h): {$largas} rutas",
            ],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                ],
                'tooltip' => [
                    'enabled' => true,
                ],
            ],
            'maintainAspectRatio' => true,
            'responsive' => true,
        ];
    }
}
