<?php

declare(strict_types=1);

namespace App\Filament\Resources\PointOfInterestResource\Pages;

use App\Filament\Resources\PointOfInterestResource;
use App\Models\Resource as ResourceModel;
use App\Services\ImageService;
use App\Services\TranslationService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class EditPointOfInterest extends EditRecord
{
    protected static string $resource = PointOfInterestResource::class;
    
    protected ?array $tempImagePaths = null;
    protected ?array $tempAudioPaths = null;

    /**
     * Hook de Livewire: capturar archivos cuando se suben
     */
    public function updated($name, $value)
    {
        Log::info('[POI EDIT] Updated triggered', [
            'property' => $name,
            'value_type' => gettype($value),
        ]);
        
        // Capturar imagen
        if ($name === 'data.image_file' && $value) {
            $this->tempImagePaths = is_array($value) ? $value : [$value];
        }
        
        // Capturar audio
        if ($name === 'data.audio_file' && $value) {
            $this->tempAudioPaths = is_array($value) ? $value : [$value];
        }
    }

    /**
     * Acciones del header (solo eliminar)
     */
    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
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
                    $this->save();
                    
                    Notification::make()
                        ->success()
                        ->title('Borrador guardado')
                        ->body('El punto de interés se guardó como borrador')
                        ->send();
                })
                ->visible(fn () => $this->record->status !== 'publicado'),

            // Botón: Proponer para Aprobación (solo para creadores)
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
                    $this->save();
                    
                    Notification::make()
                        ->success()
                        ->title('Punto de interés propuesto')
                        ->body('El punto de interés fue enviado para aprobación del administrador')
                        ->send();
                })
                ->visible(fn () => 
                    $this->record->status !== 'publicado' && 
                    ($this->record->user_id === Auth::id() || Auth::user()?->role !== 'admin')
                ),

            // Botón: Publicar (solo para administradores)
            Actions\Action::make('publish')
                ->label('Publicar')
                ->icon('heroicon-o-globe-alt')
                ->color('success')
                ->visible(fn () => Auth::user()?->role === 'admin' && $this->record->status !== 'publicado')
                ->requiresConfirmation()
                ->modalHeading('Publicar punto de interés')
                ->modalDescription('El punto de interés será publicado inmediatamente y visible para todos los usuarios.')
                ->modalSubmitActionLabel('Sí, publicar')
                ->action(function () {
                    $this->data['status'] = 'publicado';
                    $this->save();
                    
                    Notification::make()
                        ->success()
                        ->title('Punto de interés publicado')
                        ->body('El punto de interés ha sido publicado exitosamente')
                        ->send();
                }),

            // Botón: Despublicar (solo para administradores)
            Actions\Action::make('unpublish')
                ->label('Despublicar')
                ->icon('heroicon-o-eye-slash')
                ->color('warning')
                ->visible(fn () => Auth::user()?->role === 'admin' && $this->record->status === 'publicado')
                ->requiresConfirmation()
                ->modalHeading('Despublicar punto de interés')
                ->modalDescription('El punto de interés dejará de ser visible para los usuarios.')
                ->modalSubmitActionLabel('Sí, despublicar')
                ->action(function () {
                    $this->data['status'] = 'borrador';
                    $this->save();
                    
                    Notification::make()
                        ->success()
                        ->title('Punto de interés despublicado')
                        ->body('El punto de interés ha sido despublicado')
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
     * Preparar datos antes de guardar
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        Log::info('[POI EDIT] Preparando datos antes de guardar', [
            'poi_id' => $this->record->id,
            'data' => $data,
        ]);

        // Capturar archivos explícitamente
        $this->tempImagePaths = $this->findComponentState($this->form, 'image_file');
        $this->tempAudioPaths = $this->findComponentState($this->form, 'audio_file');

        // Traducir descripción si cambió
        if (!empty($data['description']) && 
            ($data['description'] !== $this->record->description || empty($data['description_en']))) {
            try {
                $translationService = app(TranslationService::class);
                $data['description_en'] = $translationService->translate($data['description'], 'es', 'en');
                
                Log::info('[POI EDIT] Descripción traducida', [
                    'original' => $data['description'],
                    'translated' => $data['description_en'],
                ]);
            } catch (\Exception $e) {
                Log::error('[POI EDIT] Error al traducir', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $data;
    }

    /**
     * Después de guardar, procesar archivos nuevos
     */
    protected function afterSave(): void
    {
        Log::info('[POI EDIT] Procesando archivos después de guardar', [
            'poi_id' => $this->record->id,
        ]);

        try {
            $this->processUploadedFiles();
        } catch (\Exception $e) {
            Log::error('[POI EDIT] Error al procesar archivos', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    /**
     * Procesar archivos subidos
     */
    protected function processUploadedFiles(): void
    {
        $imageService = app(ImageService::class);
        $tempDisk = Storage::disk('minio-temp');
        $minioDisk = Storage::disk('minio');

        // Buscar archivos recientes si no se capturaron
        if (empty($this->tempImagePaths)) {
            $allImages = collect($tempDisk->allFiles('images'))
                ->map(fn($path) => [
                    'path' => $path,
                    'timestamp' => $tempDisk->lastModified($path),
                ])
                ->sortByDesc('timestamp');
            
            $recentImage = $allImages->first(fn($file) => time() - $file['timestamp'] < 1800);
            if ($recentImage) {
                $this->tempImagePaths = [$recentImage['path']];
            }
        }

        if (empty($this->tempAudioPaths)) {
            $allAudios = collect($tempDisk->allFiles('audios'))
                ->map(fn($path) => [
                    'path' => $path,
                    'timestamp' => $tempDisk->lastModified($path),
                ])
                ->sortByDesc('timestamp');
            
            $recentAudio = $allAudios->first(fn($file) => time() - $file['timestamp'] < 1800);
            if ($recentAudio) {
                $this->tempAudioPaths = [$recentAudio['path']];
            }
        }

        // Procesar nueva imagen (reemplazar la anterior)
        if (!empty($this->tempImagePaths)) {
            foreach ($this->tempImagePaths as $tempPath) {
                try {
                    $tempFullPath = $tempDisk->path($tempPath);
                    $fakeUpload = new \Illuminate\Http\UploadedFile(
                        $tempFullPath,
                        basename($tempPath),
                        $tempDisk->mimeType($tempPath),
                        null,
                        true
                    );

                    $imageData = $imageService->processAndStore($fakeUpload, 'points/images', $this->record->user_id);
                    
                    // Eliminar imagen anterior
                    $oldImage = $this->record->mainImage();
                    if ($oldImage) {
                        Storage::disk('minio')->delete($oldImage->path);
                        $this->record->resources()->detach($oldImage->id);
                        $oldImage->delete();
                    }

                    // Crear nuevo recurso
                    $resource = ResourceModel::create([
                        'type' => 'image',
                        'path' => $imageData['path'],
                        'filename' => $imageData['filename'],
                        'mime_type' => 'image/jpeg',
                        'size' => $imageData['size'],
                        'user_id' => $this->record->user_id,
                    ]);

                    $this->record->resources()->attach($resource->id, [
                        'type' => 'image',
                        'title' => $this->data['image_title'] ?? 'Imagen principal',
                        'order' => 0,
                    ]);

                    $tempDisk->delete($tempPath);
                    
                    Log::info('[POI EDIT] Imagen actualizada', [
                        'resource_id' => $resource->id,
                    ]);
                } catch (\Exception $e) {
                    Log::error('[POI EDIT] Error procesando imagen', [
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        // Procesar nuevo audio (reemplazar el anterior, sin optimización)
        if (!empty($this->tempAudioPaths)) {
            foreach ($this->tempAudioPaths as $tempPath) {
                try {
                    $tempFullPath = $tempDisk->path($tempPath);
                    $mimeType = $tempDisk->mimeType($tempPath);
                    $size = $tempDisk->size($tempPath);
                    
                    // Generar nombre único con ULID
                    $extension = pathinfo($tempPath, PATHINFO_EXTENSION);
                    $filename = Str::ulid()->toBase32() . '.' . $extension;
                    $destinationPath = 'points/audio/' . $filename;
                    
                    // Copiar de temp a definitivo
                    $content = $tempDisk->get($tempPath);
                    $minioDisk->put($destinationPath, $content);
                    
                    // Eliminar audio anterior
                    $oldAudio = $this->record->audioFile();
                    if ($oldAudio) {
                        Storage::disk('minio')->delete($oldAudio->path);
                        $this->record->resources()->detach($oldAudio->id);
                        $oldAudio->delete();
                    }

                    // Crear nuevo recurso
                    $resource = ResourceModel::create([
                        'type' => 'document',
                        'path' => $destinationPath,
                        'filename' => $filename,
                        'mime_type' => $mimeType,
                        'size' => $size,
                        'user_id' => $this->record->user_id,
                    ]);

                    $this->record->resources()->attach($resource->id, [
                        'type' => 'audio',
                        'title' => $this->data['audio_title'] ?? 'Audio descriptivo',
                        'order' => 0,
                    ]);

                    $tempDisk->delete($tempPath);
                    
                    Log::info('[POI EDIT] Audio actualizado', [
                        'resource_id' => $resource->id,
                        'size' => $size,
                    ]);
                } catch (\Exception $e) {
                    Log::error('[POI EDIT] Error procesando audio', [
                        'error' => $e->getMessage(),
                    ]);
                }
            }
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
     * Redireccionar después de guardar
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
