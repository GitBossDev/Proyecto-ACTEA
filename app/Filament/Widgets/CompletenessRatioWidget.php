<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\Route;
use App\Models\PointOfInterest;
use App\Models\OtherActivity;
use App\Models\News;
use Filament\Widgets\Widget;

/**
 * Widget de ratio de completitud
 * Score de calidad del contenido basado en campos completados
 */
class CompletenessRatioWidget extends Widget
{
    protected static ?int $sort = 8;
    
    protected static string $view = 'filament.widgets.completeness-ratio-widget';
    
    protected int | string | array $columnSpan = 'full';

    public function getCompletenessData(): array
    {
        return [
            'routes' => $this->getRoutesCompleteness(),
            'pois' => $this->getPOIsCompleteness(),
            'activities' => $this->getActivitiesCompleteness(),
            'news' => $this->getNewsCompleteness(),
            'overall' => $this->getOverallScore(),
        ];
    }

    private function getRoutesCompleteness(): array
    {
        $routes = Route::where('status', 'publicado')->get();
        $scores = [];

        foreach ($routes as $route) {
            $score = 0;
            $maxScore = 100;

            // Campos básicos (40 puntos)
            if (!empty($route->description)) $score += 10;
            if (!empty($route->distance_km)) $score += 10;
            if (!empty($route->duration_minutes)) $score += 10;
            if (!empty($route->difficulty)) $score += 10;

            // Traducción inglés (20 puntos)
            if (!empty($route->description_en)) $score += 20;

            // Recursos multimedia (30 puntos)
            if ($route->resources()->wherePivot('type', 'hero')->exists()) $score += 10;
            if ($route->resources()->wherePivot('type', 'gpx')->exists()) $score += 10;
            if ($route->resources()->wherePivot('type', 'pdf')->exists()) $score += 10;

            // Google Maps (10 puntos)
            if (!empty($route->google_maps_url)) $score += 10;

            $scores[] = $score;
        }

        $avgScore = !empty($scores) ? (int) round(array_sum($scores) / count($scores)) : 0;

        return [
            'score' => $avgScore,
            'count' => count($scores),
            'complete' => count(array_filter($scores, fn($s) => $s === 100)),
        ];
    }

    private function getPOIsCompleteness(): array
    {
        $pois = PointOfInterest::where('status', 'publicado')->get();
        $scores = [];

        foreach ($pois as $poi) {
            $score = 0;

            // Campos básicos (40 puntos)
            if (!empty($poi->description)) $score += 20;
            if (!empty($poi->latitude) && !empty($poi->longitude)) $score += 20;

            // Traducción inglés (20 puntos)
            if (!empty($poi->description_en)) $score += 20;

            // Multimedia (40 puntos)
            if ($poi->resources()->wherePivot('type', 'image')->exists()) $score += 15;
            if ($poi->resources()->wherePivot('type', 'audio')->exists()) $score += 15;
            if (!empty($poi->youtube_url)) $score += 10;

            $scores[] = $score;
        }

        $avgScore = !empty($scores) ? (int) round(array_sum($scores) / count($scores)) : 0;

        return [
            'score' => $avgScore,
            'count' => count($scores),
            'complete' => count(array_filter($scores, fn($s) => $s === 100)),
        ];
    }

    private function getActivitiesCompleteness(): array
    {
        $activities = OtherActivity::where('status', 'publicado')->get();
        $scores = [];

        foreach ($activities as $activity) {
            $score = 0;

            // Campos básicos (50 puntos)
            if (!empty($activity->description)) $score += 25;
            if (!empty($activity->activity_category_id)) $score += 25;

            // Traducción inglés (30 puntos)
            if (!empty($activity->description_en)) $score += 30;

            // Imagen (20 puntos)
            if ($activity->resources()->exists()) $score += 20;

            $scores[] = $score;
        }

        $avgScore = !empty($scores) ? (int) round(array_sum($scores) / count($scores)) : 0;

        return [
            'score' => $avgScore,
            'count' => count($scores),
            'complete' => count(array_filter($scores, fn($s) => $s === 100)),
        ];
    }

    private function getNewsCompleteness(): array
    {
        $news = News::where('status', 'publicado')->get();
        $scores = [];

        foreach ($news as $item) {
            $score = 0;

            // Campos básicos (50 puntos)
            if (!empty($item->title)) $score += 15;
            if (!empty($item->content)) $score += 35;

            // Traducción inglés (30 puntos)
            if (!empty($item->title_en)) $score += 10;
            if (!empty($item->content_en)) $score += 20;

            // Recursos (20 puntos)
            if ($item->resources()->exists()) $score += 20;

            $scores[] = $score;
        }

        $avgScore = !empty($scores) ? (int) round(array_sum($scores) / count($scores)) : 0;

        return [
            'score' => $avgScore,
            'count' => count($scores),
            'complete' => count(array_filter($scores, fn($s) => $s === 100)),
        ];
    }

    private function getOverallScore(): int
    {
        $routes = $this->getRoutesCompleteness();
        $pois = $this->getPOIsCompleteness();
        $activities = $this->getActivitiesCompleteness();
        $news = $this->getNewsCompleteness();

        // Promedio ponderado
        $totalItems = $routes['count'] + $pois['count'] + $activities['count'] + $news['count'];
        
        if ($totalItems === 0) {
            return 0;
        }

        $weightedSum = ($routes['score'] * $routes['count']) +
                      ($pois['score'] * $pois['count']) +
                      ($activities['score'] * $activities['count']) +
                      ($news['score'] * $news['count']);

        return (int) round($weightedSum / $totalItems);
    }

    public function getScoreColor(int $score): string
    {
        if ($score >= 90) return 'success';
        if ($score >= 75) return 'info';
        if ($score >= 60) return 'warning';
        return 'danger';
    }

    public function getScoreLabel(int $score): string
    {
        if ($score >= 90) return 'Excelente';
        if ($score >= 75) return 'Bueno';
        if ($score >= 60) return 'Aceptable';
        if ($score >= 40) return 'Mejorable';
        return 'Deficiente';
    }
}
