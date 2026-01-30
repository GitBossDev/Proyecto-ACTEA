<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class ImageService
{
    protected ImageManager $imageManager;

    public function __construct()
    {
        // Usar el driver GD (viene incluido en PHP)
        $this->imageManager = new ImageManager(new Driver());
    }

    /**
     * Procesar y guardar imagen con las siguientes transformaciones:
     * - Anonimizar nombre del archivo
     * - Convertir a JPG
     * - Redimensionar para web (max 1920x1080)
     * - Generar versión preview (500px ancho)
     * - Optimizar calidad
     * 
     * @param UploadedFile $file Archivo de imagen subido
     * @param string $folder Carpeta donde guardar (dentro de MinIO bucket)
     * @return array ['path' => ruta_completa, 'preview_path' => ruta_preview]
     */
    public function processAndStore(UploadedFile $file, string $folder = 'news/images'): array
    {
        // Generar nombre anónimo único usando ULID
        $baseFilename = Str::ulid()->toBase32();
        $filename = $baseFilename . '.jpg';
        $previewFilename = $baseFilename . '_preview.jpg';
        
        // Leer la imagen original
        $image = $this->imageManager->read($file->getPathname());
        
        // Imagen optimizada: Redimensionar manteniendo proporción (max 1920x1080)
        $optimizedImage = clone $image;
        $optimizedImage->scale(width: 1920, height: 1080);
        $encodedOptimized = $optimizedImage->toJpeg(quality: 85);
        
        // Imagen preview: Redimensionar a 500px de ancho manteniendo proporción
        $previewImage = clone $image;
        $previewImage->scale(width: 500);
        $encodedPreview = $previewImage->toJpeg(quality: 80);
        
        // Guardar imagen optimizada en MinIO
        $path = "{$folder}/{$filename}";
        Storage::disk('minio')->put($path, (string) $encodedOptimized, 'public');
        
        // Guardar imagen preview en MinIO
        $previewPath = "{$folder}/{$previewFilename}";
        Storage::disk('minio')->put($previewPath, (string) $encodedPreview, 'public');
        
        return [
            'path' => $path,
            'preview_path' => $previewPath,
        ];
    }

    /**
     * Eliminar imagen del storage
     * 
     * @param string|null $path Ruta del archivo a eliminar
     * @return bool
     */
    public function delete(?string $path): bool
    {
        if (!$path) {
            return false;
        }

        return Storage::disk('minio')->delete($path);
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
