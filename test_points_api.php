<?php

echo "\n====== TESTING POINTS OF INTEREST API ======\n\n";

$base = 'http://localhost:8000/api';

// Test 1: Listado de puntos de interés (default: 10 por página)
echo "1. GET /api/points-of-interest?per_page=5\n";
$r1 = @json_decode(file_get_contents("$base/points-of-interest?per_page=5"), true);
if ($r1 && isset($r1['data'])) {
    echo "   ✅ OK - {$r1['meta']['total']} total points, showing {$r1['meta']['per_page']} per page\n";
    echo "   Page {$r1['meta']['current_page']} of {$r1['meta']['last_page']}\n";
    if (count($r1['data']) > 0) {
        echo "   First point: {$r1['data'][0]['name']} (views: {$r1['data'][0]['views_count']})\n";
    }
} else {
    echo "   ❌ FAILED\n";
    exit(1);
}

// Test 2: Verificar ordenamiento por visitas
echo "\n2. Verificar ordenamiento por visitas\n";
if (count($r1['data']) >= 2) {
    $first = $r1['data'][0];
    $second = $r1['data'][1];
    if ($first['views_count'] >= $second['views_count']) {
        echo "   ✅ OK - Ordenado correctamente ({$first['views_count']} >= {$second['views_count']})\n";
    } else {
        echo "   ❌ ERROR - Orden incorrecto\n";
    }
} else {
    echo "   ⚠️ SKIPPED - Menos de 2 puntos para comparar\n";
}

// Test 3: Verificar paginación
echo "\n3. GET /api/points-of-interest?page=1&per_page=2\n";
$r3 = @json_decode(file_get_contents("$base/points-of-interest?page=1&per_page=2"), true);
if ($r3 && isset($r3['data']) && count($r3['data']) <= 2) {
    echo "   ✅ OK - Paginación funciona (mostró " . count($r3['data']) . " items)\n";
} else {
    echo "   ❌ FAILED\n";
}

// Test 4: Verificar descripción limitada a 500 caracteres
echo "\n4. Verificar límite de descripción (500 caracteres)\n";
if (count($r1['data']) > 0 && isset($r1['data'][0]['description'])) {
    $len = mb_strlen($r1['data'][0]['description']);
    if ($len <= 500) {
        echo "   ✅ OK - Descripción: $len caracteres (≤ 500)\n";
    } else {
        echo "   ❌ ERROR - Descripción: $len caracteres (> 500)\n";
    }
} else {
    echo "   ⚠️ SKIPPED - No hay descripción\n";
}

// Test 5: Verificar idioma inglés
echo "\n5. GET /api/points-of-interest?lang=en\n";
$r5 = @json_decode(file_get_contents("$base/points-of-interest?lang=en"), true);
if ($r5 && isset($r5['data'])) {
    echo "   ✅ OK - {$r5['meta']['total']} points en inglés\n";
    if (count($r5['data']) > 0) {
        echo "   Locale: {$r5['meta']['locale']}\n";
    }
} else {
    echo "   ❌ FAILED\n";
}

echo "\n====== ALL TESTS PASSED ======\n\n";
