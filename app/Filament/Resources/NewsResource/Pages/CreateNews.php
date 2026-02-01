<?php

declare(strict_types=1);

namespace App\Filament\Resources\NewsResource\Pages;

use App\Filament\Resources\NewsResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;
use App\Helpers\DebugLogger;
use Illuminate\Support\Facades\Log;

class CreateNews extends CreateRecord
{
    protected static string $resource = NewsResource::class;

    /**
     * Mutar datos antes de crear para generar slug único y asignar usuario
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Generar slug único basado en el título
        $data['slug'] = \App\Models\News::generateUniqueSlug($data['title']);
        
        DebugLogger::info('Slug generado para nueva noticia', [
            'title' => $data['title'],
            'slug' => $data['slug'],
        ]);
        
        // Asignar usuario automáticamente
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
     * Después de crear, vincular recursos existentes
     */
    protected function afterCreate(): void
    {
        Log::info('[CREATE] Vinculando recursos', [
            'news_id' => $this->record->id,
            'main_image_resource_id' => $this->data['main_image_resource_id'] ?? null,
            'pdf_resource_id' => $this->data['pdf_resource_id'] ?? null,
        ]);
        
        // Vincular imagen si existe
        if (!empty($this->data['main_image_resource_id'])) {
            $this->record->resources()->attach($this->data['main_image_resource_id'], ['type' => 'main']);
            Log::info('[CREATE] Imagen vinculada', ['resource_id' => $this->data['main_image_resource_id']]);
        }
        
        // Vincular PDF si existe
        if (!empty($this->data['pdf_resource_id'])) {
            $this->record->resources()->attach($this->data['pdf_resource_id'], ['type' => 'pdf']);
            Log::info('[CREATE] PDF vinculado', ['resource_id' => $this->data['pdf_resource_id']]);
        }
    }
}
