<?php

/**
 * Script de verificación de widgets Fase 2 y 3
 */

echo "=== VERIFICACIÓN DE WIDGETS FASE 2 Y 3 ===\n\n";

$widgets = [
    'Phase 2' => [
        'TopPOIsWidget' => [
            'class' => 'app/Filament/Widgets/TopPOIsWidget.php',
            'view' => 'resources/views/filament/widgets/top-pois-widget.blade.php',
        ],
        'RouteDurationDistributionWidget' => [
            'class' => 'app/Filament/Widgets/RouteDurationDistributionWidget.php',
            'view' => null,
        ],
    ],
    'Phase 3' => [
        'StorageUsageWidget' => [
            'class' => 'app/Filament/Widgets/StorageUsageWidget.php',
            'view' => 'resources/views/filament/widgets/storage-usage-widget.blade.php',
        ],
        'MultilingualCoverageWidget' => [
            'class' => 'app/Filament/Widgets/MultilingualCoverageWidget.php',
            'view' => 'resources/views/filament/widgets/multilingual-coverage-widget.blade.php',
        ],
        'CompletenessRatioWidget' => [
            'class' => 'app/Filament/Widgets/CompletenessRatioWidget.php',
            'view' => 'resources/views/filament/widgets/completeness-ratio-widget.blade.php',
        ],
    ],
];

$allOk = true;

foreach ($widgets as $phase => $phaseWidgets) {
    echo "[$phase]\n";
    echo str_repeat("-", 60) . "\n";
    
    foreach ($phaseWidgets as $name => $files) {
        echo "✓ $name:\n";
        
        // Verificar clase
        $classPath = $files['class'];
        if (file_exists($classPath)) {
            $lines = count(file($classPath));
            echo "  ✅ Clase: $classPath ($lines líneas)\n";
        } else {
            echo "  ❌ Clase NO encontrada: $classPath\n";
            $allOk = false;
        }
        
        // Verificar vista (si aplica)
        if ($files['view']) {
            $viewPath = $files['view'];
            if (file_exists($viewPath)) {
                $lines = count(file($viewPath));
                echo "  ✅ Vista: $viewPath ($lines líneas)\n";
            } else {
                echo "  ❌ Vista NO encontrada: $viewPath\n";
                $allOk = false;
            }
        } else {
            echo "  ℹ️  ChartWidget (sin vista personalizada)\n";
        }
        
        echo "\n";
    }
    
    echo "\n";
}

// Verificar Dashboard.php
echo "[Dashboard Configuration]\n";
echo str_repeat("-", 60) . "\n";

$dashboardPath = 'app/Filament/Pages/Dashboard.php';
if (file_exists($dashboardPath)) {
    $dashboardContent = file_get_contents($dashboardPath);
    
    echo "✓ Dashboard.php encontrado\n\n";
    
    $registeredWidgets = [
        'ContentStatsWidget',
        'TopRoutesWidget',
        'ContentStatusWidget',
        'TopPOIsWidget',
        'RouteDurationDistributionWidget',
        'StorageUsageWidget',
        'MultilingualCoverageWidget',
        'CompletenessRatioWidget',
    ];
    
    echo "Widgets registrados:\n";
    foreach ($registeredWidgets as $widget) {
        if (strpos($dashboardContent, $widget . '::class') !== false) {
            echo "  ✅ $widget\n";
        } else {
            echo "  ❌ $widget NO registrado\n";
            $allOk = false;
        }
    }
} else {
    echo "❌ Dashboard.php NO encontrado\n";
    $allOk = false;
}

echo "\n";
echo str_repeat("=", 60) . "\n";

if ($allOk) {
    echo "✅ TODOS LOS WIDGETS ESTÁN INSTALADOS CORRECTAMENTE\n";
    echo "Accede a http://localhost/admin para verlos en acción\n";
} else {
    echo "❌ ALGUNOS ARCHIVOS ESTÁN FALTANDO\n";
    echo "Revisa los errores arriba\n";
}

echo str_repeat("=", 60) . "\n";
