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
     * - Optimizar calidad
     * 
     * @param UploadedFile $file Archivo de imagen subido
     * @param string $folder Carpeta donde guardar (dentro de storage/app/public)
     * @return string Ruta del archivo guardado (relativa a storage/app/public)
     */
    public function processAndStore(UploadedFile $file, string $folder = 'news/images'): string
    {
        // Generar nombre anónimo único
        $filename = $this->generateAnonymousFilename() . '.jpg';
        
        // Leer la imagen original
        $image = $this->imageManager->read($file->getPathname());
        
        // Redimensionar manteniendo proporción (max 1920x1080 para web)
        // Si la imagen es más pequeña, no la agranda
        $image->scale(width: 1920, height: 1080);
        
        // Convertir a JPG con calidad 85% (balance entre calidad y tamaño)
        $encodedImage = $image->toJpeg(quality: 85);
        
        // Guardar en storage/app/public/{$folder}/{$filename}
        $path = "{$folder}/{$filename}";
        Storage::disk('public')->put($path, (string) $encodedImage);
        
        return $path;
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

        return Storage::disk('public')->delete($path);
    }

    /**
     * Generar nombre de archivo anónimo único
     * Formato: {timestamp}_{random_string}
     * 
     * @return string
     */
    protected function generateAnonymousFilename(): string
    {
        return time() . '_' . Str::random(16);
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
