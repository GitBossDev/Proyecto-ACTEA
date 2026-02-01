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
        
        // Intentar primero con MinIO
        $disk = 'minio';
        $usedFallback = false;
        
        try {
            if (!Storage::disk('minio')->exists($path)) {
                // Si MinIO no tiene el archivo, intentar con storage local
                $disk = 'public';
                $usedFallback = true;
                
                if (!Storage::disk('public')->exists($path)) {
                    abort(404, 'Archivo no encontrado');
                }
            }
        } catch (\Exception $minioError) {
            // Si MinIO no está disponible, usar storage local
            \Log::warning('MinIO no disponible en proxy, usando storage local', [
                'path' => $path,
                'error' => $minioError->getMessage(),
            ]);
            
            $disk = 'public';
            $usedFallback = true;
            
            if (!Storage::disk('public')->exists($path)) {
                abort(404, 'Archivo no encontrado en ningún storage');
            }
        }
        
        // Obtener el contenido del archivo
        $contents = Storage::disk($disk)->get($path);
        
        // Determinar el tipo MIME
        $mimeType = Storage::disk($disk)->mimeType($path) ?? 'application/octet-stream';
        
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
        \Log::error('Error sirviendo archivo', [
            'path' => $path,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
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
