<?php

$actSlug = 'alquiler-de-equipo-especial-invierno';
$url = "http://localhost:8000/api/other-activities/$actSlug";

echo "Testing: GET $url\n\n";

$response = @file_get_contents($url);

if ($response === false) {
    echo "❌ ERROR\n";
    $error = error_get_last();
    if ($error) {
        echo "Details: {$error['message']}\n";
    }
    exit(1);
}

$data = json_decode($response, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    echo "❌ Invalid JSON\n";
    exit(1);
}

echo "✅ SUCCESS\n\n";
echo "Response:\n";
echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
echo "\n";
