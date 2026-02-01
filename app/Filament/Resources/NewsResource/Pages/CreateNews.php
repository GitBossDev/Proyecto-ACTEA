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
     * Después de crear, procesar y vincular archivos subidos
     */
    protected function afterCreate(): void
    {
        $this->processUploadedFiles();
    }

    /**
     * Procesar archivos subidos temporalmente y moverlos a MinIO
     */
    protected function processUploadedFiles(): void
    {
        try {
            // Procesar imagen principal
            if (!empty($this->data['main_image_temp'])) {
                $imagePath = $this->data['main_image_temp'];
                
                \Illuminate\Support\Facades\Log::info('CreateNews: Procesando imagen principal', [
                    'temp_path' => $imagePath,
                    'news_id' => $this->record->id,
                ]);
                
                // Obtener el archivo temporal
                $tempFilePath = storage_path('app/public/' . $imagePath);
                
                if (file_exists($tempFilePath)) {
                    // Crear UploadedFile desde el archivo temporal
                    $uploadedFile = new \Illuminate\Http\UploadedFile(
                        $tempFilePath,
                        basename($imagePath),
                        mime_content_type($tempFilePath),
                        null,
                        true
                    );
                    
                    // Procesar y almacenar en MinIO
                    $imageService = app(\App\Services\ImageService::class);
                    $resource = $imageService->processAndStore($uploadedFile, 'news/images', $this->record->user_id);
                    
                    // Vincular recurso con la noticia
                    $this->record->resources()->attach($resource->id, ['type' => 'main']);
                    
                    // Eliminar archivo temporal
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($imagePath);
                    
                    \Illuminate\Support\Facades\Log::info('CreateNews: Imagen procesada exitosamente', [
                        'resource_id' => $resource->id,
                    ]);
                }
            }
            
            // Procesar PDF si existe
            if (!empty($this->data['pdf_file'])) {
                $pdfPath = $this->data['pdf_file'];
                
                \Illuminate\Support\Facades\Log::info('CreateNews: Procesando PDF', [
                    'temp_path' => $pdfPath,
                    'news_id' => $this->record->id,
                ]);
                
                $tempFilePath = storage_path('app/public/' . $pdfPath);
                
                if (file_exists($tempFilePath)) {
                    $uploadedFile = new \Illuminate\Http\UploadedFile(
                        $tempFilePath,
                        basename($pdfPath),
                        'application/pdf',
                        null,
                        true
                    );
                    
                    $pdfService = app(\App\Services\PdfService::class);
                    $pdfData = $pdfService->store($uploadedFile, 'news/pdfs');
                    
                    // Crear recurso para el PDF
                    $resource = \App\Models\Resource::create([
                        'type' => 'document',
                        'path' => $pdfData['path'],
                        'filename' => $this->data['pdf_filename'] ?? $pdfData['original_name'],
                        'mime_type' => 'application/pdf',
                        'size' => $uploadedFile->getSize(),
                        'user_id' => $this->record->user_id,
                    ]);
                    
                    // Vincular recurso con la noticia
                    $this->record->resources()->attach($resource->id, ['type' => 'pdf']);
                    
                    // Eliminar archivo temporal
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($pdfPath);
                    
                    \Illuminate\Support\Facades\Log::info('CreateNews: PDF procesado exitosamente', [
                        'resource_id' => $resource->id,
                    ]);
                }
            }
            
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('CreateNews: Error procesando archivos', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            Notification::make()
                ->danger()
                ->title('Error al procesar archivos')
                ->body('La noticia se guardó pero hubo un error al procesar los archivos: ' . $e->getMessage())
                ->send();
        }
    }
}
