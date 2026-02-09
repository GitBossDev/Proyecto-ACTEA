<?php

declare(strict_types=1);

namespace App\Filament\Resources\ActivityCategoryResource\Pages;

use App\Filament\Resources\ActivityCategoryResource;
use Filament\Resources\Pages\ListRecords;

class ListActivityCategories extends ListRecords
{
    protected static string $resource = ActivityCategoryResource::class;

    /**
     * Categorías de solo consulta - sin botón de crear
     */
    protected function getHeaderActions(): array
    {
        return [
            // Sin acción de crear
        ];
    }
    
    public function getTitle(): string
    {
        return 'Categorías de Actividades (Solo Consulta)';
    }
}
