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
 * Widget de cobertura multilingüe
 * Muestra % de contenido con traducciones en inglés
 */
class MultilingualCoverageWidget extends Widget
{
    protected static ?int $sort = 7;
    
    protected static string $view = 'filament.widgets.multilingual-coverage-widget';
    
    protected int | string | array $columnSpan = 'full';

    public function getCoverageData(): array
    {
        return [
            'routes' => $this->getRoutesCoverage(),
            'pois' => $this->getPOIsCoverage(),
            'activities' => $this->getActivitiesCoverage(),
            'news' => $this->getNewsCoverage(),
            'faqs' => $this->getFaqsCoverage(),
            'overall' => $this->getOverallCoverage(),
        ];
    }

    private function getRoutesCoverage(): array
    {
        $total = Route::where('status', 'publicado')->count();
        $translated = Route::where('status', 'publicado')
            ->whereNotNull('description_en')
            ->where('description_en', '!=', '')
            ->count();

        return [
            'total' => $total,
            'translated' => $translated,
            'percentage' => $total > 0 ? round(($translated / $total) * 100) : 0,
        ];
    }

    private function getPOIsCoverage(): array
    {
        $total = PointOfInterest::where('status', 'publicado')->count();
        $translated = PointOfInterest::where('status', 'publicado')
            ->whereNotNull('description_en')
            ->where('description_en', '!=', '')
            ->count();

        return [
            'total' => $total,
            'translated' => $translated,
            'percentage' => $total > 0 ? round(($translated / $total) * 100) : 0,
        ];
    }

    private function getActivitiesCoverage(): array
    {
        $total = OtherActivity::where('status', 'publicado')->count();
        $translated = OtherActivity::where('status', 'publicado')
            ->whereNotNull('description_en')
            ->where('description_en', '!=', '')
            ->count();

        return [
            'total' => $total,
            'translated' => $translated,
            'percentage' => $total > 0 ? round(($translated / $total) * 100) : 0,
        ];
    }

    private function getNewsCoverage(): array
    {
        $total = News::where('status', 'publicado')->count();
        $translated = News::where('status', 'publicado')
            ->whereNotNull('content_en')
            ->where('content_en', '!=', '')
            ->count();

        return [
            'total' => $total,
            'translated' => $translated,
            'percentage' => $total > 0 ? round(($translated / $total) * 100) : 0,
        ];
    }

    private function getFaqsCoverage(): array
    {
        $total = Faq::where('status', 'publicado')->count();
        $translated = Faq::where('status', 'publicado')
            ->whereNotNull('answer_en')
            ->where('answer_en', '!=', '')
            ->count();

        return [
            'total' => $total,
            'translated' => $translated,
            'percentage' => $total > 0 ? round(($translated / $total) * 100) : 0,
        ];
    }

    private function getOverallCoverage(): array
    {
        $routesData = $this->getRoutesCoverage();
        $poisData = $this->getPOIsCoverage();
        $activitiesData = $this->getActivitiesCoverage();
        $newsData = $this->getNewsCoverage();
        $faqsData = $this->getFaqsCoverage();

        $totalContent = $routesData['total'] + $poisData['total'] + 
                       $activitiesData['total'] + $newsData['total'] + $faqsData['total'];
        $totalTranslated = $routesData['translated'] + $poisData['translated'] + 
                          $activitiesData['translated'] + $newsData['translated'] + $faqsData['translated'];

        return [
            'total' => $totalContent,
            'translated' => $totalTranslated,
            'percentage' => $totalContent > 0 ? round(($totalTranslated / $totalContent) * 100) : 0,
        ];
    }

    public function getColorClass(int $percentage): string
    {
        if ($percentage >= 90) return 'success';
        if ($percentage >= 70) return 'info';
        if ($percentage >= 50) return 'warning';
        return 'danger';
    }
}
