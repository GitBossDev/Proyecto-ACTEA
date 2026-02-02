<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class MinioService
{
    /**
     * Verificar si MinIO está disponible y accesible
     * 
     * Similar a TranslationService::isAvailable()
     * 
     * @return bool
     */
    public function isAvailable(): bool
    {
        try {
            Log::channel('uploads')->debug('🔍 [MinioService] Verificando disponibilidad', [
                'endpoint' => config('filesystems.disks.minio.endpoint'),
                'bucket' => config('filesystems.disks.minio.bucket'),
            ]);
            
            // Test 1: Intentar una escritura simple para verificar permisos
            $testFile = 'test-availability-' . time() . '.txt';
            $testContent = 'MinIO availability test';
            
            // Intentar escribir
            $writeResult = Storage::disk('minio')->put($testFile, $testContent);
            
            if (!$writeResult) {
                throw new \Exception('No se pudo escribir archivo de prueba');
            }
            
            // Intentar leer
            $readContent = Storage::disk('minio')->get($testFile);
            
            // Limpiar archivo de prueba
            Storage::disk('minio')->delete($testFile);
            
            // Verificar que el contenido coincida
            if ($readContent !== $testContent) {
                throw new \Exception('El contenido leído no coincide con el escrito');
            }
            
            Log::channel('uploads')->info('✅ [MinioService] Conexión verificada exitosamente', [
                'test_file' => $testFile,
                'write_read_ok' => true,
            ]);
            return true;
            
        } catch (\Exception $e) {
            Log::channel('uploads')->error('❌ [MinioService] Servicio NO DISPONIBLE', [
                'error' => $e->getMessage(),
                'endpoint' => config('filesystems.disks.minio.endpoint'),
                'bucket' => config('filesystems.disks.minio.bucket'),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return false;
        }
    }

    /**
     * Verificar si el bucket existe y es accesible
     * 
     * @param string|null $bucketName Nombre del bucket (null = usar default)
     * @return bool
     */
    public function bucketExists(?string $bucketName = null): bool
    {
        try {
            $bucket = $bucketName ?? config('filesystems.disks.minio.bucket');
            
            // Intentar verificar existencia
            $result = Storage::disk('minio')->exists('');
            
            if ($result) {
                Log::info('MinIO: Bucket verificado', ['bucket' => $bucket]);
            }
            
            return $result;
            
        } catch (\Exception $e) {
            Log::error('MinIO: Error verificando bucket', [
                'bucket' => $bucket ?? 'unknown',
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Obtener información de configuración de MinIO
     * 
     * @return array
     */
    public function getConfiguration(): array
    {
        return [
            'endpoint' => config('services.minio.endpoint'),
            'url' => config('services.minio.url'),
            'bucket' => config('services.minio.bucket'),
            'region' => config('services.minio.region'),
            'access_key' => config('services.minio.access_key'),
        ];
    }

    /**
     * Verificar conectividad completa con MinIO
     * Realiza varias comprobaciones:
     * - Conexión al endpoint
     * - Acceso al bucket
     * - Permisos de escritura
     * 
     * @return array ['success' => bool, 'checks' => array, 'message' => string]
     */
    public function healthCheck(): array
    {
        $checks = [];
        
        // 1. Verificar disponibilidad
        $checks['connection'] = $this->isAvailable();
        
        if (!$checks['connection']) {
            return [
                'success' => false,
                'checks' => $checks,
                'message' => 'No se puede conectar con MinIO en ' . config('services.minio.endpoint'),
            ];
        }
        
        // 2. Verificar bucket
        $checks['bucket'] = $this->bucketExists();
        
        if (!$checks['bucket']) {
            return [
                'success' => false,
                'checks' => $checks,
                'message' => 'El bucket no existe o no es accesible: ' . config('services.minio.bucket'),
            ];
        }
        
        // 3. Verificar permisos de escritura
        try {
            $testFile = '.healthcheck-' . time() . '.txt';
            $testContent = 'MinIO health check - ' . now()->toDateTimeString();
            
            Storage::disk('minio')->put($testFile, $testContent);
            $checks['write'] = true;
            
            // Verificar lectura
            $content = Storage::disk('minio')->get($testFile);
            $checks['read'] = ($content === $testContent);
            
            // Limpiar archivo de prueba
            Storage::disk('minio')->delete($testFile);
            $checks['delete'] = true;
            
        } catch (\Exception $e) {
            $checks['write'] = false;
            $checks['read'] = false;
            $checks['delete'] = false;
            
            return [
                'success' => false,
                'checks' => $checks,
                'message' => 'Error en operaciones de lectura/escritura: ' . $e->getMessage(),
            ];
        }
        
        return [
            'success' => true,
            'checks' => $checks,
            'message' => 'MinIO está funcionando correctamente',
        ];
    }

    /**
     * Obtener estadísticas del bucket (opcional, para debugging)
     * 
     * @return array|null
     */
    public function getBucketStats(): ?array
    {
        try {
            $files = Storage::disk('minio')->allFiles();
            $totalSize = 0;
            
            foreach ($files as $file) {
                $totalSize += Storage::disk('minio')->size($file);
            }
            
            return [
                'total_files' => count($files),
                'total_size' => $totalSize,
                'total_size_mb' => round($totalSize / 1024 / 1024, 2),
            ];
            
        } catch (\Exception $e) {
            Log::error('MinIO: Error obteniendo estadísticas', [
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }
}
