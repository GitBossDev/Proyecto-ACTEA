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
 */
Route::get('/minio-proxy/{path}', function (string $path) {
    try {
        // Decodificar el path
        $path = urldecode($path);
        
        // Verificar que el archivo existe
        if (!Storage::disk('minio')->exists($path)) {
            abort(404, 'Archivo no encontrado');
        }
        
        // Obtener el contenido del archivo
        $contents = Storage::disk('minio')->get($path);
        
        // Determinar el tipo MIME
        $mimeType = Storage::disk('minio')->mimeType($path);
        
        // Retornar el archivo con headers apropiados
        return response($contents)
            ->header('Content-Type', $mimeType)
            ->header('Cache-Control', 'public, max-age=31536000')
            ->header('Access-Control-Allow-Origin', '*');
            
    } catch (\Exception $e) {
        \Log::error('Error sirviendo archivo de MinIO', [
            'path' => $path,
            'error' => $e->getMessage(),
        ]);
        abort(500, 'Error al obtener archivo');
    }
})->where('path', '.*')->name('minio.proxy');
