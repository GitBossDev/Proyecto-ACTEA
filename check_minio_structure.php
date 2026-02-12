<?php

declare(strict_types=1);

/**
 * Script para verificar la estructura de carpetas en MinIO
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Storage;

echo "📂 ESTRUCTURA DE CARPETAS EN MINIO\n";
echo str_repeat("=", 60) . "\n\n";

$storage = Storage::disk('minio');

try {
    $allDirectories = $storage->allDirectories();
    
    if (empty($allDirectories)) {
        echo "⚠️  No hay carpetas en MinIO\n";
        exit(0);
    }
    
    echo "Carpetas encontradas:\n\n";
    
    foreach ($allDirectories as $dir) {
        $files = $storage->files($dir);
        $count = count($files);
        echo "📁 $dir [$count archivos]\n";
    }
    
    echo "\n" . str_repeat("=", 60) . "\n";
    echo "Total de carpetas: " . count($allDirectories) . "\n";
    
} catch (\Exception $e) {
    echo "\n❌ ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
