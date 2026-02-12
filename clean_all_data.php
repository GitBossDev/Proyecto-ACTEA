<?php

declare(strict_types=1);

/**
 * Script para limpieza COMPLETA de Base de Datos y MinIO
 * ⚠️ ADVERTENCIA: Eliminará TODOS los datos y archivos
 * Solo usar en desarrollo local para empezar desde cero
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

echo "\n";
echo "⚠️  ⚠️  ⚠️  LIMPIEZA COMPLETA  ⚠️  ⚠️  ⚠️\n";
echo str_repeat("=", 60) . "\n";
echo "Este script eliminará:\n";
echo "  - TODOS los datos de la base de datos\n";
echo "  - TODOS los archivos en MinIO\n";
echo str_repeat("=", 60) . "\n\n";

// Confirmación de seguridad
echo "¿Estás seguro de que deseas continuar? (escribe 'SI' para confirmar): ";
$handle = fopen("php://stdin", "r");
$confirmation = trim(fgets($handle));
fclose($handle);

if ($confirmation !== 'SI') {
    echo "\n❌ Operación cancelada\n";
    exit(0);
}

echo "\n🚀 Iniciando limpieza completa...\n\n";

// 1. Limpiar Base de Datos
echo "1️⃣  Limpiando Base de Datos...\n";
echo str_repeat("-", 60) . "\n";

try {
    Artisan::call('migrate:fresh', ['--force' => true]);
    echo "✅ Base de datos limpia y migraciones ejecutadas\n\n";
} catch (\Exception $e) {
    echo "❌ Error al limpiar base de datos: " . $e->getMessage() . "\n\n";
    exit(1);
}

// 2. Limpiar MinIO
echo "2️⃣  Limpiando archivos de MinIO...\n";
echo str_repeat("-", 60) . "\n";

$storage = Storage::disk('minio');

$directories = [
    'news/images',
    'news/pdfs',
    'routes/images',
    'routes/gpxs',
    'routes/pdfs',
    'points-of-interest/images',
    'points-of-interest/audio',
    'activities/images',
];

$totalDeleted = 0;

foreach ($directories as $dir) {
    if ($storage->exists($dir)) {
        $files = $storage->files($dir);
        $count = count($files);
        
        foreach ($files as $file) {
            $storage->delete($file);
        }
        
        $totalDeleted += $count;
        echo "  ✓ $dir: $count archivos eliminados\n";
    }
}

echo "✅ MinIO limpio: $totalDeleted archivos eliminados\n\n";

// Resumen final
echo str_repeat("=", 60) . "\n";
echo "✅ LIMPIEZA COMPLETADA EXITOSAMENTE\n";
echo str_repeat("=", 60) . "\n";
echo "Base de datos: Limpia (migraciones aplicadas)\n";
echo "MinIO: Limpio ($totalDeleted archivos eliminados)\n";
echo "\n📝 Siguiente paso:\n";
echo "  1. Ejecuta: php create_admin.php\n";
echo "  2. Ejecuta: php upload_recursos.php\n";
echo "  3. Ejecuta: php artisan db:seed --class=AltoCampooPrototypeSeeder\n";
echo "  4. Ejecuta: php generate_previews.php\n";
echo "\n";
