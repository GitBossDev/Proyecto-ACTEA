<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return view('welcome');
});

/**
 * Proxy para servir archivos de MinIO
 * Permite acceder a archivos de MinIO a través de la aplicación Laravel
 * Útil cuando MinIO no es accesible públicamente
 * 
 * Si MinIO no está disponible, intenta servir desde storage local como fallback
 */
Route::get('/minio-proxy/{path}', function (string $path) {
    try {
        // Decodificar el path
        $decodedPath = urldecode($path);
        
        \Log::info('[MINIO-PROXY] Solicitando archivo', [
            'raw_path' => $path,
            'decoded_path' => $decodedPath,
            'request_url' => request()->fullUrl(),
        ]);
        
        // Intentar primero con MinIO
        $disk = 'minio';
        $usedFallback = false;
        
        try {
            $minioDisk = Storage::disk('minio');
            
            // Probar ambas versiones del path (encoded y decoded)
            $exists = $minioDisk->exists($decodedPath);
            $existsOriginal = $minioDisk->exists($path);
            
            \Log::info('[MINIO-PROXY] Verificación en MinIO', [
                'decoded_path' => $decodedPath,
                'exists_decoded' => $exists,
                'original_path' => $path,
                'exists_original' => $existsOriginal,
                'disk_config' => [
                    'endpoint' => config('filesystems.disks.minio.endpoint'),
                    'bucket' => config('filesystems.disks.minio.bucket'),
                ],
            ]);
            
            // Usar el path que existe
            $finalPath = $exists ? $decodedPath : ($existsOriginal ? $path : $decodedPath);
            
            if (!$exists && !$existsOriginal) {
                // Listar archivos en el directorio para debug
                $directory = dirname($decodedPath);
                try {
                    $files = $minioDisk->files($directory);
                    \Log::info('[MINIO-PROXY] Archivos en directorio', [
                        'directory' => $directory,
                        'files' => $files,
                        'count' => count($files),
                    ]);
                } catch (\Exception $listError) {
                    \Log::error('[MINIO-PROXY] Error listando directorio', [
                        'directory' => $directory,
                        'error' => $listError->getMessage(),
                    ]);
                }
                
                // Si MinIO no tiene el archivo, intentar con storage local
                $disk = 'public';
                $usedFallback = true;
                
                if (!Storage::disk('public')->exists($decodedPath)) {
                    \Log::error('[MINIO-PROXY] Archivo no encontrado en ningún storage', [
                        'decoded_path' => $decodedPath,
                        'original_path' => $path,
                    ]);
                    abort(404, 'Archivo no encontrado');
                }
                
                $finalPath = $decodedPath;
            }
        } catch (\Exception $minioError) {
            // Si MinIO no está disponible, usar storage local
            \Log::warning('[MINIO-PROXY] MinIO no disponible, usando storage local', [
                'decoded_path' => $decodedPath,
                'error' => $minioError->getMessage(),
                'trace' => substr($minioError->getTraceAsString(), 0, 500),
            ]);
            
            $disk = 'public';
            $usedFallback = true;
            $finalPath = $decodedPath;
            
            if (!Storage::disk('public')->exists($decodedPath)) {
                abort(404, 'Archivo no encontrado en ningún storage');
            }
        }
        
        \Log::info('[MINIO-PROXY] Obteniendo contenido', [
            'disk' => $disk,
            'final_path' => $finalPath,
        ]);
        
        // Obtener el contenido del archivo
        $contents = Storage::disk($disk)->get($finalPath);
        
        // Determinar el tipo MIME
        $mimeType = Storage::disk($disk)->mimeType($finalPath) ?? 'application/octet-stream';
        
        \Log::info('[MINIO-PROXY] Archivo servido correctamente', [
            'path' => $finalPath,
            'disk' => $disk,
            'mime' => $mimeType,
            'size' => strlen($contents),
        ]);
        
        // Agregar header indicando si se usó fallback
        $response = response($contents)
            ->header('Content-Type', $mimeType)
            ->header('Cache-Control', 'public, max-age=31536000')
            ->header('Access-Control-Allow-Origin', '*');
            
        if ($usedFallback) {
            $response->header('X-Storage-Fallback', 'local');
        }
        
        return $response;
            
    } catch (\Exception $e) {
        \Log::error('[MINIO-PROXY] Error sirviendo archivo', [
            'path' => $path ?? 'unknown',
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => substr($e->getTraceAsString(), 0, 500),
        ]);
        abort(500, 'Error al obtener archivo: ' . $e->getMessage());
    }
})->where('path', '.*')->name('minio.proxy');

/**
 * Debug: Upload Flow - Página completa de debug del flujo de uploads
 */
Route::get('/debug-upload-flow', [App\Http\Controllers\DebugUploadController::class, 'debugFlow'])
    ->name('debug.upload.flow');

/**
 * Debug: Simular upload completo
 */
Route::post('/debug-upload-simulate', [App\Http\Controllers\DebugUploadController::class, 'simulateUpload'])
    ->name('debug.upload.simulate');

/**
 * Debug: Ver logs recientes de Laravel en tiempo real
 */
Route::get('/debug-logs-recent', function () {
    $logPath = storage_path('logs/laravel.log');
    
    if (!file_exists($logPath)) {
        return response('Log file not found', 404);
    }
    
    $lines = file($logPath);
    $recentLines = array_slice($lines, -200); // Últimas 200 líneas
    
    return response('<pre>' . implode('', $recentLines) . '</pre>')
        ->header('Content-Type', 'text/html; charset=utf-8');
})->name('debug.logs.recent');

/**
 * Debug: Test directo de MinIO - DEBE IR ANTES DE minio-proxy para no conflictuar
 */
Route::get('/debug-minio-test', function () {
    $testPath = 'news/images/01KGDM1DKHV2NPK4F2J14W3JK3.jpg';
    
    try {
        $disk = Storage::disk('minio');
        $config = config('filesystems.disks.minio');
        
        $result = [
            'test_path' => $testPath,
            'config' => [
                'driver' => $config['driver'],
                'endpoint' => $config['endpoint'],
                'bucket' => $config['bucket'],
                'region' => $config['region'],
                'use_path_style_endpoint' => $config['use_path_style_endpoint'] ?? null,
            ],
            'exists' => false,
            'directory_listing' => [],
        ];
        
        // Test exists
        try {
            $result['exists'] = $disk->exists($testPath);
            $result['exists_raw'] = $disk->exists($testPath) ? 'true' : 'false';
        } catch (\Exception $e) {
            $result['exists_error'] = $e->getMessage();
        }
        
        // Listar directorio
        try {
            $result['directory_listing'] = $disk->files('news/images');
        } catch (\Exception $e) {
            $result['directory_error'] = $e->getMessage();
        }
        
        // Si existe, obtener info
        if ($result['exists']) {
            try {
                $result['size'] = $disk->size($testPath);
                $result['mime'] = $disk->mimeType($testPath);
                $result['url'] = $disk->url($testPath);
                
                $contents = $disk->get($testPath);
                $result['content_length'] = strlen($contents);
                $result['content_first_100_bytes'] = bin2hex(substr($contents, 0, 100));
            } catch (\Exception $e) {
                $result['content_error'] = $e->getMessage();
            }
        }
        
        return response()->json($result, 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    } catch (\Exception $e) {
        return response()->json([
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => array_slice(explode("\n", $e->getTraceAsString()), 0, 10),
        ], 500, [], JSON_PRETTY_PRINT);
    }
})->name('debug.minio.test');
