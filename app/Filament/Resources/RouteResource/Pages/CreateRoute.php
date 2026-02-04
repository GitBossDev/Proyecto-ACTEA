<?php

declare(strict_types=1);

namespace App\Filament\Resources\RouteResource\Pages;

use App\Filament\Resources\RouteResource;
use App\Models\Resource as ResourceModel;
use App\Services\ImageService;
use App\Services\PdfService;
use App\Services\MinioService;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Helpers\DebugLogger;

class CreateRoute extends CreateRecord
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
        Log::info('[ROUTE CREATE LIVEWIRE] Updated triggered', [
            'property' => $name,
            'value_type' => gettype($value),
            'is_array' => is_array($value),
            'value_sample' => is_string($value) ? substr($value, 0, 100) : $value,
        ]);
        
        // Capturar cuando se actualiza main_image_temp
        if ($name === 'data.main_image_temp' && $value) {
            $this->tempImagePaths = is_array($value) ? $value : [$value];
            Log::info('[ROUTE CREATE LIVEWIRE] Imagen capturada via updated()', [
                'paths' => $this->tempImagePaths,
            ]);
        }
        
        // Capturar cuando se actualiza pdf_file
        if ($name === 'data.pdf_file' && $value) {
            $this->tempPdfPaths = is_array($value) ? $value : [$value];
            Log::info('[ROUTE CREATE LIVEWIRE] PDF capturado via updated()', [
                'paths' => $this->tempPdfPaths,
            ]);
        }
        
        // Capturar cuando se actualiza gpx_file
        if ($name === 'data.gpx_file' && $value) {
            $this->tempGpxPaths = is_array($value) ? $value : [$value];
            Log::info('[ROUTE CREATE LIVEWIRE] GPX capturado via updated()', [
                'paths' => $this->tempGpxPaths,
            ]);
        }
    }

    /**
     * Mutar datos antes de crear para generar slug único y asignar usuario
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Generar slug único basado en el nombre
        $data['slug'] = \App\Models\Route::generateUniqueSlug($data['name']);
        
        Log::info('Slug generado para nueva ruta', [
            'name' => $data['name'],
            'slug' => $data['slug'],
        ]);
        
        // Asignar usuario automáticamente
        $data['user_id'] = auth()->id();
        
        // Si no se especifica estado, usar borrador por defecto
        if (empty($data['status'])) {
            $data['status'] = 'borrador';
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
                        ->body('La ruta se guardó como borrador')
                        ->send();
                }),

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
                    // Validar datos básicos antes de crear
                    $this->validate([
                        'data.name' => 'required|string|max:255',
                        'data.description' => 'required|string',
                        'data.difficulty' => 'required|string',
                    ]);
                    
                    $this->data['status'] = 'pendiente';
                    $this->create();
                    
                    Notification::make()
                        ->success()
                        ->title('Ruta propuesta')
                        ->body('La ruta fue enviada para aprobación del administrador')
                        ->send();
                }),

            // Botón: Publicar (solo para administradores)
            Actions\Action::make('publish')
                ->label('Publicar Ahora')
                ->icon('heroicon-o-globe-alt')
                ->color('success')
                ->visible(fn () => Auth::user()?->role === 'admin')
                ->requiresConfirmation()
                ->modalHeading('Publicar ruta ahora')
                ->modalDescription('La ruta será publicada inmediatamente y visible para todos los usuarios.')
                ->modalSubmitActionLabel('Sí, publicar')
                ->action(function () {
                    $this->data['status'] = 'publicado';
                    $this->data['published_at'] = now();
                    $this->create();
                    
                    Notification::make()
                        ->success()
                        ->title('Ruta publicada')
                        ->body('La ruta ha sido publicada exitosamente')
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
        Log::info('[ROUTE CREATE] AFTER CREATE LLAMADO', [
            'route_id' => $this->record->id,
        ]);
        
        try {
            // Listar archivos y ordenarlos por fecha
            $tempDisk = Storage::disk('minio-temp');
            
            // Buscar archivos más recientes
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
                \Illuminate\Support\Facades\Log::info('[CREATE] ✓ Imagen reciente encontrada', [
                    'path' => $recentImage['path'],
                    'age_seconds' => $recentImage['age_seconds'],
                ]);
                $this->tempImagePaths = [$recentImage['path']];
            } else {
                \Illuminate\Support\Facades\Log::warning('[CREATE] ⚠ No se encontró imagen reciente');
            }
            
            // Buscar PDF más reciente
            $recentPdf = $allPdfs->first(function ($file) {
                return $file['age_seconds'] < 1800;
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

            // Buscar GPX más reciente
            $recentGpx = $allGpxs->first(function ($file) {
                return $file['age_seconds'] < 1800;
            });

            if ($recentGpx) {
                \Illuminate\Support\Facades\Log::info('[CREATE] ✓ GPX reciente encontrado', [
                    'path' => $recentGpx['path'],
                    'age_seconds' => $recentGpx['age_seconds'],
                ]);
                $this->tempGpxPaths = [$recentGpx['path']];
            } else {
                \Illuminate\Support\Facades\Log::info('[CREATE] ℹ No se encontró GPX reciente (puede ser opcional)');
            }

            // Ahora procesar los archvios encontradors
            $this->processUploadedFiles();
            
            Log::info('[ROUTE CREATE] PROCESAMIENTO COMPLETADO');
        } catch (\Exception $e) {
            Log::error('[ROUTE CREATE] ERROR', [
                'message' => $e->getMessage(),
                'route_id' => $this->record->id,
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
                $resource = $imageService->processAndStore($uploadedFile, 'routes/images', $this->record->user_id);
                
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
                
                // PASO 6: Vincular con ruta
                \Illuminate\Support\Facades\Log::info("[{$logId}] ─── PASO 6: VINCULAR RECURSO CON RUTA ───");
                
                $this->record->resources()->attach($resource->id, ['type' => 'hero', 'order' => 0]);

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
                        'route_id' => $this->record->id,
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
                    $pdfData = $pdfService->store($uploadedFile, 'routes/pdfs');
                    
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
                    
                    // Vincular recurso con la ruta
                    $this->record->resources()->attach($resource->id, ['type' => 'pdf', 'order' => 0]);
                    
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

            // PROCESAR GPX SI EXISTE
            \Illuminate\Support\Facades\Log::info("[{$logId}] ═══ PROCESANDO GPX ═══");
            
            if (!empty($this->tempGpxPaths)) {
                $gpxPath = $this->tempGpxPaths;
                
                if (is_array($gpxPath)) {
                    \Illuminate\Support\Facades\Log::info("[{$logId}] GPX es array, tomando primer elemento");
                    $gpxPath = $gpxPath[0] ?? null;
                }
                
                if (!$gpxPath) {
                    \Illuminate\Support\Facades\Log::warning("[{$logId}] ✗ gpx_file está vacío", [
                        'raw_value' => $this->tempGpxPaths,
                    ]);
                    DebugLogger::warning('[CREATE] gpx_file está vacío o es inválido', [
                        'raw_value' => $this->tempGpxPaths,
                    ]);
                } else {
                    \Illuminate\Support\Facades\Log::info("[{$logId}] ✓ Path de GPX identificado: {$gpxPath}");
                    
                    $tempDisk = \Illuminate\Support\Facades\Storage::disk('minio-temp');
                    
                    if (!$tempDisk->exists($gpxPath)) {
                        \Illuminate\Support\Facades\Log::error("[{$logId}] ✗✗✗ GPX NO EXISTE EN MINIO-TEMP ✗✗✗", [
                            'expected_path' => $gpxPath,
                        ]);
                        DebugLogger::error('GPX temporal NO EXISTE en MinIO', [
                            'expected_path' => $gpxPath,
                        ]);
                        throw new \RuntimeException('Archivo GPX temporal no encontrado en MinIO');
                    }
                    
                    \Illuminate\Support\Facades\Log::info("[{$logId}] ✓ GPX encontrado en minio-temp", [
                        'path' => $gpxPath,
                        'size' => $tempDisk->size($gpxPath),
                    ]);
                    
                    // Descargar archivo temporalmente para procesarlo
                    $tempLocalPath = sys_get_temp_dir() . '/' . uniqid() . '_' . basename($gpxPath);
                    file_put_contents($tempLocalPath, $tempDisk->get($gpxPath));
                    
                    \Illuminate\Support\Facades\Log::info("[{$logId}] ✓ GPX descargado a local: {$tempLocalPath}");
                    
                    $uploadedFile = new \Illuminate\Http\UploadedFile(
                        $tempLocalPath,
                        basename($gpxPath),
                        'application/gpx+xml',
                        null,
                        true
                    );
                    
                    $gpxService = app(\App\Services\GpxService::class);
                    $gpxData = $gpxService->store($uploadedFile, 'routes/gpxs');
                    
                    \Illuminate\Support\Facades\Log::info("[{$logId}] ✓ GPX almacenado en MinIO final", [
                        'path' => $gpxData['path'],
                    ]);
                        
                    // Crear recurso para el GPX
                    $resource = \App\Models\Resource::create([
                        'type' => 'document',
                        'path' => $gpxData['path'],
                        'filename' => $this->data['gpx_filename'] ?? $gpxData['original_name'],
                        'mime_type' => 'application/gpx+xml',
                        'size' => $uploadedFile->getSize(),
                        'user_id' => $this->record->user_id,
                    ]);
                    
                    // Vincular recurso con la ruta
                    $this->record->resources()->attach($resource->id, ['type' => 'gpx', 'order' => 0]);
                    
                    \Illuminate\Support\Facades\Log::info("[{$logId}] ✓ GPX vinculado a noticia", [
                        'resource_id' => $resource->id,
                    ]);
                    
                    // Eliminar archivos temporales
                    $tempDisk->delete($gpxPath);
                    @unlink($tempLocalPath);
                    
                    \Illuminate\Support\Facades\Log::info("[{$logId}] ✓ GPX temporales eliminados");
                    
                    DebugLogger::success('GPX procesado exitosamente', [
                        'resource_id' => $resource->id,
                    ]);
                }
            } else {
                \Illuminate\Support\Facades\Log::info("[{$logId}] ⊘ No hay GPX para procesar");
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
                ->body('La ruta se guardó pero hubo un error al procesar los archivos: ' . $e->getMessage())
                ->send();
        }
    }

}
