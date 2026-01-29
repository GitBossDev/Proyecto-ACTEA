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
     * @param string $folder Carpeta donde guardar
     * @return array ['path' => ruta_archivo, 'original_name' => nombre_original]
     */
    public function store(UploadedFile $file, string $folder = 'news/pdfs'): array
    {
        // Generar nombre anónimo único
        $filename = $this->generateAnonymousFilename() . '.pdf';
        
        // Guardar archivo
        $path = $file->storeAs($folder, $filename, 'public');
        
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

        return Storage::disk('public')->delete($path);
    }

    /**
     * Generar nombre de archivo anónimo único
     * 
     * @return string
     */
    protected function generateAnonymousFilename(): string
    {
        return time() . '_' . Str::random(16);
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
