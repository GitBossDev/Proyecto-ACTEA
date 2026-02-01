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
        $path = urldecode($path);
        
        \Log::info('[MINIO-PROXY] Solicitando archivo', [
            'path' => $path,
            'raw_path' => request()->path(),
        ]);
        
        // Intentar primero con MinIO
        $disk = 'minio';
        $usedFallback = false;
        
        try {
            $minioDisk = Storage::disk('minio');
            $exists = $minioDisk->exists($path);
            
            \Log::info('[MINIO-PROXY] Verificación en MinIO', [
                'path' => $path,
                'exists' => $exists,
                'disk_config' => config('filesystems.disks.minio'),
            ]);
            
            if (!$exists) {
                // Listar archivos en el directorio para debug
                $directory = dirname($path);
                try {
                    $files = $minioDisk->files($directory);
                    \Log::info('[MINIO-PROXY] Archivos en directorio', [
                        'directory' => $directory,
                        'files' => $files,
                    ]);
                } catch (\Exception $listError) {
                    \Log::error('[MINIO-PROXY] Error listando directorio', [
                        'error' => $listError->getMessage(),
                    ]);
                }
                
                // Si MinIO no tiene el archivo, intentar con storage local
                $disk = 'public';
                $usedFallback = true;
                
                if (!Storage::disk('public')->exists($path)) {
                    \Log::error('[MINIO-PROXY] Archivo no encontrado en ningún storage', [
                        'path' => $path,
                    ]);
                    abort(404, 'Archivo no encontrado');
                }
            }
        } catch (\Exception $minioError) {
            // Si MinIO no está disponible, usar storage local
            \Log::warning('[MINIO-PROXY] MinIO no disponible, usando storage local', [
                'path' => $path,
                'error' => $minioError->getMessage(),
                'trace' => substr($minioError->getTraceAsString(), 0, 500),
            ]);
            
            $disk = 'public';
            $usedFallback = true;
            
            if (!Storage::disk('public')->exists($path)) {
                abort(404, 'Archivo no encontrado en ningún storage');
            }
        }
        
        \Log::info('[MINIO-PROXY] Obteniendo contenido', [
            'disk' => $disk,
            'path' => $path,
        ]);
        
        // Obtener el contenido del archivo
        $contents = Storage::disk($disk)->get($path);
        
        // Determinar el tipo MIME
        $mimeType = Storage::disk($disk)->mimeType($path) ?? 'application/octet-stream';
        
        \Log::info('[MINIO-PROXY] Archivo servido correctamente', [
            'path' => $path,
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
 * Debug: Test directo de MinIO
 */
Route::get('/debug-minio-direct/{path}', function (string $path) {
    $path = urldecode($path);
    
    try {
        $disk = Storage::disk('minio');
        
        $result = [
            'path' => $path,
            'config' => config('filesystems.disks.minio'),
            'exists' => $disk->exists($path),
            'size' => $disk->exists($path) ? $disk->size($path) : null,
            'mime' => $disk->exists($path) ? $disk->mimeType($path) : null,
            'url' => $disk->exists($path) ? $disk->url($path) : null,
        ];
        
        // Intentar listar directorio
        $directory = dirname($path);
        try {
            $result['directory_files'] = $disk->files($directory);
        } catch (\Exception $e) {
            $result['directory_error'] = $e->getMessage();
        }
        
        // Intentar obtener contenido
        if ($disk->exists($path)) {
            try {
                $contents = $disk->get($path);
                $result['content_length'] = strlen($contents);
                $result['content_sample'] = substr($contents, 0, 100);
            } catch (\Exception $e) {
                $result['content_error'] = $e->getMessage();
            }
        }
        
        return response()->json($result, 200, [], JSON_PRETTY_PRINT);
    } catch (\Exception $e) {
        return response()->json([
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => explode("\n", $e->getTraceAsString()),
        ], 500, [], JSON_PRETTY_PRINT);
    }
})->where('path', '.*')->name('debug.minio.direct');
