<?php

declare(strict_types=1);

namespace App\Filament\Resources\ActivityCategoryResource\Pages;

use App\Filament\Resources\ActivityCategoryResource;
use App\Models\Resource as ResourceModel;
use App\Services\ImageService;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Filament\Notifications\Notification;

class EditActivityCategory extends EditRecord
{
    protected static string $resource = ActivityCategoryResource::class;
    
    protected ?string $savedImageName = null;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
    
    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Capturar el nombre de la imagen antes de guardar
        $this->savedImageName = $data['image_name'] ?? null;
        return $data;
    }

    protected function afterSave(): void
    {
        try {
            $this->processUploadedImage();
        } catch (\Exception $e) {
            Log::error('Error procesando imagen de categoría', [
                'category_id' => $this->record->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            Notification::make()
                ->danger()
                ->title('Error al actualizar imagen')
                ->body('Hubo un error al procesar la imagen.')
                ->send();
        }
    }
    
    /**
     * Procesar imagen subida temporalmente y moverla a MinIO
     */
    protected function processUploadedImage(): void
    {
        // Buscar imagen más reciente en minio-temp (mismo patrón que CreateOtherActivity.php)
        $tempDisk = Storage::disk('minio-temp');
        $imageName = $this->savedImageName ?? 'categoria-' . $this->record->id;
        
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
            Log::info('No se encontró imagen reciente para la categoría', [
                'category_id' => $this->record->id,
            ]);
            return; // No hay imagen para procesar
        }
        
        $imagePath = $recentImage['path'];
        
        Log::info('Procesando imagen de categoría', [
            'category_id' => $this->record->id,
            'image_path' => $imagePath,
            'age_seconds' => $recentImage['age_seconds'],
        ]);
        
        // Verificar que existe
        if (!$tempDisk->exists($imagePath)) {
            throw new \RuntimeException('Archivo temporal no encontrado en MinIO: ' . $imagePath);
        }
        
        // Eliminar la imagen anterior si existe
        $oldImage = $this->record->mainImage();
        if ($oldImage) {
            // Eliminar archivos de MinIO
            if ($oldImage->path && Storage::disk('minio')->exists($oldImage->path)) {
                Storage::disk('minio')->delete($oldImage->path);
            }
            
            // Buscar y eliminar la preview
            $previewPath = str_replace('.', '_preview.', $oldImage->path);
            if (Storage::disk('minio')->exists($previewPath)) {
                Storage::disk('minio')->delete($previewPath);
            }

            // Desvincular y eliminar el recurso
            $this->record->resources()->detach($oldImage->id);
            $oldImage->delete();
        }
        
        // Descargar a temporal local
        $tempLocalPath = sys_get_temp_dir() . '/' . uniqid('actea_category_') . '_' . basename($imagePath);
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
        $resource = $imageService->processAndStore($uploadedFile, 'categories/images', $this->record->user_id);
        
        Log::info('Imagen procesada y almacenada en MinIO', [
            'category_id' => $this->record->id,
            'resource_id' => $resource->id,
            'resource_path' => $resource->path,
            'resource_url' => $resource->url,
        ]);
        
        // Actualizar el nombre del recurso si se proporcionó
        if (!empty($imageName)) {
            $resource->update(['name' => $imageName]);
        }
        
        // Asociar la imagen a la categoría
        $this->record->resources()->attach($resource->id, ['type' => 'main']);
        
        // Limpiar temporales
        $tempDisk->delete($imagePath);
        @unlink($tempLocalPath);
        
        Notification::make()
            ->success()
            ->title('Imagen actualizada')
            ->body('La nueva imagen se ha procesado correctamente.')
            ->send();
    }

    protected function getFormActions(): array
    {
        return [
            // Botón para guardar cambios y actualizar estado
            Actions\Action::make('save')
                ->label('Guardar Cambios')
                ->icon('heroicon-o-check')
                ->color('primary')
                ->action(function () {
                    $this->save();
                }),

            // Botón para cambiar a borrador
            Actions\Action::make('draft')
                ->label('Cambiar a Borrador')
                ->icon('heroicon-o-document')
                ->color('gray')
                ->visible(fn () => $this->record->status !== 'borrador')
                ->requiresConfirmation()
                ->action(function () {
                    $this->record->update(['status' => 'borrador']);
                    Notification::make()
                        ->success()
                        ->title('Estado actualizado')
                        ->body('La categoría ahora está en estado Borrador.')
                        ->send();
                    $this->refreshFormData(['status']);
                }),

            // Botón para proponer para revisión
            Actions\Action::make('propose')
                ->label('Proponer para Revisión')
                ->icon('heroicon-o-paper-airplane')
                ->color('warning')
                ->visible(fn () => $this->record->status === 'borrador')
                ->requiresConfirmation()
                ->action(function () {
                    $this->record->update(['status' => 'pendiente']);
                    Notification::make()
                        ->success()
                        ->title('Estado actualizado')
                        ->body('La categoría ha sido propuesta para revisión.')
                        ->send();
                    $this->refreshFormData(['status']);
                }),

            // Botón para publicar
            Actions\Action::make('publish')
                ->label('Publicar')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn () => $this->record->status !== 'publicado')
                ->requiresConfirmation()
                ->action(function () {
                    $this->record->update(['status' => 'publicado']);
                    Notification::make()
                        ->success()
                        ->title('Categoría publicada')
                        ->body('La categoría ahora está visible públicamente.')
                        ->send();
                    $this->refreshFormData(['status']);
                }),

            // Botón cancelar
            $this->getCancelFormAction(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
