<?php

$url = "http://localhost:8000/api/points-of-interest?per_page=3";

echo "Testing: GET $url\n\n";

$response = @file_get_contents($url);

if ($response === false) {
    echo "❌ ERROR\n";
    exit(1);
}

$data = json_decode($response, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    echo "❌ Invalid JSON\n";
    exit(1);
}

echo "✅ SUCCESS\n\n";

echo "Total points: {$data['meta']['total']}\n";
echo "Per page: {$data['meta']['per_page']}\n";
echo "Current page: {$data['meta']['current_page']}\n";
echo "Locale: {$data['meta']['locale']}\n\n";

echo "Items showing: " . count($data['data']) . "\n\n";

foreach ($data['data'] as $idx => $point) {
    echo ($idx + 1) . ". {$point['name']} (views: {$point['views_count']})\n";
    echo "   Slug: {$point['slug']}\n";
    echo "   Description length: " . mb_strlen($point['description']) . " characters\n\n";
}
