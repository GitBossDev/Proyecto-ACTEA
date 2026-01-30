<?php

declare(strict_types=1);

namespace App\Filament\Resources\NewsResource\Pages;

use App\Filament\Resources\NewsResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;

class CreateNews extends CreateRecord
{
    protected static string $resource = NewsResource::class;

    /**
     * Redireccionar después de crear
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    /**
     * Acciones personalizadas en el formulario
     */
    protected function getFormActions(): array
    {
        return [
            // Botón: Guardar como Borrador
            Actions\Action::make('save_draft')
                ->label('Guardar como Borrador')
                ->icon('heroicon-o-document-text')
                ->color('secondary')
                ->action(function () {
                    $this->data['status'] = 'borrador';
                    $this->create();
                    
                    Notification::make()
                        ->success()
                        ->title('Borrador guardado')
                        ->body('La noticia se guardó como borrador')
                        ->send();
                }),

            // Botón: Proponer para Aprobación
            Actions\Action::make('propose')
                ->label('Proponer para Aprobación')
                ->icon('heroicon-o-paper-airplane')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Proponer noticia para aprobación')
                ->modalDescription('Esta noticia será enviada para que un administrador la revise y publique.')
                ->modalSubmitActionLabel('Sí, proponer')
                ->action(function () {
                    $this->data['status'] = 'pendiente';
                    $this->create();
                    
                    Notification::make()
                        ->success()
                        ->title('Noticia propuesta')
                        ->body('La noticia fue enviada para aprobación del administrador')
                        ->send();
                }),

            // Botón: Cancelar
            Actions\Action::make('cancel')
                ->label('Cancelar')
                ->url($this->getResource()::getUrl('index'))
                ->color('gray'),
        ];
    }

    /**
     * Asignar usuario automáticamente antes de crear
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = auth()->id();
        
        // Si es borrador, no asignar fecha de publicación
        if ($data['status'] === 'borrador') {
            $data['published_at'] = null;
        }
        
        // Si es pendiente, tampoco asignar fecha (la asigna el admin al aprobar)
        if ($data['status'] === 'pendiente') {
            $data['published_at'] = null;
        }

        return $data;
    }

    /**
     * Después de crear, vincular la imagen principal con la noticia
     */
    protected function afterCreate(): void
    {
        $resourceId = $this->data['_main_image_resource_id'] ?? null;
        
        if ($resourceId && $this->record) {
            $this->record->resources()->attach($resourceId, ['type' => 'main']);
        }
    }
}
