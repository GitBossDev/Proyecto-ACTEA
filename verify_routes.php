<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== VERIFICACIÓN DE RUTAS DEL DASHBOARD ===\n\n";

$routesToCheck = [
    'filament.admin.resources.routes.index',
    'filament.admin.resources.routes.edit',
    'filament.admin.resources.point-of-interests.index',
    'filament.admin.resources.point-of-interests.edit',
    'filament.admin.resources.other-activities.index',
    'filament.admin.resources.other-activities.edit',
    'filament.admin.resources.news.index',
    'filament.admin.resources.news.edit',
];

foreach ($routesToCheck as $routeName) {
    try {
        $exists = \Illuminate\Support\Facades\Route::has($routeName);
        if ($exists) {
            echo "✅ $routeName\n";
        } else {
            echo "❌ $routeName - NO EXISTE\n";
        }
    } catch (\Exception $e) {
        echo "❌ $routeName - ERROR: " . $e->getMessage() . "\n";
    }
}

echo "\n=== RESULTADO ===\n";
echo "Si todas las rutas tienen ✅, el dashboard debería funcionar correctamente.\n";
echo "Recarga la página: http://localhost/admin\n\n";
