<?php

declare(strict_types=1);

namespace App\Filament\Resources\OtherActivityResource\Pages;

use App\Filament\Resources\OtherActivityResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class CreateOtherActivity extends CreateRecord
{
    protected static string $resource = OtherActivityResource::class;
    
    // Propiedades para almacenar archivos temporales
    protected ?array $tempImagePaths = null;
    
    /**
     * Hook de Livewire: se ejecuta cuando cambia cualquier propiedad del componente
     */
    public function updated($name, $value)
    {
        // Capturar cuando se actualiza main_image_temp
        if ($name === 'data.main_image_temp' && $value) {
            $this->tempImagePaths = is_array($value) ? $value : [$value];
        }
    }

    /**
     * Mutar datos antes de crear para generar slug único y asignar usuario
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Generar slug único basado en el nombre
        $data['slug'] = \App\Models\OtherActivity::generateUniqueSlug($data['name']);
        
        // Asignar usuario automáticamente
        $data['user_id'] = Auth::id();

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
                        ->body('La actividad se guardó como borrador')
                        ->send();
                }),

            // Botón: Proponer para Aprobación
            Actions\Action::make('propose')
                ->label('Proponer para Aprobación')
                ->icon('heroicon-o-paper-airplane')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Proponer actividad para aprobación')
                ->modalDescription('Esta actividad será enviada para que un administrador la revise y publique.')
                ->modalSubmitActionLabel('Sí, proponer')
                ->action(function () {
                    $this->data['status'] = 'pendiente';
                    $this->create();
                    
                    Notification::make()
                        ->success()
                        ->title('Actividad propuesta')
                        ->body('La actividad fue enviada para aprobación del administrador')
                        ->send();
                }),

            // Botón: Publicar Ahora
            Actions\Action::make('publish')
                ->label('Publicar Ahora')
                ->icon('heroicon-o-globe-alt')
                ->color('success')
                ->visible(fn () => Auth::user()?->role === 'admin')
                ->requiresConfirmation()
                ->modalHeading('Publicar actividad ahora')
                ->modalDescription('Esta actividad será publicada inmediatamente y visible para todos los usuarios.')
                ->modalSubmitActionLabel('Sí, publicar')
                ->action(function () {
                    $this->data['status'] = 'publicado';
                    $this->create();
                    
                    Notification::make()
                        ->success()
                        ->title('Actividad publicada')
                        ->body('La actividad fue publicada exitosamente')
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
        try {
            $this->processUploadedImage();
        } catch (\Exception $e) {
            Log::error('Error al procesar imagen de actividad', [
                'error' => $e->getMessage(),
                'activity_id' => $this->record->id,
            ]);
            
            Notification::make()
                ->danger()
                ->title('Error al procesar imagen')
                ->body('La actividad se guardó pero hubo un error al procesar la imagen: ' . $e->getMessage())
                ->send();
        }
    }

    /**
     * Procesar imagen subida temporalmente y moverla a MinIO
     */
    protected function processUploadedImage(): void
    {
        // Buscar imagen más reciente en minio-temp
        $tempDisk = \Illuminate\Support\Facades\Storage::disk('minio-temp');
        $imageName = $this->data['image_name'] ?? 'actividad-' . $this->record->id;
        
        $allImages = collect($tempDisk->allFiles('images'))
            ->map(function ($path) use ($tempDisk) {
                return [
                    'path' => $path,
                    'timestamp' => $tempDisk->lastModified($path),
                    'age_seconds' => time() - $tempDisk->lastModified($path),
                ];
            })
            ->sortByDesc('timestamp');
        
        // Buscar imagen más reciente (subida en los últimos 30 minutos)
        $recentImage = $allImages->first(function ($file) {
            return $file['age_seconds'] < 1800; // 30 minutos
        });
        
        if (!$recentImage) {
            return; // No hay imagen para procesar
        }
        
        $imagePath = $recentImage['path'];
        
        // Verificar que existe
        if (!$tempDisk->exists($imagePath)) {
            throw new \RuntimeException('Archivo temporal no encontrado en MinIO: ' . $imagePath);
        }
        
        // Descargar a temporal local
        $tempLocalPath = sys_get_temp_dir() . '/' . uniqid() . '_' . basename($imagePath);
        file_put_contents($tempLocalPath, $tempDisk->get($imagePath));
        
        // Crear UploadedFile
        $uploadedFile = new \Illuminate\Http\UploadedFile(
            $tempLocalPath,
            $imageName . '.jpg',
            mime_content_type($tempLocalPath),
            null,
            true
        );
        
        // Procesar con ImageService usando la carpeta correcta
        $imageService = app(\App\Services\ImageService::class);
        $resource = $imageService->processAndStore($uploadedFile, 'activities/images', $this->record->user_id);
        
        // Actualizar el nombre del recurso si se proporcionó
        if (!empty($imageName)) {
            $resource->update(['name' => $imageName]);
        }
        
        // Vincular con actividad
        $this->record->resources()->attach($resource->id, [
            'type' => 'main',
            'order' => 0
        ]);
        
        // Limpiar temporales
        $tempDisk->delete($imagePath);
        @unlink($tempLocalPath);
    }
}
