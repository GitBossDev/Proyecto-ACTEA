<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== VERIFICACIÓN DE WIDGETS DEL DASHBOARD ===\n\n";

// Verificar que los archivos de widgets existen
$widgets = [
    'ContentStatsWidget' => 'app/Filament/Widgets/ContentStatsWidget.php',
    'TopRoutesWidget' => 'app/Filament/Widgets/TopRoutesWidget.php',
    'ContentStatusWidget' => 'app/Filament/Widgets/ContentStatusWidget.php',
    'RecentPublicationsWidget' => 'app/Filament/Widgets/RecentPublicationsWidget.php',
];

echo "1. Verificando archivos de widgets:\n";
foreach ($widgets as $name => $path) {
    $fullPath = __DIR__ . '/' . $path;
    $exists = file_exists($fullPath);
    echo "   ✓ $name: " . ($exists ? '✅ EXISTE' : '❌ NO ENCONTRADO') . "\n";
}
echo "\n";

// Verificar vistas de widgets
$views = [
    'top-routes-widget' => 'resources/views/filament/widgets/top-routes-widget.blade.php',
    'content-status-widget' => 'resources/views/filament/widgets/content-status-widget.blade.php',
    'recent-publications-widget' => 'resources/views/filament/widgets/recent-publications-widget.blade.php',
];

echo "2. Verificando vistas de widgets:\n";
foreach ($views as $name => $path) {
    $fullPath = __DIR__ . '/' . $path;
    $exists = file_exists($fullPath);
    echo "   ✓ $name: " . ($exists ? '✅ EXISTE' : '❌ NO ENCONTRADO') . "\n";
}
echo "\n";

// Verificar Dashboard personalizado
echo "3. Verificando Dashboard personalizado:\n";
$dashboardPath = __DIR__ . '/app/Filament/Pages/Dashboard.php';
$dashboardExists = file_exists($dashboardPath);
echo "   ✓ Dashboard.php: " . ($dashboardExists ? '✅ EXISTE' : '❌ NO ENCONTRADO') . "\n";

if ($dashboardExists) {
    $dashboardContent = file_get_contents($dashboardPath);
    $hasWidgets = strpos($dashboardContent, 'ContentStatsWidget') !== false;
    echo "   ✓ Widgets configurados: " . ($hasWidgets ? '✅ SÍ' : '❌ NO') . "\n";
}
echo "\n";

// Verificar vista del dashboard
$dashboardViewPath = __DIR__ . '/resources/views/filament/pages/dashboard.blade.php';
$dashboardViewExists = file_exists($dashboardViewPath);
echo "4. Verificando vista del Dashboard:\n";
echo "   ✓ dashboard.blade.php: " . ($dashboardViewExists ? '✅ EXISTE' : '❌ NO ENCONTRADO') . "\n";
echo "\n";

// Verificar datos en la base de datos
echo "5. Verificando datos en la base de datos:\n";
try {
    $routes = \App\Models\Route::count();
    $pois = \App\Models\PointOfInterest::count();
    $activities = \App\Models\OtherActivity::count();
    $news = \App\Models\News::count();
    
    echo "   ✓ Rutas: $routes\n";
    echo "   ✓ Puntos de Interés: $pois\n";
    echo "   ✓ Actividades: $activities\n";
    echo "   ✓ Noticias: $news\n";
    
    $totalPublished = \App\Models\Route::where('status', 'publicado')->count() +
                     \App\Models\PointOfInterest::where('status', 'publicado')->count() +
                     \App\Models\OtherActivity::where('status', 'publicado')->count() +
                     \App\Models\News::where('status', 'publicado')->count();
    
    echo "   ✓ Total publicado: $totalPublished\n";
} catch (\Exception $e) {
    echo "   ❌ Error al consultar la base de datos: " . $e->getMessage() . "\n";
}
echo "\n";

// Instrucciones finales
echo "=== INSTRUCCIONES ===\n";
echo "1. Accede a: http://localhost/admin\n";
echo "2. Inicia sesión con tu usuario de administrador\n";
echo "3. Deberías ver el Dashboard con 4 widgets:\n";
echo "   - KPIs Principales (5 tarjetas)\n";
echo "   - TOP 5 Rutas Más Vistas\n";
echo "   - Estado del Contenido (tabla de workflow)\n";
echo "   - Últimas 5 Publicaciones (timeline)\n";
echo "\n";
echo "Si no ves los widgets, ejecuta: php artisan optimize:clear\n";
echo "\n";
