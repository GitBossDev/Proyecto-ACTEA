<?php

declare(strict_types=1);

namespace App\Filament\Resources\NewsResource\Pages;

use App\Filament\Resources\NewsResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;
use App\Helpers\DebugLogger;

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
        DebugLogger::upload('INICIO processUploadedFiles (CREATE)', [
            'news_id' => $this->record->id,
            'data_keys' => array_keys($this->data),
            'has_main_image' => !empty($this->data['main_image_temp']),
            'has_pdf' => !empty($this->data['pdf_file']),
            'memory_mb' => round(memory_get_usage(true) / 1024 / 1024, 2),
        ]);
        
        try {
            // Procesar imagen principal
            if (!empty($this->data['main_image_temp'])) {
                $imagePath = $this->data['main_image_temp'];
                
                DebugLogger::image('Procesando imagen principal', [
                    'temp_path' => $imagePath,
                    'news_id' => $this->record->id,
                ]);
                
                // El archivo ya está en MinIO (disk minio, directorio temp)
                // Descargar temporalmente para procesarlo
                $tempContent = \Illuminate\Support\Facades\Storage::disk('minio')->get($imagePath);
                
                if (!$tempContent) {
                    DebugLogger::error('Archivo no encontrado en MinIO', [
                        'path' => $imagePath,
                    ]);
                    throw new \RuntimeException('No se pudo leer el archivo desde MinIO');
                }
                
                // Crear archivo temporal local para procesarlo
                $tempLocalPath = sys_get_temp_dir() . '/' . basename($imagePath);
                file_put_contents($tempLocalPath, $tempContent);
                
                DebugLogger::debug('Archivo descargado de MinIO', [
                    'minio_path' => $imagePath,
                    'local_path' => $tempLocalPath,
                    'size_bytes' => filesize($tempLocalPath),
                ]);
                
                // Crear UploadedFile desde el archivo temporal local
                $uploadedFile = new \Illuminate\Http\UploadedFile(
                    $tempLocalPath,
                    basename($imagePath),
                    mime_content_type($tempLocalPath),
                    null,
                    true
                );
                
                DebugLogger::success('UploadedFile creado', [
                    'name' => $uploadedFile->getClientOriginalName(),
                    'size_mb' => round($uploadedFile->getSize() / 1024 / 1024, 2),
                    'mime' => $uploadedFile->getMimeType(),
                ]);
                
                // Procesar y almacenar en MinIO
                DebugLogger::upload('Llamando a ImageService');
                $imageService = app(\App\Services\ImageService::class);
                $resource = $imageService->processAndStore($uploadedFile, 'news/images', $this->record->user_id);
                
                DebugLogger::success('Imagen procesada por ImageService', [
                    'resource_id' => $resource->id,
                    'path' => $resource->path,
                ]);
                
                // Vincular recurso con la noticia
                $this->record->resources()->attach($resource->id, ['type' => 'main']);
                DebugLogger::success('Recurso vinculado a noticia');
                
                // Eliminar archivo temporal de MinIO y archivo local
                \Illuminate\Support\Facades\Storage::disk('minio')->delete($imagePath);
                @unlink($tempLocalPath);
                DebugLogger::info('Archivos temporales eliminados');
            }
            
            // Procesar PDF si existe
            if (!empty($this->data['pdf_file'])) {
                $pdfPath = $this->data['pdf_file'];
                
                DebugLogger::pdf('Procesando PDF', [
                    'temp_path' => $pdfPath,
                    'news_id' => $this->record->id,
                ]);
                
                // El archivo ya está en MinIO
                $tempContent = \Illuminate\Support\Facades\Storage::disk('minio')->get($pdfPath);
                
                if ($tempContent) {
                    // Crear archivo temporal local
                    $tempLocalPath = sys_get_temp_dir() . '/' . basename($pdfPath);
                    file_put_contents($tempLocalPath, $tempContent);
                    
                    $uploadedFile = new \Illuminate\Http\UploadedFile(
                        $tempLocalPath,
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
                    
                    // Eliminar archivos temporales
                    \Illuminate\Support\Facades\Storage::disk('minio')->delete($pdfPath);
                    @unlink($tempLocalPath);
                    
                    DebugLogger::success('PDF procesado exitosamente', [
                        'resource_id' => $resource->id,
                    ]);
                }
            }
            
            DebugLogger::success('FIN processUploadedFiles - ÉXITO');
            
        } catch (\Exception $e) {
            DebugLogger::error('ERROR EN processUploadedFiles', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => substr($e->getTraceAsString(), 0, 500),
            ]);
            
            Notification::make()
                ->danger()
                ->title('Error al procesar archivos')
                ->body('La noticia se guardó pero hubo un error al procesar los archivos: ' . $e->getMessage())
                ->send();
        }
    }
}
