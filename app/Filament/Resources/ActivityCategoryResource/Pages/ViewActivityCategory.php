<?php

declare(strict_types=1);

namespace App\Filament\Resources\ActivityCategoryResource\Pages;

use App\Filament\Resources\ActivityCategoryResource;
use Filament\Resources\Pages\ViewRecord;

class ViewActivityCategory extends ViewRecord
{
    protected static string $resource = ActivityCategoryResource::class;

    /**
     * Sin acciones de edición o eliminación
     */
    protected function getHeaderActions(): array
    {
        return [
            // Sin acciones
        ];
    }
    
    public function getTitle(): string
    {
        return 'Ver Categoría (Solo Lectura)';
    }
}
