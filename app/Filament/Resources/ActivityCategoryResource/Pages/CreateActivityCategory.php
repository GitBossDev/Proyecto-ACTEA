<?php

declare(strict_types=1);

namespace App\Filament\Resources\ActivityCategoryResource\Pages;

use App\Filament\Resources\ActivityCategoryResource;
use App\Models\Resource as ResourceModel;
use App\Services\ImageService;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Filament\Notifications\Notification;

class CreateActivityCategory extends CreateRecord
{
    protected static string $resource = ActivityCategoryResource::class;
    
    protected ?string $savedImageName = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Capturar el nombre de la imagen antes de crear
        $this->savedImageName = $data['image_name'] ?? null;
        
        // El user_id y el order ya se asignan automáticamente en el modelo
        return $data;
    }

    protected function afterCreate(): void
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
                ->warning()
                ->title('Categoría creada sin imagen')
                ->body('La categoría se creó pero hubo un error al procesar la imagen.')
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
            ->title('Categoría creada')
            ->body('La categoría y su imagen se han procesado correctamente.')
            ->send();
    }

    protected function getFormActions(): array
    {
        return [
            // Botón para guardar como borrador
            Actions\Action::make('save_draft')
                ->label('Guardar como Borrador')
                ->icon('heroicon-o-document')
                ->color('gray')
                ->action(function () {
                    $this->data['status'] = 'borrador';
                    $this->create();
                }),

            // Botón para proponer para revisión
            Actions\Action::make('propose')
                ->label('Proponer para Revisión')
                ->icon('heroicon-o-paper-airplane')
                ->color('warning')
                ->action(function () {
                    $this->data['status'] = 'pendiente';
                    $this->create();
                }),

            // Botón para publicar directamente
            Actions\Action::make('publish')
                ->label('Publicar')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->action(function () {
                    $this->data['status'] = 'publicado';
                    $this->create();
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
