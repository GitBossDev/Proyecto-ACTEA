<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return view('welcome');
});

/**
 * Proxy simple para servir archivos de MinIO
 * Fallback a storage local si MinIO no está disponible
 */
Route::get('/minio-proxy/{path}', function (string $path) {
    try {
        $path = urldecode($path);
        
        // Intentar MinIO primero
        try {
            if (Storage::disk('minio')->exists($path)) {
                $contents = Storage::disk('minio')->get($path);
                $mimeType = Storage::disk('minio')->mimeType($path) ?? 'application/octet-stream';
                
                return response($contents)
                    ->header('Content-Type', $mimeType)
                    ->header('Cache-Control', 'public, max-age=31536000')
                    ->header('Access-Control-Allow-Origin', '*');
            }
        } catch (\Exception $e) {
            // MinIO no disponible, continuar con fallback
        }
        
        // Fallback a storage local
        if (Storage::disk('public')->exists($path)) {
            $contents = Storage::disk('public')->get($path);
            $mimeType = Storage::disk('public')->mimeType($path) ?? 'application/octet-stream';
            
            return response($contents)
                ->header('Content-Type', $mimeType)
                ->header('Cache-Control', 'public, max-age=31536000')
                ->header('X-Storage-Fallback', 'local');
        }
        
        abort(404, 'Archivo no encontrado');
            
    } catch (\Exception $e) {
        \Log::error('[MINIO-PROXY] Error: ' . $e->getMessage());
        abort(500, 'Error al obtener archivo');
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
