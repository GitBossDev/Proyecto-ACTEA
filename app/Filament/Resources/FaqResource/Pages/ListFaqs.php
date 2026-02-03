<?php

declare(strict_types=1);

namespace App\Filament\Resources\FaqResource\Pages;

use App\Filament\Resources\FaqResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListFaqs extends ListRecords
{
    protected static string $resource = FaqResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('order')
                ->label('Ordenar FAQs')
                ->icon('heroicon-o-arrows-up-down')
                ->color('warning')
                ->url(fn () => FaqResource::getUrl('order')),
            Actions\CreateAction::make()
                ->label('Nueva FAQ'),
        ];
    }
}
