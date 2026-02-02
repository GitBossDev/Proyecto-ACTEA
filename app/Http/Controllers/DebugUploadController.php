<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Resource as ResourceModel;
use App\Models\News;

class DebugUploadController extends Controller
{
    /**
     * Página principal de debug del flujo de upload
     */
    public function debugFlow()
    {
        $results = [];
        
        // 1. Verificar configuración de filesystems
        $results['filesystems'] = $this->checkFilesystemConfig();
        
        // 2. Verificar conectividad con MinIO
        $results['minio_connection'] = $this->checkMinioConnection();
        
        // 3. Verificar disco minio-temp
        $results['minio_temp'] = $this->checkMinioTempDisk();
        
        // 4. Verificar archivos en minio-temp
        $results['temp_files'] = $this->listTempFiles();
        
        // 5. Verificar recursos en base de datos
        $results['database_resources'] = $this->checkDatabaseResources();
        
        // 6. Verificar archivos procesados en MinIO
        $results['processed_files'] = $this->listProcessedFiles();
        
        // 7. Verificar últimas noticias y sus recursos
        $results['recent_news'] = $this->checkRecentNews();
        
        // 8. Leer últimos logs de upload
        $results['upload_logs'] = $this->getUploadLogs();
        
        // 9. Verificar permisos y configuración
        $results['permissions'] = $this->checkPermissions();
        
        return view('debug.upload-flow', compact('results'));
    }
    
    /**
     * Verificar configuración de filesystems
     */
    private function checkFilesystemConfig(): array
    {
        $config = config('filesystems.disks');
        
        return [
            'status' => 'success',
            'minio_configured' => isset($config['minio']),
            'minio_temp_configured' => isset($config['minio-temp']),
            'minio_config' => [
                'endpoint' => $config['minio']['endpoint'] ?? 'N/A',
                'bucket' => $config['minio']['bucket'] ?? 'N/A',
                'region' => $config['minio']['region'] ?? 'N/A',
            ],
            'minio_temp_config' => [
                'root' => $config['minio-temp']['root'] ?? 'N/A',
                'endpoint' => $config['minio-temp']['endpoint'] ?? 'N/A',
            ],
        ];
    }
    
    /**
     * Verificar conectividad con MinIO
     */
    private function checkMinioConnection(): array
    {
        try {
            $disk = Storage::disk('minio');
            
            // Intentar escribir archivo de prueba
            $testFile = 'debug-test-' . time() . '.txt';
            $testContent = 'Test connection at ' . now();
            
            $disk->put($testFile, $testContent);
            $exists = $disk->exists($testFile);
            $content = $exists ? $disk->get($testFile) : null;
            $disk->delete($testFile);
            
            return [
                'status' => 'success',
                'write_test' => $exists,
                'read_test' => $content === $testContent,
                'message' => 'MinIO está funcionando correctamente',
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Error conectando a MinIO: ' . $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ];
        }
    }
    
    /**
     * Verificar disco minio-temp
     */
    private function checkMinioTempDisk(): array
    {
        try {
            $disk = Storage::disk('minio-temp');
            
            // Intentar escribir archivo de prueba en minio-temp
            $testFile = 'images/test-' . time() . '.txt';
            $testContent = 'Temp test at ' . now();
            
            $disk->put($testFile, $testContent);
            $exists = $disk->exists($testFile);
            $content = $exists ? $disk->get($testFile) : null;
            $size = $exists ? $disk->size($testFile) : 0;
            $disk->delete($testFile);
            
            return [
                'status' => 'success',
                'write_test' => $exists,
                'read_test' => $content === $testContent,
                'size_test' => $size > 0,
                'message' => 'minio-temp está funcionando correctamente',
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Error con disco minio-temp: ' . $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ];
        }
    }
    
    /**
     * Listar archivos en minio-temp
     */
    private function listTempFiles(): array
    {
        try {
            $disk = Storage::disk('minio-temp');
            
            // Listar en subcarpetas
            $imageFiles = $disk->allFiles('images');
            $pdfFiles = $disk->allFiles('pdfs');
            
            $imageDetails = [];
            foreach ($imageFiles as $file) {
                $imageDetails[] = [
                    'path' => $file,
                    'size' => $disk->size($file),
                    'last_modified' => $disk->lastModified($file),
                    'age_minutes' => round((time() - $disk->lastModified($file)) / 60, 2),
                ];
            }
            
            $pdfDetails = [];
            foreach ($pdfFiles as $file) {
                $pdfDetails[] = [
                    'path' => $file,
                    'size' => $disk->size($file),
                    'last_modified' => $disk->lastModified($file),
                    'age_minutes' => round((time() - $disk->lastModified($file)) / 60, 2),
                ];
            }
            
            return [
                'status' => 'success',
                'total_images' => count($imageFiles),
                'total_pdfs' => count($pdfFiles),
                'images' => $imageDetails,
                'pdfs' => $pdfDetails,
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Error listando archivos temporales: ' . $e->getMessage(),
            ];
        }
    }
    
    /**
     * Verificar recursos en base de datos
     */
    private function checkDatabaseResources(): array
    {
        try {
            $total = ResourceModel::count();
            $recent = ResourceModel::orderBy('created_at', 'desc')
                ->limit(10)
                ->get()
                ->map(function ($resource) {
                    return [
                        'id' => $resource->id,
                        'type' => $resource->type,
                        'path' => $resource->path,
                        'filename' => $resource->filename,
                        'size' => $resource->size,
                        'created_at' => $resource->created_at->format('Y-m-d H:i:s'),
                        'age_minutes' => $resource->created_at->diffInMinutes(now()),
                    ];
                });
            
            return [
                'status' => 'success',
                'total' => $total,
                'recent' => $recent,
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Error consultando recursos: ' . $e->getMessage(),
            ];
        }
    }
    
    /**
     * Listar archivos procesados en MinIO
     */
    private function listProcessedFiles(): array
    {
        try {
            $disk = Storage::disk('minio');
            
            $newsImages = $disk->allFiles('news/images');
            $newsPdfs = $disk->allFiles('news/pdfs');
            
            return [
                'status' => 'success',
                'total_images' => count($newsImages),
                'total_pdfs' => count($newsPdfs),
                'images' => array_slice($newsImages, 0, 20),
                'pdfs' => array_slice($newsPdfs, 0, 20),
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Error listando archivos procesados: ' . $e->getMessage(),
            ];
        }
    }
    
    /**
     * Verificar últimas noticias y sus recursos
     */
    private function checkRecentNews(): array
    {
        try {
            $news = News::with('resources')
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get()
                ->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'title' => $item->title,
                        'created_at' => $item->created_at->format('Y-m-d H:i:s'),
                        'resources_count' => $item->resources->count(),
                        'resources' => $item->resources->map(function ($resource) {
                            return [
                                'id' => $resource->id,
                                'type' => $resource->pivot->type ?? 'unknown',
                                'path' => $resource->path,
                                'filename' => $resource->filename,
                            ];
                        }),
                    ];
                });
            
            return [
                'status' => 'success',
                'news' => $news,
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Error consultando noticias: ' . $e->getMessage(),
            ];
        }
    }
    
    /**
     * Leer últimos logs de upload
     */
    private function getUploadLogs(): array
    {
        try {
            $logFiles = [
                'laravel' => storage_path('logs/laravel.log'),
                'uploads' => storage_path('logs/uploads.log'),
            ];
            
            $logs = [];
            
            foreach ($logFiles as $name => $path) {
                if (file_exists($path)) {
                    $lines = file($path);
                    $recentLines = array_slice($lines, -100); // Últimas 100 líneas
                    
                    // Filtrar líneas relacionadas con uploads
                    $uploadLines = array_filter($recentLines, function ($line) {
                        return stripos($line, '[CREATE]') !== false
                            || stripos($line, '[EDIT]') !== false
                            || stripos($line, '[LIVEWIRE]') !== false
                            || stripos($line, 'upload') !== false
                            || stripos($line, 'minio') !== false
                            || stripos($line, 'main_image') !== false
                            || stripos($line, 'pdf_file') !== false;
                    });
                    
                    $logs[$name] = [
                        'file' => $path,
                        'size' => filesize($path),
                        'modified' => date('Y-m-d H:i:s', filemtime($path)),
                        'lines' => array_values($uploadLines),
                    ];
                } else {
                    $logs[$name] = [
                        'status' => 'not_found',
                        'file' => $path,
                    ];
                }
            }
            
            return [
                'status' => 'success',
                'logs' => $logs,
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Error leyendo logs: ' . $e->getMessage(),
            ];
        }
    }
    
    /**
     * Verificar permisos y configuración
     */
    private function checkPermissions(): array
    {
        $checks = [];
        
        // Verificar storage/app/public
        $publicPath = storage_path('app/public');
        $checks['storage_public'] = [
            'path' => $publicPath,
            'exists' => is_dir($publicPath),
            'writable' => is_writable($publicPath),
        ];
        
        // Verificar storage/logs
        $logsPath = storage_path('logs');
        $checks['storage_logs'] = [
            'path' => $logsPath,
            'exists' => is_dir($logsPath),
            'writable' => is_writable($logsPath),
        ];
        
        // Verificar sys_get_temp_dir
        $tempDir = sys_get_temp_dir();
        $checks['system_temp'] = [
            'path' => $tempDir,
            'exists' => is_dir($tempDir),
            'writable' => is_writable($tempDir),
        ];
        
        // Verificar extensiones PHP necesarias
        $checks['php_extensions'] = [
            'gd' => extension_loaded('gd'),
            'imagick' => extension_loaded('imagick'),
            'fileinfo' => extension_loaded('fileinfo'),
        ];
        
        return [
            'status' => 'success',
            'checks' => $checks,
        ];
    }
    
    /**
     * Simular upload completo
     */
    public function simulateUpload(Request $request)
    {
        $log = [];
        
        try {
            // Paso 1: Verificar archivo
            if (!$request->hasFile('test_file')) {
                return response()->json([
                    'error' => 'No se recibió archivo',
                    'log' => $log,
                ]);
            }
            
            $file = $request->file('test_file');
            $log[] = '✓ Archivo recibido: ' . $file->getClientOriginalName() . ' (' . $file->getSize() . ' bytes)';
            
            // Paso 2: Guardar en minio-temp
            $tempDisk = Storage::disk('minio-temp');
            $filename = uniqid() . '_' . $file->getClientOriginalName();
            $path = 'images/' . $filename;
            
            $tempDisk->put($path, file_get_contents($file->getRealPath()));
            $log[] = '✓ Guardado en minio-temp: ' . $path;
            
            // Paso 3: Verificar que existe
            if ($tempDisk->exists($path)) {
                $log[] = '✓ Verificado en minio-temp: existe';
                $log[] = '  - Tamaño: ' . $tempDisk->size($path) . ' bytes';
                $log[] = '  - MIME: ' . $tempDisk->mimeType($path);
            } else {
                $log[] = '✗ ERROR: No se encuentra en minio-temp';
            }
            
            // Paso 4: Descargar a temporal local
            $tempLocalPath = sys_get_temp_dir() . '/' . $filename;
            file_put_contents($tempLocalPath, $tempDisk->get($path));
            $log[] = '✓ Descargado a temporal local: ' . $tempLocalPath;
            $log[] = '  - Tamaño: ' . filesize($tempLocalPath) . ' bytes';
            
            // Paso 5: Simular procesamiento
            $log[] = '✓ Simularía procesamiento con ImageService';
            $log[] = '  - Crear imagen optimizada (1920x1080)';
            $log[] = '  - Crear preview (500px)';
            
            // Paso 6: Simular guardado en MinIO final
            $finalPath = 'news/images/test/' . $filename;
            Storage::disk('minio')->put($finalPath, file_get_contents($tempLocalPath));
            $log[] = '✓ Guardado en MinIO final: ' . $finalPath;
            
            // Paso 7: Limpiar
            $tempDisk->delete($path);
            @unlink($tempLocalPath);
            $log[] = '✓ Archivos temporales eliminados';
            
            return response()->json([
                'success' => true,
                'log' => $log,
            ]);
            
        } catch (\Exception $e) {
            $log[] = '✗ ERROR: ' . $e->getMessage();
            $log[] = '  Archivo: ' . $e->getFile() . ':' . $e->getLine();
            
            return response()->json([
                'error' => $e->getMessage(),
                'log' => $log,
            ], 500);
        }
    }
}
