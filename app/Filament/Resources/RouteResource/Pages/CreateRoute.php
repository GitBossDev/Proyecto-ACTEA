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
        $data['user_id'] = Auth::id();
        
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
                ->modalHeading('Publicar ruta')
                ->modalDescription('La ruta será publicada inmediatamente y visible para todos los usuarios.')
                ->modalSubmitActionLabel('Sí, publicar')
                ->action(function () {
                    // Validar datos básicos antes de crear
                    $this->validate([
                        'data.name' => 'required|string|max:255',
                        'data.description' => 'required|string',
                        'data.difficulty' => 'required|string',
                    ]);
                    
                    $this->data['status'] = 'publicado';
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
            // COPIANDO EXACTAMENTE LO QUE HACE NEWS RESOURCE
            $tempDisk = Storage::disk('minio-temp');
            
            // Buscar archivos más recientes (últimos 30 minutos)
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
            
            // Buscar imagen más reciente
            $recentImage = $allImages->first(function ($file) {
                return $file['age_seconds'] < 1800; // 30 minutos
            });
            
            if ($recentImage) {
                Log::info('[ROUTE CREATE] ✓ Imagen encontrada', ['path' => $recentImage['path']]);
                $this->processImageLikeNews($recentImage['path']);
            }
            
            // Buscar PDF más reciente
            $recentPdf = $allPdfs->first(function ($file) {
                return $file['age_seconds'] < 1800;
            });
            
            if ($recentPdf) {
                Log::info('[ROUTE CREATE] ✓ PDF encontrado', ['path' => $recentPdf['path']]);
                $this->processPdfLikeNews($recentPdf['path']);
            }
            
            Log::info('[ROUTE CREATE] PROCESAMIENTO COMPLETADO');
        } catch (\Exception $e) {
            Log::error('[ROUTE CREATE] ERROR', [
                'message' => $e->getMessage(),
                'route_id' => $this->record->id,
            ]);
        }
    }

    /**
     * Procesar imagen exactamente como NewsResource
     */
    protected function processImageLikeNews($imagePath): void
    {
        $tempDisk = Storage::disk('minio-temp');
        
        // Descargar a temporal local
        $tempLocalPath = sys_get_temp_dir() . '/' . uniqid() . '_' . basename($imagePath);
        file_put_contents($tempLocalPath, $tempDisk->get($imagePath));
        
        // Crear UploadedFile
        $uploadedFile = new \Illuminate\Http\UploadedFile(
            $tempLocalPath,
            basename($imagePath),
            $tempDisk->mimeType($imagePath),
            null,
            true
        );
        
        // USAR IMAGESERVICE EXACTAMENTE COMO NEWS
        $imageService = app(\App\Services\ImageService::class);
        $resource = $imageService->processAndStore($uploadedFile, 'routes/images', $this->record->user_id);
        
        // Vincular con ruta
        $this->record->resources()->attach($resource->id, ['type' => 'main']);
        
        // Limpiar temporales
        $tempDisk->delete($imagePath);
        @unlink($tempLocalPath);
        
        Log::info('[ROUTE CREATE] ✅ IMAGEN PROCESADA', ['resource_id' => $resource->id]);
    }

    /**
     * Procesar PDF simplemente
     */
    protected function processPdfLikeNews($pdfPath): void
    {
        $tempDisk = Storage::disk('minio-temp');
        
        // Crear Resource directamente
        $resource = \App\Models\Resource::create([
            'path' => 'routes/pdfs/' . basename($pdfPath),
            'filename' => basename($pdfPath),
            'size' => $tempDisk->size($pdfPath),
            'mime_type' => 'application/pdf',
            'type' => 'pdf',
            'uploaded_by' => $this->record->user_id,
        ]);
        
        // Mover archivo al destino final
        $finalDisk = Storage::disk('public');
        $finalDisk->put($resource->path, $tempDisk->get($pdfPath));
        
        // Vincular con ruta
        $this->record->resources()->attach($resource->id, ['type' => 'pdf']);
        
        // Limpiar temporal
        $tempDisk->delete($pdfPath);
        
        Log::info('[ROUTE CREATE] ✅ PDF PROCESADO', ['resource_id' => $resource->id]);
    }
}
