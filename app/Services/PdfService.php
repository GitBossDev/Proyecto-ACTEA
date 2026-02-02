<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PdfService
{
    protected MinioService $minioService;

    public function __construct(MinioService $minioService)
    {
        $this->minioService = $minioService;
    }
    /**
     * Guardar PDF con nombre anonimizado
     * 
     * @param UploadedFile $file Archivo PDF subido
     * @param string $folder Carpeta donde guardar en MinIO
     * @return array ['path' => ruta_archivo, 'original_name' => nombre_original]
     * @throws \RuntimeException Si hay error al guardar
     */
    public function store(UploadedFile $file, string $folder = 'news/pdfs'): array
    {
        try {
            \Illuminate\Support\Facades\Log::channel('uploads')->info('📄 [PdfService] INICIO store', [
                'filename' => $file->getClientOriginalName(),
                'size' => $file->getSize() . ' bytes (' . round($file->getSize() / 1024 / 1024, 2) . ' MB)',
                'mime' => $file->getMimeType(),
                'folder' => $folder,
                'memory' => memory_get_usage(true) / 1024 / 1024 . ' MB',
            ]);
            
            // Validar que el archivo sea un PDF válido
            \Illuminate\Support\Facades\Log::channel('uploads')->debug('🔍 Validando PDF');
            if (!$this->isValidPdf($file)) {
                throw new \RuntimeException('El archivo no es un PDF válido o excede el tamaño máximo');
            }
            \Illuminate\Support\Facades\Log::channel('uploads')->info('✅ PDF válido');
            
            // Verificar conexión con MinIO ANTES de procesar
            \Illuminate\Support\Facades\Log::channel('uploads')->debug('🔍 Verificando disponibilidad de MinIO');
            $minioAvailable = $this->minioService->isAvailable();
            
            if (!$minioAvailable) {
                \Illuminate\Support\Facades\Log::channel('uploads')->warning('⚠️ MinIO no disponible - usando storage local', [
                    'disk' => 'public',
                    'endpoint' => config('services.minio.endpoint'),
                ]);
                // Continuamos con storage local en lugar de lanzar excepción
            } else {
                \Illuminate\Support\Facades\Log::channel('uploads')->info('✅ MinIO disponible');
            }
            
            // Generar nombre anónimo único usando ULID
            $filename = Str::ulid()->toBase32() . '.pdf';
            
            \Illuminate\Support\Facades\Log::channel('uploads')->info('🔧 Nombre generado', [
                'filename' => $filename,
            ]);
            
            // Construir ruta completa
            $path = "{$folder}/{$filename}";
            
            // Seleccionar disk según disponibilidad de MinIO
            $disk = $minioAvailable ? 'minio' : 'public';
            
            \Illuminate\Support\Facades\Log::channel('uploads')->info('☁️  Guardando PDF', [
                'disk' => $disk,
                'path' => $path,
                'size' => $file->getSize(),
            ]);
            
            // Guardar archivo
            $putResult = Storage::disk($disk)->put($path, $file->get(), 'public');
            
            if (!$putResult) {
                throw new \RuntimeException("No se pudo guardar el PDF en {$disk}");
            }
            
            \Illuminate\Support\Facades\Log::channel('uploads')->info('🟢 [PdfService] FIN store - ÉXITO', [
                'path' => $path,
                'size' => $file->getSize(),
                'original_name' => $file->getClientOriginalName(),
                'result' => $putResult,
                'memory_peak' => memory_get_peak_usage(true) / 1024 / 1024 . ' MB',
            ]);
            
            return [
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
            ];
            
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::channel('uploads')->error('🔴 [PdfService] ERROR EN store', [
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

        // Construir URL manualmente para MinIO
        $bucket = config('filesystems.disks.minio.bucket', 'actea');
        $endpoint = config('filesystems.disks.minio.endpoint', 'http://minio:9000');
        
        return "{$endpoint}/{$bucket}/{$path}";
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
