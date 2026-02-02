<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;

Route::get('/debug-minio', function () {
    $results = [];
    
    // 1. Configuración
    $results['config'] = [
        'endpoint' => config('filesystems.disks.minio.endpoint'),
        'bucket' => config('filesystems.disks.minio.bucket'),
        'key' => config('filesystems.disks.minio.key'),
        'region' => config('filesystems.disks.minio.region'),
        'url' => config('filesystems.disks.minio.url'),
    ];
    
    // 2. DNS Resolution
    $host = parse_url(config('filesystems.disks.minio.endpoint'), PHP_URL_HOST);
    $results['dns'] = [
        'host' => $host,
        'resolved_ip' => gethostbyname($host),
        'same_as_host' => gethostbyname($host) === $host,
    ];
    
    // 3. HTTP Connectivity
    try {
        $healthUrl = rtrim(config('filesystems.disks.minio.endpoint'), '/') . '/minio/health/live';
        $response = Http::timeout(5)->get($healthUrl);
        $results['http'] = [
            'url' => $healthUrl,
            'success' => $response->successful(),
            'status' => $response->status(),
        ];
    } catch (\Exception $e) {
        $results['http'] = [
            'error' => $e->getMessage(),
        ];
    }
    
    // 4. Storage Access
    try {
        $files = Storage::disk('minio')->files('news/images');
        $allFiles = Storage::disk('minio')->allFiles('news');
        $results['storage'] = [
            'success' => true,
            'news_images_count' => count($files),
            'total_news_files' => count($allFiles),
            'sample_files' => array_slice($allFiles, 0, 10),
            'directories' => Storage::disk('minio')->directories(''),
        ];
    } catch (\Exception $e) {
        $results['storage'] = [
            'success' => false,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
        ];
    }
    
    // 5. Write Test
    try {
        $testPath = 'test-' . time() . '.txt';
        $testContent = 'Test desde ' . gethostname() . ' - ' . now();
        
        $putResult = Storage::disk('minio')->put($testPath, $testContent);
        
        if ($putResult) {
            $readContent = Storage::disk('minio')->get($testPath);
            Storage::disk('minio')->delete($testPath);
            
            $results['write_test'] = [
                'success' => true,
                'file' => $testPath,
                'read_match' => $readContent === $testContent,
            ];
        } else {
            $results['write_test'] = [
                'success' => false,
                'error' => 'Put returned false',
            ];
        }
    } catch (\Exception $e) {
        $results['write_test'] = [
            'success' => false,
            'error' => $e->getMessage(),
            'trace' => substr($e->getTraceAsString(), 0, 500),
        ];
    }
    
    // 6. Container Info
    $results['container'] = [
        'hostname' => gethostname(),
        'ip' => gethostbyname(gethostname()),
    ];
    
    // Render as HTML
    $html = '<!DOCTYPE html>
<html>
<head>
    <title>MinIO Debug</title>
    <style>
        body { font-family: monospace; padding: 20px; background: #1e1e1e; color: #d4d4d4; }
        h1 { color: #4ec9b0; }
        h2 { color: #569cd6; margin-top: 30px; }
        pre { background: #252526; padding: 15px; border-radius: 5px; overflow-x: auto; }
        .success { color: #4ec9b0; }
        .error { color: #f48771; }
        .key { color: #9cdcfe; }
        .string { color: #ce9178; }
    </style>
</head>
<body>
    <h1>🔍 MinIO Diagnostics</h1>
    <p>Timestamp: ' . now() . '</p>';
    
    foreach ($results as $section => $data) {
        $html .= '<h2>' . ucfirst(str_replace('_', ' ', $section)) . '</h2>';
        $html .= '<pre>' . json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . '</pre>';
    }
    
    $html .= '</body></html>';
    
    return response($html);
})->middleware('web');

Route::get('/debug-resources', function () {
    // Verificar recursos en base de datos vs archivos en MinIO/storage
    $resources = \App\Models\Resource::where('type', 'image')
        ->orderBy('created_at', 'desc')
        ->take(20)
        ->get();
    
    $results = [];
    
    foreach ($resources as $resource) {
        $pathInfo = pathinfo($resource->path);
        $previewPath = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '_preview.' . $pathInfo['extension'];
        
        $data = [
            'id' => $resource->id,
            'filename' => $resource->filename,
            'path' => $resource->path,
            'preview_path' => $previewPath,
            'created_at' => $resource->created_at,
            'size' => $resource->formatted_size,
        ];
        
        // Verificar existencia en MinIO
        try {
            $data['main_exists_minio'] = Storage::disk('minio')->exists($resource->path);
            $data['preview_exists_minio'] = Storage::disk('minio')->exists($previewPath);
        } catch (\Exception $e) {
            $data['minio_error'] = $e->getMessage();
        }
        
        // Verificar existencia en public (fallback)
        try {
            $data['main_exists_public'] = Storage::disk('public')->exists($resource->path);
            $data['preview_exists_public'] = Storage::disk('public')->exists($previewPath);
        } catch (\Exception $e) {
            $data['public_error'] = $e->getMessage();
        }
        
        // URLs generadas
        $data['url'] = $resource->url;
        $data['preview_url'] = $resource->preview_url;
        
        // Noticias asociadas
        $data['news'] = $resource->news()->pluck('title')->toArray();
        
        $results[] = $data;
    }
    
    $html = '<!DOCTYPE html>
<html>
<head>
    <title>Resources Debug</title>
    <style>
        body { font-family: monospace; padding: 20px; background: #1e1e1e; color: #d4d4d4; }
        h1 { color: #4ec9b0; }
        .resource { background: #252526; padding: 15px; margin: 15px 0; border-radius: 5px; }
        .success { color: #4ec9b0; }
        .error { color: #f48771; }
        .key { color: #9cdcfe; }
        img { max-width: 200px; border-radius: 5px; margin: 10px 0; }
    </style>
</head>
<body>
    <h1>📁 Resources Database Debug</h1>
    <p>Total: ' . count($results) . ' imágenes (últimas 20)</p>';
    
    foreach ($results as $resource) {
        $html .= '<div class="resource">';
        $html .= '<h3>ID: ' . $resource['id'] . ' - ' . htmlspecialchars($resource['filename']) . '</h3>';
        $html .= '<p><span class="key">Created:</span> ' . $resource['created_at'] . '</p>';
        $html .= '<p><span class="key">Size:</span> ' . $resource['size'] . '</p>';
        $html .= '<p><span class="key">Path:</span> ' . htmlspecialchars($resource['path']) . '</p>';
        
        // Estado MinIO
        $mainMinio = $resource['main_exists_minio'] ?? false;
        $previewMinio = $resource['preview_exists_minio'] ?? false;
        $html .= '<p><span class="key">MinIO:</span> ';
        $html .= 'Main: <span class="' . ($mainMinio ? 'success' : 'error') . '">' . ($mainMinio ? '✓' : '✗') . '</span> ';
        $html .= 'Preview: <span class="' . ($previewMinio ? 'success' : 'error') . '">' . ($previewMinio ? '✓' : '✗') . '</span>';
        $html .= '</p>';
        
        // Estado Public
        $mainPublic = $resource['main_exists_public'] ?? false;
        $previewPublic = $resource['preview_exists_public'] ?? false;
        $html .= '<p><span class="key">Public:</span> ';
        $html .= 'Main: <span class="' . ($mainPublic ? 'success' : 'error') . '">' . ($mainPublic ? '✓' : '✗') . '</span> ';
        $html .= 'Preview: <span class="' . ($previewPublic ? 'success' : 'error') . '">' . ($previewPublic ? '✓' : '✗') . '</span>';
        $html .= '</p>';
        
        // Preview visual
        $html .= '<div>';
        $html .= '<p><span class="key">Preview URL:</span> <a href="' . $resource['preview_url'] . '" target="_blank">Ver</a></p>';
        $html .= '<img src="' . $resource['preview_url'] . '" alt="Preview" onerror="this.style.display=\'none\'; this.nextSibling.style.display=\'block\';">';
        $html .= '<p style="display:none; color: #f48771;">Error al cargar preview</p>';
        $html .= '</div>';
        
        // Noticias
        if (!empty($resource['news'])) {
            $html .= '<p><span class="key">Noticias:</span> ' . implode(', ', array_map('htmlspecialchars', $resource['news'])) . '</p>';
        }
        
        $html .= '</div>';
    }
    
    $html .= '</body></html>';
    
    return response($html)->header('Content-Type', 'text/html');
});
