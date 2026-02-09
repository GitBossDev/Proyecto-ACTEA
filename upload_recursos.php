<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Storage;

echo "🚀 Subiendo archivos a MinIO...\n\n";

$baseDir = __DIR__ . '/Recursos';
$storage = Storage::disk('minio');

// Mapeo: [carpeta local] => [path en MinIO]
$mapping = [
    'news/images' => 'news/images',
    'news/pdfs' => 'news/pdfs',
    'routes/images' => 'routes/images',
    'routes/pdfs' => 'routes/pdfs',
    'routes/gpxs' => 'routes/gpxs',
    'points/images' => 'points-of-interest/images',
    'points/audio' => 'points-of-interest/audio',
    'activities/images' => 'activities/images',
];

$total = 0;
$uploaded = 0;

foreach ($mapping as $localPath => $minioPath) {
    $fullPath = $baseDir . '/' . $localPath;
    
    if (!is_dir($fullPath)) {
        echo "⚠️  Carpeta no encontrada: $localPath\n";
        continue;
    }
    
    echo "📁 Procesando: $localPath\n";
    
    $files = glob($fullPath . '/*.*');
    
    foreach ($files as $file) {
        $total++;
        $filename = basename($file);
        $minioFilePath = $minioPath . '/' . $filename;
        
        $content = file_get_contents($file);
        $storage->put($minioFilePath, $content);
        echo "   ✓ $filename\n";
        $uploaded++;
    }
    echo "\n";
}

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "📊 RESUMEN\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "Total de archivos: $total\n";
echo "Subidos exitosamente: $uploaded\n";
echo "\n✅ ¡Archivos cargados correctamente en MinIO!\n";
