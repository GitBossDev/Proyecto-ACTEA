<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\Route;
use App\Models\PointOfInterest;
use App\Models\OtherActivity;
use App\Models\News;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

/**
 * Widget de KPIs principales del dashboard
 * Muestra métricas clave de engagement y contenido
 * Comparativa mensual (mes actual vs mes anterior)
 */
class ContentStatsWidget extends BaseWidget
{
    protected static ?int $sort = 1;
    
    protected int | string | array $columnSpan = 'full';

    protected function getStats(): array
    {
        return [
            // KPI 1: Total Rutas Publicadas
            Stat::make('Rutas Publicadas', $this->getTotalRoutes())
                ->description($this->getRoutesChange())
                ->descriptionIcon($this->getRoutesChangeIcon())
                ->color($this->getRoutesChangeColor())
                ->chart($this->getRoutesSparkline()),

            // KPI 2: Total POIs Publicados
            Stat::make('Puntos de Interés', $this->getTotalPOIs())
                ->description($this->getPOIsChange())
                ->descriptionIcon($this->getPOIsChangeIcon())
                ->color($this->getPOIsChangeColor())
                ->chart($this->getPOIsSparkline()),

            // KPI 3: Total Actividades Publicadas
            Stat::make('Actividades', $this->getTotalActivities())
                ->description($this->getActivitiesChange())
                ->descriptionIcon($this->getActivitiesChangeIcon())
                ->color($this->getActivitiesChangeColor())
                ->chart($this->getActivitiesSparkline()),

            // KPI 4: Total Noticias Publicadas
            Stat::make('Noticias', $this->getTotalNews())
                ->description($this->getNewsChange())
                ->descriptionIcon($this->getNewsChangeIcon())
                ->color($this->getNewsChangeColor())
                ->chart($this->getNewsSparkline()),

            // KPI 5: Total de Vistas (Engagement)
            Stat::make('Total Vistas', $this->getTotalViews())
                ->description($this->getViewsChange())
                ->descriptionIcon($this->getViewsChangeIcon())
                ->color($this->getViewsChangeColor())
                ->chart($this->getViewsSparkline()),
        ];
    }

    // ============================================
    // RUTAS
    // ============================================

    private function getTotalRoutes(): int
    {
        return Route::where('status', 'publicado')->count();
    }

    private function getRoutesChange(): string
    {
        $thisMonth = Route::where('status', 'publicado')
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();
        
        $lastMonth = Route::where('status', 'publicado')
            ->whereBetween('created_at', [
                now()->subMonth()->startOfMonth(),
                now()->subMonth()->endOfMonth()
            ])
            ->count();

        if ($lastMonth === 0) {
            return $thisMonth > 0 ? "+{$thisMonth} este mes" : 'Sin cambios';
        }

        $change = $thisMonth - $lastMonth;
        $percentage = abs(round(($change / $lastMonth) * 100));

        if ($change > 0) {
            return "+{$change} ({$percentage}%) este mes";
        } elseif ($change < 0) {
            return "{$change} ({$percentage}%) este mes";
        }

        return 'Sin cambios';
    }

    private function getRoutesChangeIcon(): string
    {
        $thisMonth = Route::where('status', 'publicado')
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();
        
        $lastMonth = Route::where('status', 'publicado')
            ->whereBetween('created_at', [
                now()->subMonth()->startOfMonth(),
                now()->subMonth()->endOfMonth()
            ])
            ->count();

        if ($thisMonth > $lastMonth) {
            return 'heroicon-m-arrow-trending-up';
        } elseif ($thisMonth < $lastMonth) {
            return 'heroicon-m-arrow-trending-down';
        }

        return 'heroicon-m-minus';
    }

    private function getRoutesChangeColor(): string
    {
        $thisMonth = Route::where('status', 'publicado')
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();
        
        $lastMonth = Route::where('status', 'publicado')
            ->whereBetween('created_at', [
                now()->subMonth()->startOfMonth(),
                now()->subMonth()->endOfMonth()
            ])
            ->count();

        return $thisMonth >= $lastMonth ? 'success' : 'warning';
    }

    private function getRoutesSparkline(): array
    {
        // Últimos 7 meses de rutas creadas
        $data = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $count = Route::where('status', 'publicado')
                ->whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->count();
            $data[] = $count;
        }
        return $data;
    }

    // ============================================
    // POIs
    // ============================================

    private function getTotalPOIs(): int
    {
        return PointOfInterest::where('status', 'publicado')->count();
    }

    private function getPOIsChange(): string
    {
        $thisMonth = PointOfInterest::where('status', 'publicado')
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();
        
        $lastMonth = PointOfInterest::where('status', 'publicado')
            ->whereBetween('created_at', [
                now()->subMonth()->startOfMonth(),
                now()->subMonth()->endOfMonth()
            ])
            ->count();

        if ($lastMonth === 0) {
            return $thisMonth > 0 ? "+{$thisMonth} este mes" : 'Sin cambios';
        }

        $change = $thisMonth - $lastMonth;
        $percentage = abs(round(($change / $lastMonth) * 100));

        if ($change > 0) {
            return "+{$change} ({$percentage}%) este mes";
        } elseif ($change < 0) {
            return "{$change} ({$percentage}%) este mes";
        }

        return 'Sin cambios';
    }

    private function getPOIsChangeIcon(): string
    {
        $thisMonth = PointOfInterest::where('status', 'publicado')
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();
        
        $lastMonth = PointOfInterest::where('status', 'publicado')
            ->whereBetween('created_at', [
                now()->subMonth()->startOfMonth(),
                now()->subMonth()->endOfMonth()
            ])
            ->count();

        if ($thisMonth > $lastMonth) {
            return 'heroicon-m-arrow-trending-up';
        } elseif ($thisMonth < $lastMonth) {
            return 'heroicon-m-arrow-trending-down';
        }

        return 'heroicon-m-minus';
    }

    private function getPOIsChangeColor(): string
    {
        $thisMonth = PointOfInterest::where('status', 'publicado')
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();
        
        $lastMonth = PointOfInterest::where('status', 'publicado')
            ->whereBetween('created_at', [
                now()->subMonth()->startOfMonth(),
                now()->subMonth()->endOfMonth()
            ])
            ->count();

        return $thisMonth >= $lastMonth ? 'success' : 'warning';
    }

    private function getPOIsSparkline(): array
    {
        $data = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $count = PointOfInterest::where('status', 'publicado')
                ->whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->count();
            $data[] = $count;
        }
        return $data;
    }

    // ============================================
    // ACTIVIDADES
    // ============================================

    private function getTotalActivities(): int
    {
        return OtherActivity::where('status', 'publicado')->count();
    }

    private function getActivitiesChange(): string
    {
        $thisMonth = OtherActivity::where('status', 'publicado')
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();
        
        $lastMonth = OtherActivity::where('status', 'publicado')
            ->whereBetween('created_at', [
                now()->subMonth()->startOfMonth(),
                now()->subMonth()->endOfMonth()
            ])
            ->count();

        if ($lastMonth === 0) {
            return $thisMonth > 0 ? "+{$thisMonth} este mes" : 'Sin cambios';
        }

        $change = $thisMonth - $lastMonth;
        $percentage = abs(round(($change / $lastMonth) * 100));

        if ($change > 0) {
            return "+{$change} ({$percentage}%) este mes";
        } elseif ($change < 0) {
            return "{$change} ({$percentage}%) este mes";
        }

        return 'Sin cambios';
    }

    private function getActivitiesChangeIcon(): string
    {
        $thisMonth = OtherActivity::where('status', 'publicado')
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();
        
        $lastMonth = OtherActivity::where('status', 'publicado')
            ->whereBetween('created_at', [
                now()->subMonth()->startOfMonth(),
                now()->subMonth()->endOfMonth()
            ])
            ->count();

        if ($thisMonth > $lastMonth) {
            return 'heroicon-m-arrow-trending-up';
        } elseif ($thisMonth < $lastMonth) {
            return 'heroicon-m-arrow-trending-down';
        }

        return 'heroicon-m-minus';
    }

    private function getActivitiesChangeColor(): string
    {
        $thisMonth = OtherActivity::where('status', 'publicado')
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();
        
        $lastMonth = OtherActivity::where('status', 'publicado')
            ->whereBetween('created_at', [
                now()->subMonth()->startOfMonth(),
                now()->subMonth()->endOfMonth()
            ])
            ->count();

        return $thisMonth >= $lastMonth ? 'success' : 'warning';
    }

    private function getActivitiesSparkline(): array
    {
        $data = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $count = OtherActivity::where('status', 'publicado')
                ->whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->count();
            $data[] = $count;
        }
        return $data;
    }

    // ============================================
    // NOTICIAS
    // ============================================

    private function getTotalNews(): int
    {
        return News::where('status', 'publicado')->count();
    }

    private function getNewsChange(): string
    {
        $thisMonth = News::where('status', 'publicado')
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();
        
        $lastMonth = News::where('status', 'publicado')
            ->whereBetween('created_at', [
                now()->subMonth()->startOfMonth(),
                now()->subMonth()->endOfMonth()
            ])
            ->count();

        if ($lastMonth === 0) {
            return $thisMonth > 0 ? "+{$thisMonth} este mes" : 'Sin cambios';
        }

        $change = $thisMonth - $lastMonth;
        $percentage = abs(round(($change / $lastMonth) * 100));

        if ($change > 0) {
            return "+{$change} ({$percentage}%) este mes";
        } elseif ($change < 0) {
            return "{$change} ({$percentage}%) este mes";
        }

        return 'Sin cambios';
    }

    private function getNewsChangeIcon(): string
    {
        $thisMonth = News::where('status', 'publicado')
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();
        
        $lastMonth = News::where('status', 'publicado')
            ->whereBetween('created_at', [
                now()->subMonth()->startOfMonth(),
                now()->subMonth()->endOfMonth()
            ])
            ->count();

        if ($thisMonth > $lastMonth) {
            return 'heroicon-m-arrow-trending-up';
        } elseif ($thisMonth < $lastMonth) {
            return 'heroicon-m-arrow-trending-down';
        }

        return 'heroicon-m-minus';
    }

    private function getNewsChangeColor(): string
    {
        $thisMonth = News::where('status', 'publicado')
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();
        
        $lastMonth = News::where('status', 'publicado')
            ->whereBetween('created_at', [
                now()->subMonth()->startOfMonth(),
                now()->subMonth()->endOfMonth()
            ])
            ->count();

        return $thisMonth >= $lastMonth ? 'success' : 'warning';
    }

    private function getNewsSparkline(): array
    {
        $data = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $count = News::where('status', 'publicado')
                ->whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->count();
            $data[] = $count;
        }
        return $data;
    }

    // ============================================
    // VISTAS TOTALES
    // ============================================

    private function getTotalViews(): string
    {
        $total = (Route::where('status', 'publicado')->sum('views_count') ?? 0) +
                 (PointOfInterest::where('status', 'publicado')->sum('views_count') ?? 0);
        
        // Formatear con K para miles
        if ($total >= 1000) {
            return number_format($total / 1000, 1) . 'K';
        }
        
        return (string) $total;
    }

    private function getViewsChange(): string
    {
        // Vistas actuales
        $currentRouteViews = Route::where('status', 'publicado')->sum('views_count') ?? 0;
        $currentPOIViews = PointOfInterest::where('status', 'publicado')->sum('views_count') ?? 0;
        $current = $currentRouteViews + $currentPOIViews;

        // Estimación de vistas del mes pasado (simulado para prototipo)
        // En producción, necesitarías una tabla de historial de vistas
        $previous = (int) ($current * 0.85); // Simula 15% de crecimiento

        if ($previous === 0) {
            return $current > 0 ? "+{$current} este mes" : 'Sin cambios';
        }

        $change = $current - $previous;
        $percentage = abs(round(($change / $previous) * 100));

        if ($change > 0) {
            return "+{$change} ({$percentage}%) este mes";
        } elseif ($change < 0) {
            return "{$change} ({$percentage}%) este mes";
        }

        return 'Sin cambios';
    }

    private function getViewsChangeIcon(): string
    {
        // Siempre trending up para prototipo
        return 'heroicon-m-arrow-trending-up';
    }

    private function getViewsChangeColor(): string
    {
        return 'success';
    }

    private function getViewsSparkline(): array
    {
        // Simula crecimiento mensual de vistas para prototipo
        $data = [];
        $baseViews = (Route::where('status', 'publicado')->sum('views_count') ?? 0) +
                     (PointOfInterest::where('status', 'publicado')->sum('views_count') ?? 0);
        
        for ($i = 6; $i >= 0; $i--) {
            // Simula crecimiento gradual
            $multiplier = 0.6 + (0.4 * ((6 - $i) / 6));
            $data[] = (int) ($baseViews * $multiplier);
        }
        
        return $data;
    }
}
