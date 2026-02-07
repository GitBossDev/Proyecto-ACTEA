<?php

declare(strict_types=1);

namespace App\Filament\Resources\OtherActivityResource\Pages;

use App\Filament\Resources\OtherActivityResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class EditOtherActivity extends EditRecord
{
    protected static string $resource = OtherActivityResource::class;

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
     * Acciones del header
     */
    protected function getHeaderActions(): array
    {
        $actions = [
            Actions\DeleteAction::make(),
        ];

        $user = Auth::user();
        $record = $this->record;

        // Si es admin, puede aprobar/rechazar actividades pendientes
        if ($user->role === 'admin' && $record->status === 'pendiente') {
            $actions[] = Actions\Action::make('approve')
                ->label('Aprobar y Publicar')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->action(function () {
                    $this->record->update(['status' => 'publicado']);

                    Notification::make()
                        ->success()
                        ->title('Actividad publicada')
                        ->body('La actividad ha sido aprobada y publicada correctamente')
                        ->send();

                    return redirect($this->getResource()::getUrl('index'));
                });

            $actions[] = Actions\Action::make('reject')
                ->label('Rechazar')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->requiresConfirmation()
                ->action(function () {
                    $this->record->update(['status' => 'borrador']);

                    Notification::make()
                        ->warning()
                        ->title('Actividad rechazada')
                        ->body('La actividad fue devuelta a borrador')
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
                        ->title('Actividad propuesta')
                        ->body('La actividad fue enviada para aprobación')
                        ->send();

                    $this->redirect($this->getResource()::getUrl('index'));
                });
        }

        // Si es admin y está publicada, permitir despublicar
        if ($user->role === 'admin' && $record->status === 'publicado') {
            $actions[] = Actions\Action::make('unpublish')
                ->label('Despublicar')
                ->icon('heroicon-o-eye-slash')
                ->color('warning')
                ->requiresConfirmation()
                ->action(function () {
                    $this->record->update(['status' => 'borrador']);
                    
                    Notification::make()
                        ->warning()
                        ->title('Actividad despublicada')
                        ->body('La actividad ya no es visible públicamente')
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
     * Después de guardar, procesar nuevas imágenes si existen
     */
    protected function afterSave(): void
    {
        try {
            $this->processUploadedImage();
        } catch (\Exception $e) {
            Log::error('Error al procesar imagen de actividad', [
                'error' => $e->getMessage(),
                'activity_id' => $this->record->id,
            ]);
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
            return; // No hay imagen nueva para procesar
        }
        
        $imagePath = $recentImage['path'];
        
        // Verificar que existe
        if (!$tempDisk->exists($imagePath)) {
            return;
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
        
        // Eliminar imagen anterior si existe
        $oldImage = $this->record->mainImage();
        if ($oldImage) {
            $this->record->resources()->detach($oldImage->id);
            $oldImage->delete(); // Esto también elimina archivos físicos gracias al observer
        }
        
        // Vincular nueva imagen
        $this->record->resources()->attach($resource->id, [
            'type' => 'main',
            'order' => 0
        ]);
        
        // Limpiar temporales
        $tempDisk->delete($imagePath);
        @unlink($tempLocalPath);
    }
}
