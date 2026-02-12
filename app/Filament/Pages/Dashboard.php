<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-home';
    
    protected static string $view = 'filament.pages.dashboard';

    public function getWidgets(): array
    {
        return [
            // Fase 1: KPIs y Rankings
            \App\Filament\Widgets\ContentStatsWidget::class,
            \App\Filament\Widgets\TopRoutesWidget::class,
            \App\Filament\Widgets\TopPOIsWidget::class,
            \App\Filament\Widgets\ContentStatusWidget::class,
            
            // Fase 3: Métricas operacionales
            \App\Filament\Widgets\StorageUsageWidget::class,
            \App\Filament\Widgets\MultilingualCoverageWidget::class,
            \App\Filament\Widgets\CompletenessRatioWidget::class,
        ];
    }

    public function getColumns(): int | string | array
    {
        return 2;
    }
}
