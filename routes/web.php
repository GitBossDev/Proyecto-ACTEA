<?php

use App\Http\Controllers\RutaController;
use App\Http\Controllers\RouteViewController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\HomeController;

Route::get('/', [HomeController::class, 'index'])->name('home');

// Incrementar visita de ruta (una vez por sesión). Respuesta JSON solo para consumo técnico.
Route::post('/rutas/{slug}/view', [RouteViewController::class, 'incrementarVisitas'])->name('rutas.view');

Route::get('/novedades', function () {
    return view('pages.novedades');
});

// Página de detalle de noticia por slug
Route::get('/novedades/{slug}', function (string $slug) {
    return view('pages.noticia', ['slug' => $slug]);
})->name('novedades.show');

// Página listado de actividades (todas las categorías)
Route::get('/actividades', function () {
    return view('pages.actividades');
})->name('actividades.index');

// Página listado de actividades filtradas por categoría
Route::get('/actividades/{category}', function (string $category) {
    return view('pages.actividades', ['category' => $category]);
})->name('actividades.category');

// Página detalle de actividad por categoría y slug
Route::get('/actividades/{category}/{slug}', function (string $category, string $slug) {
    return view('pages.actividad', ['category' => $category, 'slug' => $slug]);
})->name('actividades.show');

Route::get('/informacion', function () {
    return view('pages.informacion');
});

Route::get('/destinos', function () {
    return view('pages.destinos');
});

// Página detalle de un destino (punto de interés) por slug. El contenido se carga por JavaScript (destino-detail.js).
Route::get('/destinos/{slug}', function (string $slug) {
    return view('pages.destinos-detalle', ['slug' => $slug]);
})->name('destinos.show');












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

Route::get('/rutas', [RutaController::class, 'index'])->name('rutas.index');
Route::get('/rutas/{slug}', [RutaController::class, 'show'])->name('rutas.show');

// ========== English version: same structure under /en, views in pages.en.* ==========
Route::prefix('en')->group(function () {
    Route::get('/', function () {
        $noticiasRecientes = \App\Models\News::published()->recent()->with(['resources'])->limit(3)->get();
        return view('pages.en.inicio', compact('noticiasRecientes'));
    })->name('en.home');
    Route::post('/rutas/{slug}/view', [RouteViewController::class, 'incrementarVisitas'])->name('en.rutas.view');
    Route::get('/novedades', function () {
        return view('pages.en.novedades');
    })->name('en.novedades.index');
    Route::get('/novedades/{slug}', function (string $slug) {
        return view('pages.en.noticia', ['slug' => $slug]);
    })->name('en.novedades.show');
    Route::get('/actividades', function () {
        return view('pages.en.actividades');
    })->name('en.actividades.index');
    Route::get('/actividades/{category}', function (string $category) {
        return view('pages.en.actividades', ['category' => $category]);
    })->name('en.actividades.category');
    Route::get('/actividades/{category}/{slug}', function (string $category, string $slug) {
        return view('pages.en.actividad', ['category' => $category, 'slug' => $slug]);
    })->name('en.actividades.show');
    Route::get('/informacion', function () {
        return view('pages.en.informacion');
    })->name('en.informacion');
    Route::get('/destinos', function () {
        return view('pages.en.destinos');
    })->name('en.destinos.index');
    Route::get('/destinos/{slug}', function (string $slug) {
        return view('pages.en.destinos-detalle', ['slug' => $slug]);
    })->name('en.destinos.show');
    Route::get('/rutas', function () {
        return view('pages.en.rutas');
    })->name('en.rutas.index');
    Route::get('/rutas/{slug}', function (string $slug) {
        return view('pages.en.ruta-detalle', ['slug' => $slug]);
    })->name('en.rutas.show');
});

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
