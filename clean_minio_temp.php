<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Storage;

echo "=== LIMPIEZA DEL BUCKET TEMPORAL DE MINIO ===\n\n";

try {
    $disk = Storage::disk('minio-temp');
    
    // Verificar conexión
    if (!$disk) {
        throw new Exception("No se pudo conectar al disco MinIO-temp");
    }
    
    echo "Conectado a MinIO (bucket temporal)...\n\n";
    
    // Listar todos los archivos
    echo "Obteniendo lista de archivos temporales...\n";
    $allFiles = $disk->allFiles();
    $totalFiles = count($allFiles);
    
    echo "Total de archivos encontrados: {$totalFiles}\n\n";
    
    if ($totalFiles === 0) {
        echo "✅ El bucket temporal ya está vacío\n\n";
        exit(0);
    }
    
    echo "Eliminando archivos temporales...\n";
    $deleted = 0;
    $errors = 0;
    
    foreach ($allFiles as $file) {
        try {
            $disk->delete($file);
            $deleted++;
            if ($deleted % 10 === 0) {
                echo "  Eliminados {$deleted}/{$totalFiles} archivos...\n";
            }
        } catch (Exception $e) {
            $errors++;
            echo "  ⚠️  Error al eliminar {$file}: {$e->getMessage()}\n";
        }
    }
    
    echo "\n";
    echo "✅ Archivos eliminados: {$deleted}\n";
    
    if ($errors > 0) {
        echo "⚠️  Errores encontrados: {$errors}\n";
    }
    
    // Listar directorios vacíos y eliminarlos
    echo "\nEliminando directorios vacíos...\n";
    $allDirs = $disk->allDirectories();
    
    foreach (array_reverse($allDirs) as $dir) {
        try {
            if (count($disk->allFiles($dir)) === 0) {
                $disk->deleteDirectory($dir);
                echo "  ✓ Eliminado: {$dir}\n";
            }
        } catch (Exception $e) {
            echo "  ⚠️  Error al eliminar directorio {$dir}: {$e->getMessage()}\n";
        }
    }
    
    echo "\n✅ BUCKET TEMPORAL LIMPIADO EXITOSAMENTE\n\n";
    
} catch (\Exception $e) {
    echo "\n❌ ERROR: " . $e->getMessage() . "\n\n";
    exit(1);
}
