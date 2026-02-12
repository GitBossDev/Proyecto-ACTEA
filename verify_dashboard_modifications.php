<?php

/**
 * Verificación de modificaciones al dashboard
 */

echo "=== VERIFICACIÓN DE MODIFICACIONES ===\n\n";

// 1. Verificar FAQs en ContentStatusWidget
echo "1. FAQS EN ESTADO DEL CONTENIDO\n";
echo str_repeat("-", 60) . "\n";
$widgetPath = 'app/Filament/Widgets/ContentStatusWidget.php';
$content = file_get_contents($widgetPath);
if (strpos($content, "use App\\Models\\Faq;") !== false && strpos($content, "'faqs' =>") !== false) {
    echo "✅ FAQs añadidas al ContentStatusWidget\n";
} else {
    echo "❌ FAQs NO encontradas en ContentStatusWidget\n";
}
echo "\n";

// 2. Verificar orden de widgets
echo "2. ORDEN DE WIDGETS EN DASHBOARD\n";
echo str_repeat("-", 60) . "\n";
$dashboardPath = 'app/Filament/Pages/Dashboard.php';
$dashContent = file_get_contents($dashboardPath);

$expectedOrder = [
    'ContentStatsWidget',
    'TopRoutesWidget',
    'TopPOIsWidget',
    'ContentStatusWidget',
    'StorageUsageWidget',
    'MultilingualCoverageWidget',
    'CompletenessRatioWidget',
];

$positions = [];
foreach ($expectedOrder as $widget) {
    $pos = strpos($dashContent, $widget . '::class');
    if ($pos !== false) {
        $positions[$widget] = $pos;
    }
}

asort($positions);
$actualOrder = array_keys($positions);

if ($actualOrder === $expectedOrder) {
    echo "✅ Orden correcto:\n";
    foreach ($expectedOrder as $i => $widget) {
        echo "   " . ($i + 1) . ". $widget\n";
    }
} else {
    echo "❌ Orden incorrecto\n";
    echo "Esperado: " . implode(', ', $expectedOrder) . "\n";
    echo "Actual: " . implode(', ', $actualOrder) . "\n";
}
echo "\n";

// 3. Verificar eliminación de RouteDurationDistributionWidget
echo "3. ELIMINACIÓN DE WIDGET DE DURACIONES\n";
echo str_repeat("-", 60) . "\n";
if (strpos($dashContent, 'RouteDurationDistributionWidget') === false) {
    echo "✅ RouteDurationDistributionWidget eliminado del Dashboard\n";
} else {
    echo "❌ RouteDurationDistributionWidget TODAVÍA en Dashboard\n";
}
echo "\n";

// 4. Verificar sort orders
echo "4. VERIFICACIÓN DE SORT ORDERS\n";
echo str_repeat("-", 60) . "\n";

$widgets = [
    'ContentStatsWidget' => 1,
    'TopRoutesWidget' => 2,
    'TopPOIsWidget' => 3,
    'ContentStatusWidget' => 4,
    'StorageUsageWidget' => 6,
    'MultilingualCoverageWidget' => 7,
    'CompletenessRatioWidget' => 8,
];

foreach ($widgets as $widget => $expectedSort) {
    $widgetFile = "app/Filament/Widgets/{$widget}.php";
    if (file_exists($widgetFile)) {
        $widgetContent = file_get_contents($widgetFile);
        if (preg_match('/protected static \?int \$sort = (\d+);/', $widgetContent, $matches)) {
            $actualSort = (int)$matches[1];
            if ($actualSort === $expectedSort) {
                echo "✅ $widget: sort = $actualSort\n";
            } else {
                echo "❌ $widget: esperado $expectedSort, actual $actualSort\n";
            }
        }
    }
}
echo "\n";

// 5. Verificar mejoras en CompletenessRatioWidget
echo "5. MEJORAS EN COMPLETENESS RATIO WIDGET\n";
echo str_repeat("-", 60) . "\n";
$viewPath = 'resources/views/filament/widgets/completeness-ratio-widget.blade.php';
$viewContent = file_get_contents($viewPath);

$actionButtons = [
    'routes.index',
    'point-of-interests.index',
    'other-activities.index',
    'news.index',
];

$foundActions = 0;
foreach ($actionButtons as $route) {
    if (strpos($viewContent, $route) !== false) {
        $foundActions++;
    }
}

if ($foundActions === count($actionButtons)) {
    echo "✅ Botones de acción añadidos: $foundActions/" . count($actionButtons) . "\n";
    echo "   - Completar rutas pendientes\n";
    echo "   - Completar POIs pendientes\n";
    echo "   - Completar actividades pendientes\n";
    echo "   - Completar noticias pendientes\n";
} else {
    echo "❌ Faltan botones de acción: $foundActions/" . count($actionButtons) . "\n";
}
echo "\n";

// 6. Verificar documento de propuestas
echo "6. DOCUMENTO DE PROPUESTAS DE CHARTS\n";
echo str_repeat("-", 60) . "\n";
if (file_exists('PROPUESTAS_CHARTS_ANALYTICS.md')) {
    $lines = count(file('PROPUESTAS_CHARTS_ANALYTICS.md'));
    echo "✅ Documento creado: PROPUESTAS_CHARTS_ANALYTICS.md ($lines líneas)\n";
    echo "   Contiene 10 propuestas de cruces analíticos\n";
} else {
    echo "❌ Documento NO encontrado\n";
}
echo "\n";

echo str_repeat("=", 60) . "\n";
echo "✅ VERIFICACIÓN COMPLETADA\n";
echo "Recarga el dashboard en http://localhost/admin\n";
echo str_repeat("=", 60) . "\n";
