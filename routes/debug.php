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
        $files = Storage::disk('minio')->files('');
        $results['storage'] = [
            'success' => true,
            'files_count' => count($files),
            'files' => array_slice($files, 0, 5),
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
    
    return response($html)->header('Content-Type', 'text/html');
});
