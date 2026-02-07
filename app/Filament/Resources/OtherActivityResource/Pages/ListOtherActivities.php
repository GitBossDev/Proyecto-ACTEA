<?php

declare(strict_types=1);

namespace App\Filament\Resources\OtherActivityResource\Pages;

use App\Filament\Resources\OtherActivityResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListOtherActivities extends ListRecords
{
    protected static string $resource = OtherActivityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('order')
                ->label('Ordenar')
                ->icon('heroicon-o-arrows-up-down')
                ->url(fn (): string => OtherActivityResource::getUrl('order'))
                ->color('secondary'),
            Actions\CreateAction::make()
                ->label('Nueva Actividad'),
        ];
    }
}
