<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Resource;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class ImageService
{
    protected ImageManager $imageManager;
    protected MinioService $minioService;

    public function __construct(MinioService $minioService)
    {
        // Usar el driver GD (viene incluido en PHP)
        $this->imageManager = new ImageManager(new Driver());
        $this->minioService = $minioService;
    }

    /**
     * Procesar y guardar imagen con las siguientes transformaciones:
     * - Anonimizar nombre del archivo
     * - Convertir a JPG
     * - Redimensionar para web (max 1920x1080)
     * - Generar versión preview (500px ancho)
     * - Optimizar calidad
     * - Crear registro en la tabla resources
     * 
     * @param UploadedFile $file Archivo de imagen subido
     * @param string $folder Carpeta donde guardar (dentro de MinIO bucket)
     * @param int|null $userId ID del usuario que sube la imagen
     * @return Resource Registro del recurso creado
     */
    public function processAndStore(UploadedFile $file, string $folder = 'news/images', ?int $userId = null): Resource
    {
        try {
            Log::info('ImageService: Iniciando procesamiento', [
                'filename' => $file->getClientOriginalName(),
                'size' => $file->getSize(),
                'mime' => $file->getMimeType(),
                'folder' => $folder,
            ]);
            
            // Validar que el archivo sea una imagen
            if (!$this->isValidImage($file)) {
                throw new \RuntimeException('El archivo no es una imagen válida o excede el tamaño máximo');
            }
            
            // Verificar conexión con MinIO ANTES de procesar
            // Patrón similar a TranslationService::isAvailable()
            if (!$this->minioService->isAvailable()) {
                throw new \RuntimeException(
                    'MinIO no está disponible. Verifica que el servicio esté corriendo. ' .
                    'Endpoint: ' . config('services.minio.endpoint')
                );
            }
            
            // Generar nombre anónimo único usando ULID
            $baseFilename = Str::ulid()->toBase32();
            $filename = $baseFilename . '.jpg';
            $previewFilename = $baseFilename . '_preview.jpg';
            
            Log::info('ImageService: Leyendo imagen con GD');
            
            // Leer la imagen original
            $image = $this->imageManager->read($file->getPathname());
            
            Log::info('ImageService: Redimensionando imagen');
            
            // Imagen optimizada: Redimensionar manteniendo proporción (max 1920x1080)
            $optimizedImage = clone $image;
            $optimizedImage->scale(width: 1920, height: 1080);
            $encodedOptimized = $optimizedImage->toJpeg(quality: 85);
            
            // Imagen preview: Redimensionar a 500px de ancho manteniendo proporción
            $previewImage = clone $image;
            $previewImage->scale(width: 500);
            $encodedPreview = $previewImage->toJpeg(quality: 80);
            
            Log::info('ImageService: Guardando en MinIO', [
                'folder' => $folder,
                'filename' => $filename,
                'size' => strlen((string) $encodedOptimized),
            ]);
            
            // Guardar imagen optimizada en MinIO
            $path = "{$folder}/{$filename}";
            $putResult = Storage::disk('minio')->put($path, (string) $encodedOptimized, 'public');
            
            if (!$putResult) {
                throw new \RuntimeException('No se pudo guardar la imagen en MinIO');
            }
            
            Log::info('ImageService: Guardando preview en MinIO');
            
            // Guardar imagen preview en MinIO
            $previewPath = "{$folder}/{$previewFilename}";
            $putPreviewResult = Storage::disk('minio')->put($previewPath, (string) $encodedPreview, 'public');
            
            if (!$putPreviewResult) {
                // Eliminar la imagen principal si el preview falla
                Storage::disk('minio')->delete($path);
                throw new \RuntimeException('No se pudo guardar el preview en MinIO');
            }
            
            Log::info('ImageService: Creando registro en base de datos');
            
            // Crear registro en la tabla resources
            $resource = Resource::create([
                'type' => 'image',
                'path' => $path,
                'filename' => $file->getClientOriginalName(),
                'mime_type' => 'image/jpeg', // Siempre JPG después del procesamiento
                'size' => strlen((string) $encodedOptimized),
                'user_id' => $userId ?? auth()->id(),
            ]);
            
            Log::info('ImageService: Procesamiento completado exitosamente', [
                'resource_id' => $resource->id,
                'path' => $path,
                'url' => $resource->url,
            ]);
            
            return $resource;
            
        } catch (\Exception $e) {
            Log::error('ImageService: Error en processAndStore', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Eliminar imagen del storage y su preview
     * También elimina el registro del recurso si se proporciona
     * 
     * @param string|null $path Ruta del archivo a eliminar
     * @param Resource|null $resource Recurso a eliminar de la BD
     * @return bool
     */
    public function delete(?string $path, ?Resource $resource = null): bool
    {
        if (!$path) {
            return false;
        }

        // Eliminar archivo optimizado
        $deleted = Storage::disk('minio')->delete($path);
        
        // Eliminar archivo preview
        $pathInfo = pathinfo($path);
        $previewPath = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '_preview.' . $pathInfo['extension'];
        Storage::disk('minio')->delete($previewPath);
        
        // Eliminar registro de la BD si se proporciona
        if ($resource) {
            $resource->delete();
        }

        return $deleted;
    }

    /**
     * Obtener URL pública de la imagen
     * 
     * @param string|null $path Ruta del archivo en MinIO
     * @return string|null URL completa del archivo
     */
    public function getUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        return Storage::disk('minio')->url($path);
    }

    /**
     * Validar que el archivo sea una imagen válida
     * 
     * @param UploadedFile $file
     * @return bool
     */
    public function isValidImage(UploadedFile $file): bool
    {
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/heic'];
        $maxSize = 5 * 1024 * 1024; // 5MB en bytes

        return in_array($file->getMimeType(), $allowedMimes) 
            && $file->getSize() <= $maxSize;
    }
}
