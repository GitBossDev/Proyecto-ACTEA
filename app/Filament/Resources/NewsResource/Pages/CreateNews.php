<?php

declare(strict_types=1);

namespace App\Filament\Resources\NewsResource\Pages;

use App\Filament\Resources\NewsResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;
use App\Helpers\DebugLogger;
use Illuminate\Support\Facades\Auth;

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
        
        // Gestión de fecha de publicación según el estado
        if ($data['status'] === 'borrador') {
            // Borrador: sin fecha de publicación
            $data['published_at'] = null;
        } elseif ($data['status'] === 'pendiente') {
            // Pendiente: sin fecha (se asigna cuando el admin aprueba)
            $data['published_at'] = null;
        } elseif ($data['status'] === 'publicado') {
            // Publicado: asegurar que tenga fecha de publicación
            if (empty($data['published_at'])) {
                $data['published_at'] = now();
            }
            
            DebugLogger::info('Noticia publicada directamente', [
                'title' => $data['title'],
                'published_at' => $data['published_at'],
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

            // Botón: Publicar Ahora
            Actions\Action::make('publish')
                ->label('Publicar Ahora')
                ->icon('heroicon-o-globe-alt')
                ->color('success')
                ->visible(fn () => Auth::user()?->role === 'admin')
                ->requiresConfirmation()
                ->modalHeading('Publicar noticia ahora')
                ->modalDescription('Esta noticia será publicada inmediatamente y visible para todos los usuarios.')
                ->modalSubmitActionLabel('Sí, publicar')
                ->action(function () {
                    $this->data['status'] = 'publicado';
                    $this->data['published_at'] = now();
                    $this->create();
                    
                    Notification::make()
                        ->success()
                        ->title('Noticia publicada')
                        ->body('La noticia fue publicada exitosamente')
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
        
        \Illuminate\Support\Facades\Log::info('[CREATE] ════════════════════════════════════════');
        \Illuminate\Support\Facades\Log::info('[CREATE] ▶▶▶ BUSCANDO ARCHIVOS EN MINIO-TEMP ◀◀◀');
        \Illuminate\Support\Facades\Log::info('[CREATE] ════════════════════════════════════════');
        
        try {
            // NUEVA ESTRATEGIA: Buscar archivos más recientes en minio-temp
            // ya que los hooks de Livewire no están capturando los paths
            
            $tempDisk = \Illuminate\Support\Facades\Storage::disk('minio-temp');
            
            // Listar archivos en images y pdfs ordenados por fecha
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
            
            \Illuminate\Support\Facades\Log::info('[CREATE] Archivos encontrados en minio-temp', [
                'images_count' => $allImages->count(),
                'pdfs_count' => $allPdfs->count(),
                'images' => $allImages->take(3)->toArray(),
                'pdfs' => $allPdfs->take(3)->toArray(),
            ]);
            
            // Buscar imagen más reciente 
            $recentImage = $allImages->first(function ($file) {
                return $file['age_seconds'] < 1800; // 30 minutos
            });
            
            if ($recentImage) {
                \Illuminate\Support\Facades\Log::info('[CREATE] ✓ Imagen reciente encontrada', [
                    'path' => $recentImage['path'],
                    'age_seconds' => $recentImage['age_seconds'],
                ]);
                $this->tempImagePaths = [$recentImage['path']];
            } else {
                \Illuminate\Support\Facades\Log::warning('[CREATE] ⚠ No se encontró imagen reciente');
            }
            
            // Buscar PDF más reciente (subido en los últimos 30 minutos)
            $recentPdf = $allPdfs->first(function ($file) {
                return $file['age_seconds'] < 1800; // 30 minutos
            });
            
            if ($recentPdf) {
                \Illuminate\Support\Facades\Log::info('[CREATE] ✓ PDF reciente encontrado', [
                    'path' => $recentPdf['path'],
                    'age_seconds' => $recentPdf['age_seconds'],
                ]);
                $this->tempPdfPaths = [$recentPdf['path']];
            } else {
                \Illuminate\Support\Facades\Log::info('[CREATE] ℹ No se encontró PDF reciente (puede ser opcional)');
            }
            
            // Ahora procesar los archivos encontrados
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
        $logId = uniqid('UPLOAD_');
        
        \Illuminate\Support\Facades\Log::info("════════════════════════════════════════════════════════");
        \Illuminate\Support\Facades\Log::info("[{$logId}] ▶▶▶ INICIO PROCESS UPLOADED FILES ◀◀◀", [
            'news_id' => $this->record->id,
            'temp_image_paths' => $this->tempImagePaths,
            'temp_pdf_paths' => $this->tempPdfPaths,
            'timestamp' => now()->toDateTimeString(),
        ]);
        \Illuminate\Support\Facades\Log::info("════════════════════════════════════════════════════════");
        
        DebugLogger::upload('INICIO processUploadedFiles (CREATE)', [
            'log_id' => $logId,
            'news_id' => $this->record->id,
            'has_temp_images' => !empty($this->tempImagePaths),
            'has_temp_pdfs' => !empty($this->tempPdfPaths),
            'memory_mb' => round(memory_get_usage(true) / 1024 / 1024, 2),
        ]);
        
        try {
            // PASO 1: Procesar imagen principal
            \Illuminate\Support\Facades\Log::info("[{$logId}] ─── PASO 1: VERIFICAR IMAGEN ───");
            
            if (!empty($this->tempImagePaths)) {
                // Livewire puede devolver array o string
                $imagePath = $this->tempImagePaths;
                
                // Si es array, tomar el primer elemento
                if (is_array($imagePath)) {
                    \Illuminate\Support\Facades\Log::info("[{$logId}] ✓ Imagen es array, tomando primer elemento", [
                        'array_count' => count($imagePath),
                    ]);
                    $imagePath = $imagePath[0] ?? null;
                }
                
                if (!$imagePath) {
                    \Illuminate\Support\Facades\Log::warning("[{$logId}] ✗ main_image_temp está vacío", [
                        'raw_value' => $this->tempImagePaths,
                    ]);
                    DebugLogger::warning('[CREATE] main_image_temp está vacío o es inválido', [
                        'raw_value' => $this->tempImagePaths,
                    ]);
                    return;
                }
                
                \Illuminate\Support\Facades\Log::info("[{$logId}] ✓ Path de imagen identificado: {$imagePath}");
                
                // PASO 2: Verificar en MinIO temporal
                \Illuminate\Support\Facades\Log::info("[{$logId}] ─── PASO 2: VERIFICAR EN MINIO-TEMP ───");
                
                $tempDisk = \Illuminate\Support\Facades\Storage::disk('minio-temp');
                $exists = $tempDisk->exists($imagePath);
                
                \Illuminate\Support\Facades\Log::info("[{$logId}] " . ($exists ? '✓' : '✗') . " Archivo en minio-temp", [
                    'path' => $imagePath,
                    'exists' => $exists,
                    'size_bytes' => $exists ? $tempDisk->size($imagePath) : 0,
                    'mime_type' => $exists ? $tempDisk->mimeType($imagePath) : 'N/A',
                ]);
                
                DebugLogger::debug('Verificando archivo temporal en MinIO', [
                    'log_id' => $logId,
                    'temp_path' => $imagePath,
                    'exists' => $exists,
                    'size_bytes' => $exists ? $tempDisk->size($imagePath) : 0,
                ]);
                
                if (!$exists) {
                    \Illuminate\Support\Facades\Log::error("[{$logId}] ✗✗✗ ARCHIVO NO EXISTE EN MINIO-TEMP ✗✗✗", [
                        'expected_path' => $imagePath,
                        'disk' => 'minio-temp',
                        'disk_config' => config('filesystems.disks.minio-temp'),
                    ]);
                    
                    // Listar contenido de minio-temp para debug
                    try {
                        $allFiles = $tempDisk->allFiles('images');
                        \Illuminate\Support\Facades\Log::info("[{$logId}] Archivos en minio-temp/images:", [
                            'count' => count($allFiles),
                            'files' => $allFiles,
                        ]);
                    } catch (\Exception $listError) {
                        \Illuminate\Support\Facades\Log::error("[{$logId}] Error listando archivos: " . $listError->getMessage());
                    }
                    
                    DebugLogger::error('Archivo temporal NO EXISTE en MinIO', [
                        'log_id' => $logId,
                        'expected_path' => $imagePath,
                        'disk' => 'minio-temp',
                    ]);
                    throw new \RuntimeException('Archivo temporal no encontrado en MinIO: ' . $imagePath);
                }
                
                // PASO 3: Descargar a temporal local
                \Illuminate\Support\Facades\Log::info("[{$logId}] ─── PASO 3: DESCARGAR A LOCAL TEMPORAL ───");
                
                $tempLocalPath = sys_get_temp_dir() . '/' . uniqid() . '_' . basename($imagePath);
                file_put_contents($tempLocalPath, $tempDisk->get($imagePath));
                
                \Illuminate\Support\Facades\Log::info("[{$logId}] ✓ Descargado a local", [
                    'local_path' => $tempLocalPath,
                    'size_bytes' => filesize($tempLocalPath),
                    'readable' => is_readable($tempLocalPath),
                ]);
                
                // PASO 4: Crear UploadedFile
                \Illuminate\Support\Facades\Log::info("[{$logId}] ─── PASO 4: CREAR UPLOADED FILE ───");
                
                // Crear UploadedFile desde el archivo temporal
                $uploadedFile = new \Illuminate\Http\UploadedFile(
                    $tempLocalPath,
                    basename($imagePath),
                    $tempDisk->mimeType($imagePath),
                    null,
                    true
                );
                
                \Illuminate\Support\Facades\Log::info("[{$logId}] ✓ UploadedFile creado", [
                    'name' => $uploadedFile->getClientOriginalName(),
                    'size_mb' => round($uploadedFile->getSize() / 1024 / 1024, 2),
                    'mime' => $uploadedFile->getMimeType(),
                ]);
                
                DebugLogger::success('UploadedFile creado desde MinIO', [
                    'log_id' => $logId,
                    'name' => $uploadedFile->getClientOriginalName(),
                    'size_mb' => round($uploadedFile->getSize() / 1024 / 1024, 2),
                    'mime' => $uploadedFile->getMimeType(),
                ]);
                
                // PASO 5: Procesar con ImageService
                \Illuminate\Support\Facades\Log::info("[{$logId}] ─── PASO 5: PROCESAR CON IMAGE SERVICE ───");
                \Illuminate\Support\Facades\Log::info("[{$logId}] Llamando a ImageService->processAndStore()");
                
                DebugLogger::upload('Llamando a ImageService');
                $imageService = app(\App\Services\ImageService::class);
                $resource = $imageService->processAndStore($uploadedFile, 'news/images', $this->record->user_id);
                
                \Illuminate\Support\Facades\Log::info("[{$logId}] ✓✓✓ ImageService completado exitosamente", [
                    'resource_id' => $resource->id,
                    'path' => $resource->path,
                    'preview_path' => $resource->preview_path ?? 'N/A',
                ]);
                
                DebugLogger::success('Imagen procesada por ImageService', [
                    'log_id' => $logId,
                    'resource_id' => $resource->id,
                    'path' => $resource->path,
                ]);
                
                // PASO 6: Vincular con noticia
                \Illuminate\Support\Facades\Log::info("[{$logId}] ─── PASO 6: VINCULAR RECURSO CON NOTICIA ───");
                
                $this->record->resources()->attach($resource->id, ['type' => 'main']);
                
                \Illuminate\Support\Facades\Log::info("[{$logId}] ✓ Recurso vinculado", [
                    'news_id' => $this->record->id,
                    'resource_id' => $resource->id,
                    'type' => 'main',
                ]);
                
                DebugLogger::success('Recurso vinculado a noticia');
                
                // PASO 7: Limpiar temporales
                \Illuminate\Support\Facades\Log::info("[{$logId}] ─── PASO 7: LIMPIEZA DE TEMPORALES ───");
                
                $tempDisk->delete($imagePath);
                @unlink($tempLocalPath);
                
                \Illuminate\Support\Facades\Log::info("[{$logId}] ✓ Archivos temporales eliminados", [
                    'minio_temp' => $imagePath,
                    'local_temp' => $tempLocalPath,
                ]);
                
                DebugLogger::info('Archivo temporal eliminado');
            } else {
                \Illuminate\Support\Facades\Log::info("[{$logId}] ⊘ No hay imagen para procesar");
            }
            
            // PROCESAR PDF SI EXISTE
            \Illuminate\Support\Facades\Log::info("[{$logId}] ═══ PROCESANDO PDF ═══");
            
            if (!empty($this->tempPdfPaths)) {
                $pdfPath = $this->tempPdfPaths;
                
                if (is_array($pdfPath)) {
                    \Illuminate\Support\Facades\Log::info("[{$logId}] PDF es array, tomando primer elemento");
                    $pdfPath = $pdfPath[0] ?? null;
                }
                
                if (!$pdfPath) {
                    \Illuminate\Support\Facades\Log::warning("[{$logId}] ✗ pdf_file está vacío", [
                        'raw_value' => $this->tempPdfPaths,
                    ]);
                    DebugLogger::warning('[CREATE] pdf_file está vacío o es inválido', [
                        'raw_value' => $this->tempPdfPaths,
                    ]);
                } else {
                    \Illuminate\Support\Facades\Log::info("[{$logId}] ✓ Path de PDF identificado: {$pdfPath}");
                    
                    DebugLogger::pdf('Procesando PDF', [
                        'temp_path' => $pdfPath,
                        'news_id' => $this->record->id,
                        'is_array' => is_array($this->tempPdfPaths),
                    ]);
                    
                    $tempDisk = \Illuminate\Support\Facades\Storage::disk('minio-temp');
                    
                    if (!$tempDisk->exists($pdfPath)) {
                        \Illuminate\Support\Facades\Log::error("[{$logId}] ✗✗✗ PDF NO EXISTE EN MINIO-TEMP ✗✗✗", [
                            'expected_path' => $pdfPath,
                        ]);
                        DebugLogger::error('PDF temporal NO EXISTE en MinIO', [
                            'expected_path' => $pdfPath,
                        ]);
                        throw new \RuntimeException('Archivo PDF temporal no encontrado en MinIO');
                    }
                    
                    \Illuminate\Support\Facades\Log::info("[{$logId}] ✓ PDF encontrado en minio-temp", [
                        'path' => $pdfPath,
                        'size' => $tempDisk->size($pdfPath),
                    ]);
                    
                    // Descargar archivo temporalmente para procesarlo
                    $tempLocalPath = sys_get_temp_dir() . '/' . uniqid() . '_' . basename($pdfPath);
                    file_put_contents($tempLocalPath, $tempDisk->get($pdfPath));
                    
                    \Illuminate\Support\Facades\Log::info("[{$logId}] ✓ PDF descargado a local: {$tempLocalPath}");
                    
                    $uploadedFile = new \Illuminate\Http\UploadedFile(
                        $tempLocalPath,
                        basename($pdfPath),
                        'application/pdf',
                        null,
                        true
                    );
                    
                    $pdfService = app(\App\Services\PdfService::class);
                    $pdfData = $pdfService->store($uploadedFile, 'news/pdfs');
                    
                    \Illuminate\Support\Facades\Log::info("[{$logId}] ✓ PDF almacenado en MinIO final", [
                        'path' => $pdfData['path'],
                    ]);
                        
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
                    
                    \Illuminate\Support\Facades\Log::info("[{$logId}] ✓ PDF vinculado a noticia", [
                        'resource_id' => $resource->id,
                    ]);
                    
                    // Eliminar archivos temporales
                    $tempDisk->delete($pdfPath);
                    @unlink($tempLocalPath);
                    
                    \Illuminate\Support\Facades\Log::info("[{$logId}] ✓ PDF temporales eliminados");
                    
                    DebugLogger::success('PDF procesado exitosamente', [
                        'resource_id' => $resource->id,
                    ]);
                }
            } else {
                \Illuminate\Support\Facades\Log::info("[{$logId}] ⊘ No hay PDF para procesar");
            }
            
            \Illuminate\Support\Facades\Log::info("════════════════════════════════════════════════════════");
            \Illuminate\Support\Facades\Log::info("[{$logId}] ✓✓✓ FIN PROCESS UPLOADED FILES - ÉXITO ✓✓✓");
            \Illuminate\Support\Facades\Log::info("════════════════════════════════════════════════════════");
            
            DebugLogger::success('FIN processUploadedFiles - ÉXITO');
            
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("════════════════════════════════════════════════════════");
            \Illuminate\Support\Facades\Log::error("[{$logId}] ✗✗✗ ERROR EN PROCESS UPLOADED FILES ✗✗✗", [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            \Illuminate\Support\Facades\Log::error("════════════════════════════════════════════════════════");
            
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
