<?php

declare(strict_types=1);

namespace App\Filament\Resources\PointOfInterestResource\Pages;

use App\Filament\Resources\PointOfInterestResource;
use App\Models\Resource as ResourceModel;
use App\Models\Route;
use App\Services\ImageService;
use App\Services\TranslationService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CreatePointOfInterest extends CreateRecord
{
    protected static string $resource = PointOfInterestResource::class;
    
    protected ?array $tempImagePaths = null;
    protected ?array $tempAudioPaths = null;

    /**
     * Hook de Livewire: capturar archivos cuando se suben
     */
    public function updated($name, $value)
    {
        Log::info('[POI CREATE] Updated triggered', [
            'property' => $name,
            'value_type' => gettype($value),
        ]);
        
        // Capturar imagen
        if ($name === 'data.image_file' && $value) {
            $this->tempImagePaths = is_array($value) ? $value : [$value];
            Log::info('[POI CREATE] Imagen capturada', [
                'paths' => $this->tempImagePaths,
            ]);
        }
        
        // Capturar audio
        if ($name === 'data.audio_file' && $value) {
            $this->tempAudioPaths = is_array($value) ? $value : [$value];
            Log::info('[POI CREATE] Audio capturado', [
                'paths' => $this->tempAudioPaths,
            ]);
        }
    }

    /**
     * Verificar que existan rutas antes de crear
     */
    public function mount(): void
    {
        parent::mount();
        
        if (!Route::whereIn('status', ['pendiente', 'publicado'])->exists()) {
            Notification::make()
                ->warning()
                ->title('No se puede crear punto de interés')
                ->body('Debe existir al menos una ruta aprobada o pendiente para crear un punto de interés.')
                ->persistent()
                ->send();
            
            $this->redirect(PointOfInterestResource::getUrl('index'));
        }
    }

    /**
     * Preparar datos antes de crear
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        Log::info('[POI CREATE] Preparando datos', [
            'data' => $data,
            'has_image' => !empty($this->tempImagePaths),
            'has_audio' => !empty($this->tempAudioPaths),
        ]);

        // Capturar archivos de manera explícita
        $this->tempImagePaths = $this->findComponentState($this->form, 'image_file');
        $this->tempAudioPaths = $this->findComponentState($this->form, 'audio_file');

        // Traducir descripción si existe
        if (!empty($data['description']) && empty($data['description_en'])) {
            try {
                $translationService = app(TranslationService::class);
                $data['description_en'] = $translationService->translate($data['description'], 'es', 'en');
                
                Log::info('[POI CREATE] Descripción traducida', [
                    'original' => $data['description'],
                    'translated' => $data['description_en'],
                ]);
            } catch (\Exception $e) {
                Log::error('[POI CREATE] Error al traducir', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Asegurar que el usuario está asignado
        $data['user_id'] = $data['user_id'] ?? Auth::id();

        return $data;
    }

    /**
     * Después de crear, procesar archivos multimedia
     */
    protected function afterCreate(): void
    {
        Log::info('[POI CREATE] AFTER CREATE LLAMADO', [
            'poi_id' => $this->record->id,
        ]);

        try {
            // Buscar archivos más recientes en minio-temp
            $tempDisk = Storage::disk('minio-temp');
            
            // Listar archivos y ordenarlos por fecha
            $allImages = collect($tempDisk->allFiles('images'))
                ->map(function ($path) use ($tempDisk) {
                    return [
                        'path' => $path,
                        'timestamp' => $tempDisk->lastModified($path),
                        'age_seconds' => time() - $tempDisk->lastModified($path),
                    ];
                })
                ->sortByDesc('timestamp');
            
            $allAudios = collect($tempDisk->allFiles('audios'))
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
                Log::info('[POI CREATE] ✓ Imagen reciente encontrada', [
                    'path' => $recentImage['path'],
                    'age_seconds' => $recentImage['age_seconds'],
                ]);
                $this->tempImagePaths = [$recentImage['path']];
            } else {
                Log::warning('[POI CREATE] ⚠ No se encontró imagen reciente');
            }
            
            // Buscar audio más reciente
            $recentAudio = $allAudios->first(function ($file) {
                return $file['age_seconds'] < 1800;
            });
            
            if ($recentAudio) {
                Log::info('[POI CREATE] ✓ Audio reciente encontrado', [
                    'path' => $recentAudio['path'],
                    'age_seconds' => $recentAudio['age_seconds'],
                ]);
                $this->tempAudioPaths = [$recentAudio['path']];
            } else {
                Log::info('[POI CREATE] ℹ No se encontró audio reciente (es opcional)');
            }
            
            // Procesar archivos encontrados
            $this->processUploadedFiles();
            
            Log::info('[POI CREATE] PROCESS UPLOADED FILES COMPLETADO');
        } catch (\Exception $e) {
            Log::error('[POI CREATE] ERROR EN afterCreate', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            throw $e;
        }
    }

    /**
     * Procesar archivos subidos (copiado de CreateNews y adaptado)
     */
    protected function processUploadedFiles(): void
    {
        $logId = uniqid('POI_UPLOAD_');
        
        Log::info("════════════════════════════════════════════════════════");
        Log::info("[{$logId}] ▶▶▶ INICIO PROCESS UPLOADED FILES ◀◀◀", [
            'poi_id' => $this->record->id,
            'temp_image_paths' => $this->tempImagePaths,
            'temp_audio_paths' => $this->tempAudioPaths,
            'timestamp' => now()->toDateTimeString(),
        ]);
        Log::info("════════════════════════════════════════════════════════");
        
        try {
            // PASO 1: Procesar imagen principal
            Log::info("[{$logId}] ─── PASO 1: VERIFICAR IMAGEN ───");
            
            if (!empty($this->tempImagePaths)) {
                $imagePath = $this->tempImagePaths;
                
                if (is_array($imagePath)) {
                    Log::info("[{$logId}] ✓ Imagen es array, tomando primer elemento");
                    $imagePath = $imagePath[0] ?? null;
                }
                
                if (!$imagePath) {
                    Log::warning("[{$logId}] ✗ image_file está vacío");
                    return;
                }
                
                Log::info("[{$logId}] ✓ Path de imagen identificado: {$imagePath}");
                
                // PASO 2: Verificar en MinIO temporal
                Log::info("[{$logId}] ─── PASO 2: VERIFICAR EN MINIO-TEMP ───");
                
                $tempDisk = Storage::disk('minio-temp');
                $exists = $tempDisk->exists($imagePath);
                
                Log::info("[{$logId}] " . ($exists ? '✓' : '✗') . " Archivo en minio-temp", [
                    'path' => $imagePath,
                    'exists' => $exists,
                    'size_bytes' => $exists ? $tempDisk->size($imagePath) : 0,
                ]);
                
                if (!$exists) {
                    Log::error("[{$logId}] ✗✗✗ ARCHIVO NO EXISTE EN MINIO-TEMP ✗✗✗");
                    throw new \RuntimeException('Archivo temporal no encontrado en MinIO: ' . $imagePath);
                }
                
                // PASO 3: Descargar a temporal local
                Log::info("[{$logId}] ─── PASO 3: DESCARGAR A LOCAL TEMPORAL ───");
                
                $tempLocalPath = sys_get_temp_dir() . '/' . uniqid() . '_' . basename($imagePath);
                file_put_contents($tempLocalPath, $tempDisk->get($imagePath));
                
                Log::info("[{$logId}] ✓ Descargado a local", [
                    'local_path' => $tempLocalPath,
                    'size_bytes' => filesize($tempLocalPath),
                ]);
                
                // PASO 4: Crear UploadedFile
                Log::info("[{$logId}] ─── PASO 4: CREAR UPLOADED FILE ───");
                
                $uploadedFile = new \Illuminate\Http\UploadedFile(
                    $tempLocalPath,
                    basename($imagePath),
                    mime_content_type($tempLocalPath),
                    null,
                    true
                );
                
                Log::info("[{$logId}] ✓ UploadedFile creado", [
                    'name' => $uploadedFile->getClientOriginalName(),
                    'size_mb' => round($uploadedFile->getSize() / 1024 / 1024, 2),
                    'mime' => $uploadedFile->getMimeType(),
                ]);
                
                // PASO 5: Procesar con ImageService
                Log::info("[{$logId}] ─── PASO 5: PROCESAR CON IMAGE SERVICE ───");
                
                $imageService = app(ImageService::class);
                $resource = $imageService->processAndStore($uploadedFile, 'points/images', $this->record->user_id);
                
                Log::info("[{$logId}] ✓✓✓ ImageService completado exitosamente", [
                    'resource_id' => $resource->id,
                    'path' => $resource->path,
                    'preview_path' => $resource->preview_path ?? 'N/A',
                ]);
                
                // PASO 6: Vincular con punto de interés
                Log::info("[{$logId}] ─── PASO 6: VINCULAR RECURSO ───");
                
                $this->record->resources()->attach($resource->id, [
                    'type' => 'image',
                    'title' => $this->data['image_title'] ?? 'Imagen principal',
                    'order' => 0,
                ]);
                
                Log::info("[{$logId}] ✓ Recurso vinculado");
                
                // PASO 7: Limpiar temporales
                Log::info("[{$logId}] ─── PASO 7: LIMPIEZA DE TEMPORALES ───");
                
                $tempDisk->delete($imagePath);
                @unlink($tempLocalPath);
                
                Log::info("[{$logId}] ✓ Archivos temporales eliminados");
            } else {
                Log::info("[{$logId}] ⊘ No hay imagen para procesar");
            }
            
            // PROCESAR AUDIO SI EXISTE
            Log::info("[{$logId}] ═══ PROCESANDO AUDIO ═══");
            
            if (!empty($this->tempAudioPaths)) {
                $audioPath = $this->tempAudioPaths;
                
                if (is_array($audioPath)) {
                    Log::info("[{$logId}] Audio es array, tomando primer elemento");
                    $audioPath = $audioPath[0] ?? null;
                }
                
                if (!$audioPath) {
                    Log::warning("[{$logId}] ✗ audio_file está vacío");
                } else {
                    Log::info("[{$logId}] ✓ Path de audio identificado: {$audioPath}");
                    
                    $tempDisk = Storage::disk('minio-temp');
                    
                    if (!$tempDisk->exists($audioPath)) {
                        Log::error("[{$logId}] ✗✗✗ AUDIO NO EXISTE EN MINIO-TEMP ✗✗✗");
                        throw new \RuntimeException('Archivo audio temporal no encontrado en MinIO');
                    }
                    
                    Log::info("[{$logId}] ✓ Audio encontrado en minio-temp", [
                        'path' => $audioPath,
                        'size' => $tempDisk->size($audioPath),
                    ]);
                    
                    // Mover directamente sin procesar (no necesitamos optimizar audio)
                    $minioDisk = Storage::disk('minio');
                    $extension = pathinfo($audioPath, PATHINFO_EXTENSION);
                    $filename = Str::ulid()->toBase32() . '.' . $extension;
                    $destinationPath = 'points/audio/' . $filename;
                    
                    $content = $tempDisk->get($audioPath);
                    $minioDisk->put($destinationPath, $content);
                    
                    Log::info("[{$logId}] ✓ Audio copiado a MinIO final", [
                        'destination' => $destinationPath,
                    ]);
                    
                    // Crear recurso para el audio
                    $resource = ResourceModel::create([
                        'type' => 'document',
                        'path' => $destinationPath,
                        'filename' => basename($audioPath),
                        'mime_type' => mime_content_type($tempDisk->path($audioPath)),
                        'size' => $tempDisk->size($audioPath),
                        'user_id' => $this->record->user_id,
                    ]);
                    
                    // Vincular recurso con el punto de interés
                    $this->record->resources()->attach($resource->id, [
                        'type' => 'audio',
                        'title' => $this->data['audio_title'] ?? 'Audio descriptivo',
                        'order' => 0,
                    ]);
                    
                    Log::info("[{$logId}] ✓ Audio vinculado", [
                        'resource_id' => $resource->id,
                    ]);
                    
                    // Eliminar temporal
                    $tempDisk->delete($audioPath);
                    
                    Log::info("[{$logId}] ✓ Audio temporal eliminado");
                }
            } else {
                Log::info("[{$logId}] ⊘ No hay audio para procesar");
            }
            
            Log::info("════════════════════════════════════════════════════════");
            Log::info("[{$logId}] ✓✓✓ FIN PROCESS UPLOADED FILES - ÉXITO ✓✓✓");
            Log::info("════════════════════════════════════════════════════════");
            
        } catch (\Exception $e) {
            Log::error("════════════════════════════════════════════════════════");
            Log::error("[{$logId}] ✗✗✗ ERROR EN PROCESS UPLOADED FILES ✗✗✗", [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            Log::error("════════════════════════════════════════════════════════");
            
            Notification::make()
                ->danger()
                ->title('Error al procesar archivos')
                ->body('El punto de interés se guardó pero hubo un error al procesar archivos: ' . $e->getMessage())
                ->send();
        }
    }

    /**
     * Buscar estado de un componente en el formulario
     */
    protected function findComponentState($component, string $componentName, int $level = 0): mixed
    {
        if (!method_exists($component, 'getChildComponents')) {
            return null;
        }

        foreach ($component->getChildComponents() as $child) {
            $currentName = method_exists($child, 'getName') ? $child->getName() : null;
            
            if ($currentName === $componentName) {
                return method_exists($child, 'getState') ? $child->getState() : null;
            }
            
            if (method_exists($child, 'getChildComponents')) {
                $result = $this->findComponentState($child, $componentName, $level + 1);
                if ($result !== null) {
                    return $result;
                }
            }
        }
        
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
                        ->body('El punto de interés se guardó como borrador')
                        ->send();
                }),

            // Botón: Proponer para Aprobación
            Actions\Action::make('propose')
                ->label('Proponer para Aprobación')
                ->icon('heroicon-o-paper-airplane')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Proponer punto de interés para aprobación')
                ->modalDescription('Este punto de interés será enviado para que un administrador lo revise y publique.')
                ->modalSubmitActionLabel('Sí, proponer')
                ->action(function () {
                    $this->data['status'] = 'pendiente';
                    $this->create();
                    
                    Notification::make()
                        ->success()
                        ->title('Punto de interés propuesto')
                        ->body('El punto de interés fue enviado para aprobación del administrador')
                        ->send();
                }),

            // Botón: Publicar (solo para administradores)
            Actions\Action::make('publish')
                ->label('Publicar Ahora')
                ->icon('heroicon-o-globe-alt')
                ->color('success')
                ->visible(fn () => Auth::user()?->role === 'admin')
                ->requiresConfirmation()
                ->modalHeading('Publicar punto de interés ahora')
                ->modalDescription('El punto de interés será publicado inmediatamente y visible para todos los usuarios.')
                ->modalSubmitActionLabel('Sí, publicar')
                ->action(function () {
                    $this->data['status'] = 'publicado';
                    $this->create();
                    
                    Notification::make()
                        ->success()
                        ->title('Punto de interés publicado')
                        ->body('El punto de interés ha sido publicado exitosamente')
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
     * Acciones del header (sin botones adicionales en crear)
     */
    protected function getHeaderActions(): array
    {
        return [];
    }
}
