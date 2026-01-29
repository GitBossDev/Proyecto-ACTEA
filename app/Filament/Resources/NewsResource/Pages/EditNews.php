<?php

declare(strict_types=1);

namespace App\Filament\Resources\NewsResource\Pages;

use App\Filament\Resources\NewsResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;

class EditNews extends EditRecord
{
    protected static string $resource = NewsResource::class;

    /**
     * Acciones del header
     */
    protected function getHeaderActions(): array
    {
        $actions = [
            Actions\DeleteAction::make(),
        ];

        // Acciones según el rol del usuario
        $user = auth()->user();
        $record = $this->record;

        // Si es admin, puede aprobar/rechazar noticias pendientes
        if ($user->role === 'admin' && $record->status === 'pendiente') {
            $actions[] = Actions\Action::make('approve')
                ->label('Aprobar y Publicar')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->action(function () {
                    $this->record->update([
                        'status' => 'publicado',
                        'published_at' => now(),
                    ]);

                    Notification::make()
                        ->success()
                        ->title('Noticia publicada')
                        ->body('La noticia ha sido aprobada y publicada correctamente')
                        ->send();

                    return redirect($this->getResource()::getUrl('index'));
                });

            $actions[] = Actions\Action::make('reject')
                ->label('Rechazar')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->requiresConfirmation()
                ->action(function () {
                    $this->record->update([
                        'status' => 'borrador',
                    ]);

                    Notification::make()
                        ->warning()
                        ->title('Noticia rechazada')
                        ->body('La noticia fue devuelta a borrador')
                        ->send();

                    return redirect($this->getResource()::getUrl('index'));
                });
        }

        return $actions;
    }

    /**
     * Acciones personalizadas en el formulario
     */
    protected function getFormActions(): array
    {
        $record = $this->record;
        $user = auth()->user();

        $actions = [];

        // Guardar cambios
        $actions[] = Actions\Action::make('save')
            ->label('Guardar Cambios')
            ->icon('heroicon-o-check')
            ->action('save');

        // Si es borrador, permitir proponer
        if ($record->status === 'borrador') {
            $actions[] = Actions\Action::make('propose')
                ->label('Proponer para Aprobación')
                ->icon('heroicon-o-paper-airplane')
                ->color('warning')
                ->requiresConfirmation()
                ->action(function () {
                    $this->record->update(['status' => 'pendiente']);
                    
                    Notification::make()
                        ->success()
                        ->title('Noticia propuesta')
                        ->body('La noticia fue enviada para aprobación')
                        ->send();

                    $this->redirect($this->getResource()::getUrl('index'));
                });
        }

        // Cancelar
        $actions[] = Actions\Action::make('cancel')
            ->label('Cancelar')
            ->url($this->getResource()::getUrl('index'))
            ->color('gray');

        return $actions;
    }

    /**
     * Redireccionar después de guardar
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
