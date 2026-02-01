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
    
    // Propiedades para almacenar archivos temporales
    protected ?array $tempImagePaths = null;
    protected ?array $tempPdfPaths = null;
    
    // Listeners de Livewire para capturar archivos cuando se suben
    protected $listeners = ['fileUploaded' => 'handleFileUpload'];

    /**
     * Hook de Livewire: se ejecuta cuando cambia cualquier propiedad del componente
     */
    public function updated($name, $value)
    {
        \Illuminate\Support\Facades\Log::info('[LIVEWIRE] Updated triggered', [
            'property' => $name,
            'value_type' => gettype($value),
            'is_array' => is_array($value),
            'value_sample' => is_string($value) ? substr($value, 0, 100) : $value,
        ]);
        
        // Capturar cuando se actualiza main_image_temp
        if ($name === 'data.main_image_temp' && $value) {
            $this->tempImagePaths = is_array($value) ? $value : [$value];
            \Illuminate\Support\Facades\Log::info('[LIVEWIRE] Imagen capturada via updated()', [
                'paths' => $this->tempImagePaths,
            ]);
        }
        
        // Capturar cuando se actualiza pdf_file
        if ($name === 'data.pdf_file' && $value) {
            $this->tempPdfPaths = is_array($value) ? $value : [$value];
            \Illuminate\Support\Facades\Log::info('[LIVEWIRE] PDF capturado via updated()', [
                'paths' => $this->tempPdfPaths,
            ]);
        }
    }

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
        
        // Log completo del estado actual
        \Illuminate\Support\Facades\Log::info('[MUTATE] Estado completo antes de crear', [
            'data_keys' => array_keys($data),
            'tempImagePaths' => $this->tempImagePaths,
            'tempPdfPaths' => $this->tempPdfPaths,
            'all_data' => array_map(function($v) {
                if (is_string($v)) return substr($v, 0, 50);
                if (is_array($v)) return '[array:' . count($v) . ']';
                return gettype($v);
            }, $data),
        ]);
        
        // IMPORTANTE: Capturar archivos temporales AQUÍ antes de que se pierdan
        // Acceder directamente al componente Livewire
        try {
            \Illuminate\Support\Facades\Log::info('[CREATE] INICIANDO CAPTURA DE ARCHIVOS', [
                'has_form' => isset($this->form),
                'form_class' => get_class($this->form),
            ]);
            
            // Si aún no tenemos los archivos de updated(), intentar buscar en componentes
            if (!$this->tempImagePaths || !$this->tempPdfPaths) {
                \Illuminate\Support\Facades\Log::info('[CREATE] Intentando captura via findComponentState');
                
                // Buscar componentes recursivamente
                if (!$this->tempImagePaths) {
                    $this->tempImagePaths = $this->findComponentState($this->form, 'main_image_temp');
                }
                if (!$this->tempPdfPaths) {
                    $this->tempPdfPaths = $this->findComponentState($this->form, 'pdf_file');
                }
            }
            
            \Illuminate\Support\Facades\Log::info('[CREATE] Archivos capturados en mutate', [
                'images' => $this->tempImagePaths,
                'images_type' => gettype($this->tempImagePaths),
                'images_is_empty' => empty($this->tempImagePaths),
                'pdfs' => $this->tempPdfPaths,
                'pdfs_type' => gettype($this->tempPdfPaths),
                'pdfs_is_empty' => empty($this->tempPdfPaths),
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('[CREATE] Error capturando archivos temporales', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
        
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
     * Buscar el estado de un componente por nombre recursivamente
     */
    protected function findComponentState($container, string $componentName, int $level = 0)
    {
        $indent = str_repeat('  ', $level);
        
        $components = method_exists($container, 'getComponents') 
            ? $container->getComponents() 
            : [];
        
        \Illuminate\Support\Facades\Log::info("{$indent}[LEVEL {$level}] Buscando '{$componentName}'", [
            'container_class' => get_class($container),
            'components_count' => count($components),
        ]);
            
        foreach ($components as $index => $component) {
            $componentClass = get_class($component);
            $componentHasName = method_exists($component, 'getName');
            $currentName = $componentHasName ? $component->getName() : 'NO-NAME';
            
            \Illuminate\Support\Facades\Log::info("{$indent}  [COMPONENT {$index}]", [
                'class' => $componentClass,
                'name' => $currentName,
                'has_state_method' => method_exists($component, 'getState'),
                'has_children' => method_exists($component, 'getChildComponents'),
            ]);
            
            // Si el componente tiene el nombre que buscamos
            if ($componentHasName && $currentName === $componentName) {
                $state = method_exists($component, 'getState') ? $component->getState() : null;
                
                \Illuminate\Support\Facades\Log::info("{$indent}  [FOUND] '{$componentName}'", [
                    'state' => $state,
                    'state_type' => gettype($state),
                    'is_array' => is_array($state),
                    'is_string' => is_string($state),
                ]);
                
                return $state;
            }
            
            // Si el componente tiene hijos, buscar recursivamente
            if (method_exists($component, 'getChildComponents')) {
                \Illuminate\Support\Facades\Log::info("{$indent}  [ENTER] Entrando en hijos de {$currentName}");
                $result = $this->findComponentState($component, $componentName, $level + 1);
                if ($result !== null) {
                    return $result;
                }
            }
        }
        
        \Illuminate\Support\Facades\Log::info("{$indent}[NOT FOUND] Nivel {$level}: '{$componentName}'");
        return null;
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
     * Después de crear, procesar y vincular archivos subidos
     */
    protected function afterCreate(): void
    {
        // Log muy visible en stderr
        \Illuminate\Support\Facades\Log::info('[CREATE] AFTER CREATE LLAMADO', [
            'news_id' => $this->record->id,
            'data_keys' => array_keys($this->data),
        ]);
        
        try {
            $this->processUploadedFiles();
            
            \Illuminate\Support\Facades\Log::info('[CREATE] PROCESS UPLOADED FILES COMPLETADO');
        } catch (\Exception $e) {
            // Loggear error detallado
            \Illuminate\Support\Facades\Log::error('[CREATE] ERROR EN afterCreate', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'news_id' => $this->record->id ?? 'no-id',
            ]);
            
            \App\Helpers\DebugLogger::error('[CREATE] ERROR EN afterCreate', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'news_id' => $this->record->id ?? 'no-id',
            ]);
            
            // Re-lanzar para que Filament lo maneje
            throw $e;
        }
    }

    /**
     * Procesar archivos subidos temporalmente y moverlos a MinIO
     */
    protected function processUploadedFiles(): void
    {
        \Illuminate\Support\Facades\Log::info('[CREATE] PROCESS UPLOADED FILES INICIADO', [
            'news_id' => $this->record->id,
            'temp_image_paths' => $this->tempImagePaths,
            'temp_pdf_paths' => $this->tempPdfPaths,
        ]);
        
        DebugLogger::upload('INICIO processUploadedFiles (CREATE)', [
            'news_id' => $this->record->id,
            'has_temp_images' => !empty($this->tempImagePaths),
            'has_temp_pdfs' => !empty($this->tempPdfPaths),
            'memory_mb' => round(memory_get_usage(true) / 1024 / 1024, 2),
        ]);
        
        try {
            // Procesar imagen principal desde propiedades de clase
            if (!empty($this->tempImagePaths)) {
                // Livewire puede devolver array o string
                $imagePath = $this->tempImagePaths;
                
                // Si es array, tomar el primer elemento
                if (is_array($imagePath)) {
                    $imagePath = $imagePath[0] ?? null;
                }
                
                if (!$imagePath) {
                    DebugLogger::warning('[CREATE] main_image_temp está vacío o es inválido', [
                        'raw_value' => $this->tempImagePaths,
                    ]);
                    return;
                }
                
                DebugLogger::image('Procesando imagen principal', [
                    'temp_path' => $imagePath,
                    'news_id' => $this->record->id,
                    'is_array' => is_array($this->tempImagePaths),
                ]);
                
                // El archivo está en MinIO minio-temp/images/
                // Obtener el contenido del archivo desde MinIO
                $tempDisk = \Illuminate\Support\Facades\Storage::disk('minio-temp');
                
                DebugLogger::debug('Verificando archivo temporal en MinIO', [
                    'temp_path' => $imagePath,
                    'exists' => $tempDisk->exists($imagePath),
                    'size_bytes' => $tempDisk->exists($imagePath) ? $tempDisk->size($imagePath) : 0,
                ]);
                
                if (!$tempDisk->exists($imagePath)) {
                    DebugLogger::error('Archivo temporal NO EXISTE en MinIO', [
                        'expected_path' => $imagePath,
                        'disk' => 'minio-temp',
                    ]);
                    throw new \RuntimeException('Archivo temporal no encontrado en MinIO: ' . $imagePath);
                }
                
                // Descargar archivo temporalmente para procesarlo
                $tempLocalPath = sys_get_temp_dir() . '/' . uniqid() . '_' . basename($imagePath);
                file_put_contents($tempLocalPath, $tempDisk->get($imagePath));
                
                // Crear UploadedFile desde el archivo temporal
                $uploadedFile = new \Illuminate\Http\UploadedFile(
                    $tempLocalPath,
                    basename($imagePath),
                    $tempDisk->mimeType($imagePath),
                    null,
                    true
                );
                
                DebugLogger::success('UploadedFile creado desde MinIO', [
                    'name' => $uploadedFile->getClientOriginalName(),
                    'size_mb' => round($uploadedFile->getSize() / 1024 / 1024, 2),
                    'mime' => $uploadedFile->getMimeType(),
                ]);
                
                // Procesar y almacenar en MinIO (ubicación final)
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
                
                // Eliminar archivo temporal de MinIO y local
                $tempDisk->delete($imagePath);
                @unlink($tempLocalPath);
                DebugLogger::info('Archivos temporales eliminados');
            }
            
            // Procesar PDF si existe
            if (!empty($this->tempPdfPaths)) {
                // Livewire puede devolver array o string
                $pdfPath = $this->tempPdfPaths;
                
                // Si es array, tomar el primer elemento
                if (is_array($pdfPath)) {
                    $pdfPath = $pdfPath[0] ?? null;
                }
                
                if (!$pdfPath) {
                    DebugLogger::warning('[CREATE] pdf_file está vacío o es inválido', [
                        'raw_value' => $this->tempPdfPaths,
                    ]);
                    return;
                }
                
                DebugLogger::pdf('Procesando PDF', [
                    'temp_path' => $pdfPath,
                    'news_id' => $this->record->id,
                    'is_array' => is_array($this->tempPdfPaths),
                ]);
                
                // El archivo está en MinIO minio-temp/pdfs/
                $tempDisk = \Illuminate\Support\Facades\Storage::disk('minio-temp');
                
                if (!$tempDisk->exists($pdfPath)) {
                    DebugLogger::error('PDF temporal NO EXISTE en MinIO', [
                        'expected_path' => $pdfPath,
                    ]);
                    throw new \RuntimeException('Archivo PDF temporal no encontrado en MinIO');
                }
                
                // Descargar archivo temporalmente para procesarlo
                $tempLocalPath = sys_get_temp_dir() . '/' . uniqid() . '_' . basename($pdfPath);
                file_put_contents($tempLocalPath, $tempDisk->get($pdfPath));
                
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
                    $tempDisk->delete($pdfPath);
                    @unlink($tempLocalPath);
                    
                    DebugLogger::success('PDF procesado exitosamente', [
                        'resource_id' => $resource->id,
                    ]);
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
