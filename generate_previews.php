<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

echo "🖼️  Generando imágenes preview...\n\n";

$storage = Storage::disk('minio');
$imageManager = new ImageManager(new Driver());

$folders = [
    'news/images',
    'routes/images',
    'points-of-interest/images',
    'activities/images',
];

$total = 0;
$generated = 0;

foreach ($folders as $folder) {
    echo "📁 Procesando: $folder\n";
    
    $files = $storage->files($folder);
    $imageFiles = array_filter($files, function($file) {
        return preg_match('/\.jpg$/i', $file) && !preg_match('/_preview\.jpg$/i', $file);
    });
    
    foreach ($imageFiles as $imagePath) {
        $total++;
        $filename = basename($imagePath);
        $previewPath = str_replace('.jpg', '_preview.jpg', $imagePath);
        
        $imageContent = $storage->get($imagePath);
        $image = $imageManager->read($imageContent);
        $image->scale(width: 500);
        $encodedPreview = $image->toJpeg(quality: 80);
        $storage->put($previewPath, (string) $encodedPreview);
        
        echo "   ✓ $filename → " . basename($previewPath) . "\n";
        $generated++;
    }
    echo "\n";
}

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "📊 RESUMEN\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "Imágenes procesadas: $total\n";
echo "Previews generados: $generated\n";
echo "\n✅ ¡Todos los previews generados correctamente!\n";
echo "💾 Memoria utilizada: " . round(memory_get_peak_usage(true) / 1024 / 1024, 2) . " MB\n";
