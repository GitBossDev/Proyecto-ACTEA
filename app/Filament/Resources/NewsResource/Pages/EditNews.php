<?php

declare(strict_types=1);

namespace App\Filament\Resources\NewsResource\Pages;

use App\Filament\Resources\NewsResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

class EditNews extends EditRecord
{
    protected static string $resource = NewsResource::class;

    /**
     * Propiedades de clase para almacenar rutas de archivos temporales
     * porque los campos con dehydrated(false) no están accesibles después de guardar
     */
    protected ?array $tempImagePaths = null;
    protected ?array $tempPdfPaths = null;
    
    // Listeners de Livewire para capturar archivos cuando se suben
    protected $listeners = ['fileUploaded' => 'handleFileUpload'];

    /**
     * Hook de Livewire: se ejecuta cuando cambia cualquier propiedad del componente
     */
    public function updated($name, $value)
    {
        \Illuminate\Support\Facades\Log::info('[LIVEWIRE EDIT] Updated triggered', [
            'property' => $name,
            'value_type' => gettype($value),
            'is_array' => is_array($value),
            'value_sample' => is_string($value) ? substr($value, 0, 100) : $value,
        ]);
        
        // Capturar cuando se actualiza main_image_temp
        if ($name === 'data.main_image_temp' && $value) {
            $this->tempImagePaths = is_array($value) ? $value : [$value];
            \Illuminate\Support\Facades\Log::info('[LIVEWIRE EDIT] Imagen capturada via updated()', [
                'paths' => $this->tempImagePaths,
            ]);
        }
        
        // Capturar cuando se actualiza pdf_file
        if ($name === 'data.pdf_file' && $value) {
            $this->tempPdfPaths = is_array($value) ? $value : [$value];
            \Illuminate\Support\Facades\Log::info('[LIVEWIRE EDIT] PDF capturado via updated()', [
                'paths' => $this->tempPdfPaths,
            ]);
        }
    }

    /**
     * Acciones del header
     */
    protected function getHeaderActions(): array
    {
        $actions = [
            Actions\DeleteAction::make(),
        ];

        // Acciones según el rol del usuario
        $user = Auth::user();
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
        $user = Auth::user();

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
     * Mutar datos antes de guardar para capturar archivos temporales
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        \Illuminate\Support\Facades\Log::info('🔵🔵🔵 MUTATE BEFORE SAVE (EDIT)', [
            'data_keys' => array_keys($data),
            'news_id' => $this->record->id,
        ]);
        
        // IMPORTANTE: Capturar archivos temporales AQUÍ antes de que se pierdan
        try {
            \Illuminate\Support\Facades\Log::info('[EDIT] INICIANDO CAPTURA DE ARCHIVOS', [
                'has_form' => isset($this->form),
                'form_class' => get_class($this->form),
                'news_id' => $this->record->id,
            ]);
            
            // Buscar componentes recursivamente
            $this->tempImagePaths = $this->findComponentState($this->form, 'main_image_temp');
            $this->tempPdfPaths = $this->findComponentState($this->form, 'pdf_file');
            
            \Illuminate\Support\Facades\Log::info('[EDIT] Archivos capturados en mutate', [
                'images' => $this->tempImagePaths,
                'images_type' => gettype($this->tempImagePaths),
                'images_is_empty' => empty($this->tempImagePaths),
                'pdfs' => $this->tempPdfPaths,
                'pdfs_type' => gettype($this->tempPdfPaths),
                'pdfs_is_empty' => empty($this->tempPdfPaths),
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

    /**
     * Después de guardar, procesar archivos nuevos si existen
     */
    protected function afterSave(): void
    {
        \Illuminate\Support\Facades\Log::info('[EDIT] ════════════════════════════════════════');
        \Illuminate\Support\Facades\Log::info('[EDIT] ▶▶▶ BUSCANDO ARCHIVOS EN MINIO-TEMP ◀◀◀');
        \Illuminate\Support\Facades\Log::info('[EDIT] ════════════════════════════════════════');
        
        try {
            // Buscar archivos más recientes en minio-temp
            $tempDisk = \Illuminate\Support\Facades\Storage::disk('minio-temp');
            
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
            
            \Illuminate\Support\Facades\Log::info('[EDIT] Archivos en minio-temp', [
                'images_count' => $allImages->count(),
                'pdfs_count' => $allPdfs->count(),
            ]);
            
            // Buscar imagen reciente (últimos 30 minutos)
            $recentImage = $allImages->first(function ($file) {
                return $file['age_seconds'] < 1800;
            });
            
            if ($recentImage) {
                \Illuminate\Support\Facades\Log::info('[EDIT] ✓ Imagen reciente encontrada', $recentImage);
                $this->tempImagePaths = [$recentImage['path']];
            }
            
            // Buscar PDF reciente (últimos 30 minutos)
            $recentPdf = $allPdfs->first(function ($file) {
                return $file['age_seconds'] < 1800;
            });
            
            if ($recentPdf) {
                \Illuminate\Support\Facades\Log::info('[EDIT] ✓ PDF reciente encontrado', $recentPdf);
                $this->tempPdfPaths = [$recentPdf['path']];
            }
            
            $this->processUploadedFiles();
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('[EDIT] ERROR en afterSave', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    /**
     * Procesar archivos subidos temporalmente y moverlos a MinIO
     */
    protected function processUploadedFiles(): void
    {
        \Illuminate\Support\Facades\Log::channel('uploads')->info('[EDIT] INICIO processUploadedFiles', [
            'news_id' => $this->record->id,
            'has_temp_images' => !empty($this->tempImagePaths),
            'has_temp_pdfs' => !empty($this->tempPdfPaths),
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
                    'news_id' => $this->record->id,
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
                    $resource = $imageService->processAndStore($uploadedFile, 'news/images', $this->record->user_id);
                    
                    $this->record->resources()->attach($resource->id, ['type' => 'main']);
                    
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
                    'news_id' => $this->record->id,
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
                    $pdfData = $pdfService->store($uploadedFile, 'news/pdfs');
                    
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
}
