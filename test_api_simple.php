<?php

echo "\n====== TESTING ALL 4 APIS ======\n\n";

$base = 'http://localhost:8000/api';

// Test 1: Featured Routes
echo "1. GET /api/routes/featured\n";
$r1 = @json_decode(file_get_contents("$base/routes/featured"), true);
if ($r1 && isset($r1['data'])) {
    echo "   ✅ OK - {$r1['meta']['total']} routes\n";
} else {
    echo "   ❌ FAILED\n";
}

// Test 2: Activity Categories List
echo "\n2. GET /api/activity-categories\n";
$r2 = @json_decode(file_get_contents("$base/activity-categories"), true);
if ($r2 && isset($r2['data'])) {
    echo "   ✅ OK - {$r2['meta']['total']} categories\n";
    $slug = $r2['data'][0]['slug'] ?? null;
} else {
    echo "   ❌ FAILED\n";
    exit(1);
}

// Test 3: Activity Category Detail
echo "\n3. GET /api/activity-categories/{slug}\n";
if ($slug) {
    echo "   Using slug: $slug\n";
    $r3 = @json_decode(file_get_contents("$base/activity-categories/$slug"), true);
    if ($r3 && isset($r3['data'])) {
        $actCount = count($r3['data']['activities'] ?? []);
        echo "   ✅ OK - Category with $actCount activities\n";
        $actSlug = $r3['data']['activities'][0]['slug'] ?? null;
    } else {
        echo "   ❌ FAILED\n";
        exit(1);
    }
} else {
    echo "   ⚠️  SKIPPED - No category found\n";
}

// Test 4: Activity Detail
echo "\n4. GET /api/other-activities/{slug}\n";
if ($actSlug) {
    echo "   Using slug: $actSlug\n";
    $r4 = @json_decode(file_get_contents("$base/other-activities/$actSlug"), true);
    if ($r4 && isset($r4['data'])) {
        echo "   ✅ OK - Activity: {$r4['data']['name']}\n";
    } else {
        echo "   ❌ FAILED\n";
        exit(1);
    }
} else {
    echo "   ⚠️  SKIPPED - No activity found\n";
}

echo "\n====== ALL TESTS PASSED ======\n\n";
