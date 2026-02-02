<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Resource;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use App\Helpers\DebugLogger;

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
            DebugLogger::image('[ImageService] INICIO processAndStore', [
                'filename' => $file->getClientOriginalName(),
                'size_mb' => round($file->getSize() / 1024 / 1024, 2),
                'mime' => $file->getMimeType(),
                'folder' => $folder,
                'user_id' => $userId,
                'memory_mb' => round(memory_get_usage(true) / 1024 / 1024, 2),
            ]);
            
            // Validar que el archivo sea una imagen
            DebugLogger::debug('Validando imagen');
            if (!$this->isValidImage($file)) {
                throw new \RuntimeException('El archivo no es una imagen válida o excede el tamaño máximo');
            }
            DebugLogger::success('Imagen válida');
            
            // Verificar conexión con MinIO ANTES de procesar
            // Patrón similar a TranslationService::isAvailable()
            DebugLogger::debug('Verificando disponibilidad de MinIO');
            $minioAvailable = $this->minioService->isAvailable();
            
            if (!$minioAvailable) {
                DebugLogger::warning('⚠️ MinIO no disponible - usando storage local', [
                    'disk' => 'public',
                    'endpoint' => config('services.minio.endpoint'),
                ]);
                // Continuamos con storage local en lugar de lanzar excepción
            } else {
                DebugLogger::success('MinIO disponible');
            }
            
            // Generar nombre anónimo único usando ULID
            $baseFilename = Str::ulid()->toBase32();
            $filename = $baseFilename . '.jpg';
            $previewFilename = $baseFilename . '_preview.jpg';
            
            Log::channel('uploads')->info('🔧 Nombres generados', [
                'base' => $baseFilename,
                'filename' => $filename,
                'preview' => $previewFilename,
            ]);
            
            Log::channel('uploads')->info('📖 Leyendo imagen con Intervention Image (GD Driver)', [
                'path' => $file->getPathname(),
            ]);
            
            // Leer la imagen original
            $image = $this->imageManager->read($file->getPathname());
            
            Log::channel('uploads')->info('✅ Imagen leída exitosamente', [
                'width' => $image->width(),
                'height' => $image->height(),
            ]);
            
            Log::channel('uploads')->info('🔄 Redimensionando imagen (max 1920x1080)');
            
            // Imagen optimizada: Redimensionar manteniendo proporción (max 1920x1080)
            $optimizedImage = clone $image;
            $optimizedImage->scale(width: 1920, height: 1080);
            $encodedOptimized = $optimizedImage->toJpeg(quality: 85);
            
            Log::channel('uploads')->info('✅ Imagen optimizada', [
                'width' => $optimizedImage->width(),
                'height' => $optimizedImage->height(),
                'size_bytes' => strlen((string) $encodedOptimized),
                'size_mb' => round(strlen((string) $encodedOptimized) / 1024 / 1024, 2),
            ]);
            
            Log::channel('uploads')->info('🔄 Generando preview (500px)');
            
            // Imagen preview: Redimensionar a 500px de ancho manteniendo proporción
            $previewImage = clone $image;
            $previewImage->scale(width: 500);
            $encodedPreview = $previewImage->toJpeg(quality: 80);
            
            Log::channel('uploads')->info('✅ Preview generado', [
                'width' => $previewImage->width(),
                'height' => $previewImage->height(),
                'size_bytes' => strlen((string) $encodedPreview),
            ]);
            
            Log::channel('uploads')->info('☁️  Guardando imagen optimizada', [
                'disk' => $minioAvailable ? 'minio' : 'public (fallback)',
                'folder' => $folder,
                'filename' => $filename,
                'full_path' => "{$folder}/{$filename}",
                'size' => strlen((string) $encodedOptimized),
            ]);
            
            // Seleccionar disk según disponibilidad de MinIO
            $disk = $minioAvailable ? 'minio' : 'public';
            
            // Guardar imagen optimizada
            $path = "{$folder}/{$filename}";
            $putResult = Storage::disk($disk)->put($path, (string) $encodedOptimized, 'public');
            
            if (!$putResult) {
                throw new \RuntimeException("No se pudo guardar la imagen en {$disk}");
            }
            
            Log::channel('uploads')->info('✅ Imagen guardada', [
                'path' => $path,
                'disk' => $disk,
                'result' => $putResult,
            ]);
            
            Log::channel('uploads')->info('☁️  Guardando preview');
            
            // Guardar imagen preview
            $previewPath = "{$folder}/{$previewFilename}";
            $putPreviewResult = Storage::disk($disk)->put($previewPath, (string) $encodedPreview, 'public');
            
            if (!$putPreviewResult) {
                Log::channel('uploads')->error('❌ Error guardando preview, eliminando imagen principal');
                // Eliminar la imagen principal si el preview falla
                Storage::disk($disk)->delete($path);
                throw new \RuntimeException("No se pudo guardar el preview en {$disk}");
            }
            
            Log::channel('uploads')->info('✅ Preview guardado', [
                'preview_path' => $previewPath,
                'disk' => $disk,
            ]);
            
            Log::channel('uploads')->info('💾 Creando registro en base de datos');
            
            // Crear registro en la tabla resources
            $resource = Resource::create([
                'type' => 'image',
                'path' => $path,
                'filename' => $file->getClientOriginalName(),
                'mime_type' => 'image/jpeg', // Siempre JPG después del procesamiento
                'size' => strlen((string) $encodedOptimized),
                'user_id' => $userId ?? Auth::id(),
            ]);
            
            Log::channel('uploads')->info('🟢 [ImageService] FIN processAndStore - ÉXITO', [
                'resource_id' => $resource->id,
                'path' => $path,
                'preview_path' => $previewPath,
                'url' => $resource->url,
                'memory_peak' => memory_get_peak_usage(true) / 1024 / 1024 . ' MB',
            ]);
            
            return $resource;
            
        } catch (\Exception $e) {
            Log::channel('uploads')->error('🔴 [ImageService] ERROR EN processAndStore', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'input_file' => $file->getClientOriginalName() ?? 'unknown',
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

        // Construir URL manualmente para MinIO
        $bucket = config('filesystems.disks.minio.bucket', 'actea');
        $endpoint = config('filesystems.disks.minio.endpoint', 'http://minio:9000');
        
        return "{$endpoint}/{$bucket}/{$path}";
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
