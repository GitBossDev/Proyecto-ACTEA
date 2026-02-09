<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\Route;
use App\Models\PointOfInterest;
use App\Models\OtherActivity;
use App\Models\News;
use App\Models\Faq;
use Filament\Widgets\Widget;

/**
 * Widget de estado del contenido por flujo de trabajo
 * Muestra distribución de contenido por estado: borrador/pendiente/publicado
 */
class ContentStatusWidget extends Widget
{
    protected static ?int $sort = 4;
    
    protected static string $view = 'filament.widgets.content-status-widget';
    
    protected int | string | array $columnSpan = 'full';

    public function getContentStatus(): array
    {
        return [
            'routes' => [
                'label' => 'Rutas',
                'icon' => 'heroicon-o-map',
                'borrador' => Route::where('status', 'borrador')->count(),
                'pendiente' => Route::where('status', 'pendiente')->count(),
                'publicado' => Route::where('status', 'publicado')->count(),
                'total' => Route::count(),
            ],
            'pois' => [
                'label' => 'Puntos de Interés',
                'icon' => 'heroicon-o-map-pin',
                'borrador' => PointOfInterest::where('status', 'borrador')->count(),
                'pendiente' => PointOfInterest::where('status', 'pendiente')->count(),
                'publicado' => PointOfInterest::where('status', 'publicado')->count(),
                'total' => PointOfInterest::count(),
            ],
            'activities' => [
                'label' => 'Actividades',
                'icon' => 'heroicon-o-building-storefront',
                'borrador' => OtherActivity::where('status', 'borrador')->count(),
                'pendiente' => OtherActivity::where('status', 'pendiente')->count(),
                'publicado' => OtherActivity::where('status', 'publicado')->count(),
                'total' => OtherActivity::count(),
            ],
            'news' => [
                'label' => 'Noticias',
                'icon' => 'heroicon-o-newspaper',
                'borrador' => News::where('status', 'borrador')->count(),
                'pendiente' => News::where('status', 'pendiente')->count(),
                'publicado' => News::where('status', 'publicado')->count(),
                'total' => News::count(),
            ],
            'faqs' => [
                'label' => 'Preguntas Frecuentes',
                'icon' => 'heroicon-o-question-mark-circle',
                'borrador' => Faq::where('status', 'borrador')->count(),
                'pendiente' => Faq::where('status', 'pendiente')->count(),
                'publicado' => Faq::where('status', 'publicado')->count(),
                'total' => Faq::count(),
            ],
        ];
    }

    public function getTotalByStatus(): array
    {
        $status = $this->getContentStatus();
        
        return [
            'borrador' => array_sum(array_column($status, 'borrador')),
            'pendiente' => array_sum(array_column($status, 'pendiente')),
            'publicado' => array_sum(array_column($status, 'publicado')),
            'total' => array_sum(array_column($status, 'total')),
        ];
    }

    public function getPublicationRate(): int
    {
        $totals = $this->getTotalByStatus();
        
        if ($totals['total'] === 0) {
            return 0;
        }
        
        return (int) round(($totals['publicado'] / $totals['total']) * 100);
    }
}
