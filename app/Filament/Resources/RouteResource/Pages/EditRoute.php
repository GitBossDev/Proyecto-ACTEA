<?php

declare(strict_types=1);

namespace App\Filament\Resources\RouteResource\Pages;

use App\Filament\Resources\RouteResource;
use App\Models\Resource as ResourceModel;
use App\Services\ImageService;
use App\Services\PdfService;
use App\Services\MinioService;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class EditRoute extends EditRecord
{
    protected static string $resource = RouteResource::class;
    
    // Propiedades para almacenar archivos temporales
    protected ?array $tempImagePaths = null;
    protected ?array $tempPdfPaths = null;
    protected ?array $tempGpxPaths = null;
    
    // Listeners de Livewire para capturar archivos cuando se suben
    protected $listeners = ['fileUploaded' => 'handleFileUpload'];

    /**
     * Hook de Livewire: se ejecuta cuando cambia cualquier propiedad del componente
     */
    public function updated($name, $value)
    {
        Log::info('[ROUTE EDIT LIVEWIRE] Updated triggered', [
            'property' => $name,
            'value_type' => gettype($value),
            'is_array' => is_array($value),
            'value_sample' => is_string($value) ? substr($value, 0, 100) : $value,
        ]);
        
        // Capturar cuando se actualiza main_image_temp
        if ($name === 'data.main_image_temp' && $value) {
            $this->tempImagePaths = is_array($value) ? $value : [$value];
            Log::info('[ROUTE EDIT LIVEWIRE] Imagen capturada via updated()', [
                'paths' => $this->tempImagePaths,
            ]);
        }
        
        // Capturar cuando se actualiza pdf_file
        if ($name === 'data.pdf_file' && $value) {
            $this->tempPdfPaths = is_array($value) ? $value : [$value];
            Log::info('[ROUTE EDIT LIVEWIRE] PDF capturado via updated()', [
                'paths' => $this->tempPdfPaths,
            ]);
        }
        
        // Capturar cuando se actualiza gpx_file
        if ($name === 'data.gpx_file' && $value) {
            $this->tempGpxPaths = is_array($value) ? $value : [$value];
            Log::info('[ROUTE EDIT LIVEWIRE] GPX capturado via updated()', [
                'paths' => $this->tempGpxPaths,
            ]);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            // Botón: Guardar como Borrador
            Actions\Action::make('save_draft')
                ->label('Guardar como Borrador')
                ->icon('heroicon-o-document-text')
                ->color('secondary')
                ->action(function () {
                    $this->data['status'] = 'borrador';
                    $this->save();
                    
                    Notification::make()
                        ->success()
                        ->title('Borrador guardado')
                        ->body('La ruta se guardó como borrador')
                        ->send();
                })
                ->visible(fn () => $this->record->status !== 'publicado'),

            // Botón: Proponer para Aprobación
            Actions\Action::make('propose')
                ->label('Proponer para Aprobación')
                ->icon('heroicon-o-paper-airplane')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Proponer ruta para aprobación')
                ->modalDescription('Esta ruta será enviada para que un administrador la revise y publique.')
                ->modalSubmitActionLabel('Sí, proponer')
                ->action(function () {
                    $this->data['status'] = 'pendiente';
                    $this->save();
                    
                    Notification::make()
                        ->success()
                        ->title('Ruta propuesta')
                        ->body('La ruta fue enviada para aprobación del administrador')
                        ->send();
                })
                ->visible(fn () => $this->record->status !== 'publicado'),

            // Botón: Publicar (solo para administradores)
            Actions\Action::make('publish')
                ->label('Publicar')
                ->icon('heroicon-o-globe-alt')
                ->color('success')
                ->visible(fn () => Auth::user()?->role === 'admin' && $this->record->status !== 'publicado')
                ->requiresConfirmation()
                ->modalHeading('Publicar ruta')
                ->modalDescription('La ruta será publicada inmediatamente y visible para todos los usuarios.')
                ->modalSubmitActionLabel('Sí, publicar')
                ->action(function () {
                    $this->data['status'] = 'publicado';
                    $this->save();
                    
                    Notification::make()
                        ->success()
                        ->title('Ruta publicada')
                        ->body('La ruta ha sido publicada exitosamente')
                        ->send();
                }),

            // Botón: Despublicar (solo para administradores)
            Actions\Action::make('unpublish')
                ->label('Despublicar')
                ->icon('heroicon-o-eye-slash')
                ->color('warning')
                ->visible(fn () => Auth::user()?->role === 'admin' && $this->record->status === 'publicado')
                ->requiresConfirmation()
                ->modalHeading('Despublicar ruta')
                ->modalDescription('La ruta dejará de ser visible para los usuarios.')
                ->modalSubmitActionLabel('Sí, despublicar')
                ->action(function () {
                    $this->data['status'] = 'borrador';
                    $this->save();
                    
                    Notification::make()
                        ->success()
                        ->title('Ruta despublicada')
                        ->body('La ruta ha sido despublicada')
                        ->send();
                }),

            Actions\DeleteAction::make(),
        ];
    }

    /**
     * Después de guardar, procesar archivos nuevos si los hay
     */
    protected function afterSave(): void
    {
        Log::info('[ROUTE EDIT] AFTER SAVE LLAMADO', [
            'route_id' => $this->record->id,
        ]);
        
        try {
            // Buscar archivos temporales recientes en MinIO
            $tempDisk = Storage::disk('minio-temp');
            
            $allImages = collect($tempDisk->allFiles('images'))
                ->map(function ($path) use ($tempDisk) {
                    return [
                        'path' => $path,
                        'timestamp' => $tempDisk->lastModified($path),
                        'age_seconds' => time() - $tempDisk->lastModified($path),
                    ];
                })
                ->sortByDesc('timestamp');
            
            $allPdfs = collect($tempDisk->allFiles('pdfs'))
                ->map(function ($path) use ($tempDisk) {
                    return [
                        'path' => $path,
                        'timestamp' => $tempDisk->lastModified($path),
                        'age_seconds' => time() - $tempDisk->lastModified($path),
                    ];
                })
                ->sortByDesc('timestamp');

            $allGpxs = collect($tempDisk->allFiles('gpxs'))
                ->map(function ($path) use ($tempDisk) {
                    return [
                        'path' => $path,
                        'timestamp' => $tempDisk->lastModified($path),
                        'age_seconds' => time() - $tempDisk->lastModified($path),
                    ];
                })
                ->sortByDesc('timestamp');
            
            // Buscar imagen más reciente
            $recentImage = $allImages->first(function ($file) {
                return $file['age_seconds'] < 1800; // 30 minutos
            });
            
            if ($recentImage) {
                \Illuminate\Support\Facades\Log::info('[EDIT] ✓ Imagen reciente encontrada', $recentImage);
                $this->tempImagePaths = [$recentImage['path']];
            }
            
            // Buscar PDF más reciente
            $recentPdf = $allPdfs->first(function ($file) {
                return $file['age_seconds'] < 1800;
            });
            
            if ($recentPdf) {
                \Illuminate\Support\Facades\Log::info('[EDIT] ✓ PDF reciente encontrado', $recentPdf);
                $this->tempPdfPaths = [$recentPdf['path']];
            }

            // Buscar GPX más reciente
            $recentGpx = $allGpxs->first(function ($file) {
                return $file['age_seconds'] < 1800;
            });
            
            if ($recentGpx) {
                \Illuminate\Support\Facades\Log::info('[EDIT] ✓ GPX reciente encontrado', $recentGpx);
                $this->tempGpxPaths = [$recentGpx['path']];
            }

            $this->processUploadedFiles();

        } catch (\Exception $e) {
            Log::error('[ROUTE EDIT] ERROR', [
                'message' => $e->getMessage(),
                'route_id' => $this->record->id,
            ]);
        }
    }

    /**
     * Procesar archivos subidos temporalmente y moverlos a MinIO
     */
    protected function processUploadedFiles(): void
    {
        \Illuminate\Support\Facades\Log::channel('uploads')->info('[EDIT] INICIO processUploadedFiles', [
            'route_id' => $this->record->id,
            'has_temp_images' => !empty($this->tempImagePaths),
            'has_temp_pdfs' => !empty($this->tempPdfPaths),
            'has_temp_gpxs' => !empty($this->tempGpxPaths),
            'memory' => memory_get_usage(true) / 1024 / 1024 . ' MB',
        ]);
        
        try {
            // Procesar imagen principal si se subió una nueva
            if (!empty($this->tempImagePaths)) {
                // Livewire puede devolver array o string
                $imagePath = $this->tempImagePaths;
                
                // Si es array, tomar el primer elemento
                if (is_array($imagePath)) {
                    $imagePath = $imagePath[0] ?? null;
                }
                
                if (!$imagePath) {
                    \Illuminate\Support\Facades\Log::channel('uploads')->warning('[EDIT] main_image_temp está vacío o es inválido', [
                        'raw_value' => $this->tempImagePaths,
                    ]);
                    return;
                }
                
                \Illuminate\Support\Facades\Log::channel('uploads')->info('[EDIT] Procesando nueva imagen principal', [
                    'temp_path' => $imagePath,
                    'route_id' => $this->record->id,
                    'is_array' => is_array($this->tempImagePaths),
                ]);
                
                // Eliminar imagen anterior
                $oldMainImage = $this->record->mainImage();
                if ($oldMainImage) {
                    \Illuminate\Support\Facades\Log::channel('uploads')->info('[EDIT] Eliminando imagen anterior', [
                        'old_resource_id' => $oldMainImage->id,
                        'old_path' => $oldMainImage->path,
                    ]);
                    
                    $imageService = app(\App\Services\ImageService::class);
                    $imageService->delete($oldMainImage->path, $oldMainImage);
                    $this->record->resources()->detach($oldMainImage->id);
                }
                
                // Procesar nueva imagen desde MinIO minio-temp
                $tempDisk = \Illuminate\Support\Facades\Storage::disk('minio-temp');
                
                \Illuminate\Support\Facades\Log::channel('uploads')->debug('[EDIT] Verificando archivo temporal en MinIO', [
                    'temp_path' => $imagePath,
                    'exists' => $tempDisk->exists($imagePath),
                    'size' => $tempDisk->exists($imagePath) ? $tempDisk->size($imagePath) : 0,
                ]);
                
                if ($tempDisk->exists($imagePath)) {
                    // Descargar archivo temporalmente para procesarlo
                    $tempLocalPath = sys_get_temp_dir() . '/' . uniqid() . '_' . basename($imagePath);
                    file_put_contents($tempLocalPath, $tempDisk->get($imagePath));
                    
                    $uploadedFile = new \Illuminate\Http\UploadedFile(
                        $tempLocalPath,
                        basename($imagePath),
                        $tempDisk->mimeType($imagePath),
                        null,
                        true
                    );
                    
                    \Illuminate\Support\Facades\Log::channel('uploads')->info('[EDIT] UploadedFile creado desde MinIO', [
                        'name' => $uploadedFile->getClientOriginalName(),
                        'size' => $uploadedFile->getSize(),
                        'mime' => $uploadedFile->getMimeType(),
                    ]);
                    
                    \Illuminate\Support\Facades\Log::channel('uploads')->info('[EDIT] Llamando a ImageService');
                    $imageService = app(\App\Services\ImageService::class);
                    $resource = $imageService->processAndStore($uploadedFile, 'routes/images', $this->record->user_id);
                    
                    $this->record->resources()->attach($resource->id, ['type' => 'hero']);
                    
                    // Eliminar archivos temporales
                    $tempDisk->delete($imagePath);
                    @unlink($tempLocalPath);
                    
                    \Illuminate\Support\Facades\Log::channel('uploads')->info('[EDIT] Imagen actualizada exitosamente', [
                        'resource_id' => $resource->id,
                        'path' => $resource->path,
                    ]);
                } else {
                    \Illuminate\Support\Facades\Log::channel('uploads')->error('[EDIT] Archivo temporal NO EXISTE en MinIO', [
                        'expected_path' => $imagePath,
                    ]);
                }
            }
            
            // Procesar PDF si se subió uno nuevo
            if (!empty($this->tempPdfPaths)) {
                // Livewire puede devolver array o string
                $pdfPath = $this->tempPdfPaths;
                
                // Si es array, tomar el primer elemento
                if (is_array($pdfPath)) {
                    $pdfPath = $pdfPath[0] ?? null;
                }
                
                if (!$pdfPath) {
                    \Illuminate\Support\Facades\Log::channel('uploads')->warning('[EDIT] pdf_file está vacío o es inválido', [
                        'raw_value' => $this->tempPdfPaths,
                    ]);
                    return;
                }
                
                \Illuminate\Support\Facades\Log::channel('uploads')->info('[EDIT] Procesando nuevo PDF', [
                    'temp_path' => $pdfPath,
                    'route_id' => $this->record->id,
                    'is_array' => is_array($this->tempPdfPaths),
                ]);
                
                // Eliminar PDF anterior
                $oldPdf = $this->record->pdfs()->first();
                if ($oldPdf) {
                    \Illuminate\Support\Facades\Log::channel('uploads')->info('[EDIT] Eliminando PDF anterior', [
                        'old_resource_id' => $oldPdf->id,
                    ]);
                    
                    $pdfService = app(\App\Services\PdfService::class);
                    $pdfService->delete($oldPdf->path);
                    $this->record->resources()->detach($oldPdf->id);
                    $oldPdf->delete();
                }
                
                // Procesar nuevo PDF desde MinIO minio-temp
                $tempDisk = \Illuminate\Support\Facades\Storage::disk('minio-temp');
                
                if ($tempDisk->exists($pdfPath)) {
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
                    $pdfData = $pdfService->store($uploadedFile, 'routes/pdfs');
                    
                    $resource = \App\Models\Resource::create([
                        'type' => 'document',
                        'path' => $pdfData['path'],
                        'filename' => $this->data['pdf_filename'] ?? $pdfData['original_name'],
                        'mime_type' => 'application/pdf',
                        'size' => $uploadedFile->getSize(),
                        'user_id' => $this->record->user_id,
                    ]);
                    
                    $this->record->resources()->attach($resource->id, ['type' => 'pdf']);
                    
                    // Eliminar archivos temporales
                    $tempDisk->delete($pdfPath);
                    @unlink($tempLocalPath);
                    
                    \Illuminate\Support\Facades\Log::channel('uploads')->info('[EDIT] PDF actualizado exitosamente', [
                        'resource_id' => $resource->id,
                    ]);
                }
            }

            // Procesar GPX si se subió uno nuevo
            if (!empty($this->tempGpxPaths)) {
                // Livewire puede devolver array o string
                $gpxPath = $this->tempGpxPaths;
                
                // Si es array, tomar el primer elemento
                if (is_array($gpxPath)) {
                    $gpxPath = $gpxPath[0] ?? null;
                }
                
                if (!$gpxPath) {
                    \Illuminate\Support\Facades\Log::channel('uploads')->warning('[EDIT] gpx_file está vacío o es inválido', [
                        'raw_value' => $this->tempGpxPaths,
                    ]);
                    return;
                }
                
                \Illuminate\Support\Facades\Log::channel('uploads')->info('[EDIT] Procesando nuevo GPX', [
                    'temp_path' => $gpxPath,
                    'route_id' => $this->record->id,
                    'is_array' => is_array($this->tempGpxPaths),
                ]);
                
                // Eliminar GPX anterior
                $oldGpx = $this->record->gpxs()->first();
                if ($oldGpx) {
                    \Illuminate\Support\Facades\Log::channel('uploads')->info('[EDIT] Eliminando GPX anterior', [
                        'old_resource_id' => $oldGpx->id,
                    ]);
                    
                    $gpxService = app(\App\Services\GpxService::class);
                    $gpxService->delete($oldGpx->path);
                    $this->record->resources()->detach($oldGpx->id);
                    $oldGpx->delete();
                }
                
                // Procesar nuevo GPX desde MinIO minio-temp
                $tempDisk = \Illuminate\Support\Facades\Storage::disk('minio-temp');
                
                if ($tempDisk->exists($gpxPath)) {
                    // Descargar archivo temporalmente para procesarlo
                    $tempLocalPath = sys_get_temp_dir() . '/' . uniqid() . '_' . basename($gpxPath);
                    file_put_contents($tempLocalPath, $tempDisk->get($gpxPath));
                    
                    $uploadedFile = new \Illuminate\Http\UploadedFile(
                        $tempLocalPath,
                        basename($gpxPath),
                        'application/gpx+xml',
                        null,
                        true
                    );
                    
                    $gpxService = app(\App\Services\GpxService::class);
                    $gpxData = $gpxService->store($uploadedFile, 'routes/gpxs');
                    
                    $resource = \App\Models\Resource::create([
                        'type' => 'document',
                        'path' => $gpxData['path'],
                        'filename' => $this->data['gpx_filename'] ?? $gpxData['original_name'],
                        'mime_type' => 'application/gpx+xml',
                        'size' => $uploadedFile->getSize(),
                        'user_id' => $this->record->user_id,
                    ]);
                    
                    $this->record->resources()->attach($resource->id, ['type' => 'gpx']);
                    
                    // Eliminar archivos temporales
                    $tempDisk->delete($gpxPath);
                    @unlink($tempLocalPath);
                    
                    \Illuminate\Support\Facades\Log::channel('uploads')->info('[EDIT] GPX actualizado exitosamente', [
                        'resource_id' => $resource->id,
                    ]);
                }
            }
            
            \Illuminate\Support\Facades\Log::channel('uploads')->info('[EDIT] FIN processUploadedFiles - EXITO');
            
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::channel('uploads')->error('[EDIT] ERROR EN processUploadedFiles', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            Notification::make()
                ->danger()
                ->title('Error al procesar archivos')
                ->body('Los cambios se guardaron pero hubo un error al procesar los archivos: ' . $e->getMessage())
                ->send();
        }
    }

    /**
     * Mutar datos antes de guardar para capturar archivos temporales
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        \Illuminate\Support\Facades\Log::info('🔵🔵🔵 MUTATE BEFORE SAVE (EDIT)', [
            'data_keys' => array_keys($data),
            'route_id' => $this->record->id,
        ]);
        
        // IMPORTANTE: Capturar archivos temporales AQUÍ antes de que se pierdan
        try {
            \Illuminate\Support\Facades\Log::info('[EDIT] INICIANDO CAPTURA DE ARCHIVOS', [
                'has_form' => isset($this->form),
                'form_class' => get_class($this->form),
                'route_id' => $this->record->id,
            ]);
            
            // Buscar componentes recursivamente
            $this->tempImagePaths = $this->findComponentState($this->form, 'main_image_temp');
            $this->tempPdfPaths = $this->findComponentState($this->form, 'pdf_file');
            $this->tempGpxPaths = $this->findComponentState($this->form, 'gpx_file');
            
            \Illuminate\Support\Facades\Log::info('[EDIT] Archivos capturados en mutate', [
                'images' => $this->tempImagePaths,
                'images_type' => gettype($this->tempImagePaths),
                'images_is_empty' => empty($this->tempImagePaths),
                'pdfs' => $this->tempPdfPaths,
                'pdfs_type' => gettype($this->tempPdfPaths),
                'pdfs_is_empty' => empty($this->tempPdfPaths),
                'gpxs' => $this->tempGpxPaths,
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('[EDIT] Error capturando archivos temporales', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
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
     * Redireccionar después de guardar
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

}
