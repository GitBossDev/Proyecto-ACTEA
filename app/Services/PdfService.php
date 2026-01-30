<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PdfService
{
    /**
     * Guardar PDF con nombre anonimizado
     * 
     * @param UploadedFile $file Archivo PDF subido
     * @param string $folder Carpeta donde guardar en MinIO
     * @return array ['path' => ruta_archivo, 'original_name' => nombre_original]
     */
    public function store(UploadedFile $file, string $folder = 'news/pdfs'): array
    {
        // Generar nombre anónimo único usando ULID
        $filename = Str::ulid()->toBase32() . '.pdf';
        
        // Construir ruta completa
        $path = "{$folder}/{$filename}";
        
        // Guardar archivo en MinIO
        Storage::disk('minio')->put($path, $file->get(), 'public');
        
        return [
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
        ];
    }

    /**
     * Eliminar PDF del storage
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
     * Obtener URL pública del PDF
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
     * Validar que el archivo sea un PDF válido
     * 
     * @param UploadedFile $file
     * @return bool
     */
    public function isValidPdf(UploadedFile $file): bool
    {
        $maxSize = 10 * 1024 * 1024; // 10MB en bytes

        return $file->getMimeType() === 'application/pdf' 
            && $file->getSize() <= $maxSize;
    }
}
