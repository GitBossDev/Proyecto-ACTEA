<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== VERIFICACIÓN DE VIEWS COUNT ===\n\n";

echo "📊 TOP 10 RUTAS MÁS VISITADAS:\n";
$routes = \App\Models\Route::select('name', 'views_count')
    ->orderBy('views_count', 'DESC')
    ->limit(10)
    ->get();

foreach ($routes as $route) {
    echo sprintf("  %-45s %5d vistas\n", $route->name, $route->views_count);
}

echo "\n📍 TOP 10 POIs MÁS VISITADOS:\n";
$pois = \App\Models\PointOfInterest::select('name', 'views_count')
    ->orderBy('views_count', 'DESC')
    ->limit(10)
    ->get();

foreach ($pois as $poi) {
    echo sprintf("  %-45s %5d vistas\n", $poi->name, $poi->views_count);
}

$totalViews = \App\Models\Route::sum('views_count') + \App\Models\PointOfInterest::sum('views_count');
echo "\n✅ Total de vistas combinadas: " . number_format($totalViews) . "\n";
echo "\n¡Datos listos para el dashboard!\n";
