<?php

$base_url = 'http://localhost:8000/api';

$tests = [
    'Featured Routes' => '/routes/featured',
    'Activity Categories' => '/activity-categories',
];

foreach ($tests as $name => $endpoint) {
    echo "\n=== Testing: $name ===\n";
    echo "URL: $base_url$endpoint\n";
    
    $response = @file_get_contents($base_url . $endpoint);
    
    if ($response === false) {
        echo "❌ ERROR: Request failed\n";
        $error = error_get_last();
        if ($error) {
            echo "Error details: {$error['message']}\n";
        }
    } else {
        $data = json_decode($response, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            echo "✅ SUCCESS (Status: 200)\n";
            echo "Response preview:\n";
            if (isset($data['data'])) {
                echo "  - Items count: " . count($data['data']) . "\n";
                if (count($data['data']) > 0) {
                    $first = $data['data'][0];
                    echo "  - First item keys: " . implode(', ', array_keys($first)) . "\n";
                }
            }
            if (isset($data['meta'])) {
                echo "  - Meta: " . json_encode($data['meta']) . "\n";
            }
        } else {
            echo "⚠️  Response is not valid JSON\n";
            echo substr($response, 0, 200) . "...\n";
        }
    }
}

echo "\n=== Testing: Activity Category Detail ===\n";
echo "First getting a category slug...\n";

$response = @file_get_contents($base_url . '/activity-categories');
if ($response !== false) {
    $data = json_decode($response, true);
    if (isset($data['data'][0]['slug'])) {
        $slug = $data['data'][0]['slug'];
        echo "Found slug: $slug\n";
        echo "URL: $base_url/activity-categories/$slug\n";
        
        $detailResponse = @file_get_contents($base_url . "/activity-categories/$slug");
        if ($detailResponse !== false) {
            $detailData = json_decode($detailResponse, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                echo "✅ SUCCESS (Status: 200)\n";
                echo "Response preview:\n";
                if (isset($detailData['data'])) {
                    echo "  - Category: " . ($detailData['data']['name'] ?? 'N/A') . "\n";
                    if (isset($detailData['data']['activities'])) {
                        echo "  - Activities count: " . count($detailData['data']['activities']) . "\n";
                    }
                }
            } else {
                echo "⚠️  Response is not valid JSON\n";
            }
        } else {
            echo "❌ ERROR: Detail request failed\n";
        }
    } else {
        echo "❌ No categories found for testing detail endpoint\n";
    }
} else {
    echo "❌ Cannot test detail endpoint - index request failed\n";
}

echo "\n=== Testing: Other Activity Detail ===\n";
echo "First getting an activity slug...\n";

// Try to get activity from first category
$response = @file_get_contents($base_url . '/activity-categories');
if ($response !== false) {
    $data = json_decode($response, true);
    if (isset($data['data'][0]['slug'])) {
        $catSlug = $data['data'][0]['slug'];
        $catResponse = @file_get_contents($base_url . "/activity-categories/$catSlug");
        if ($catResponse !== false) {
            $catData = json_decode($catResponse, true);
            if (isset($catData['data']['activities'][0]['slug'])) {
                $actSlug = $catData['data']['activities'][0]['slug'];
                echo "Found activity slug: $actSlug\n";
                echo "URL: $base_url/other-activities/$actSlug\n";
                
                $actResponse = @file_get_contents($base_url . "/other-activities/$actSlug");
                if ($actResponse !== false) {
                    $actData = json_decode($actResponse, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        echo "✅ SUCCESS (Status: 200)\n";
                        echo "Response preview:\n";
                        if (isset($actData['data'])) {
                            echo "  - Activity: " . ($actData['data']['name'] ?? 'N/A') . "\n";
                            echo "  - Has description: " . (isset($actData['data']['description']) ? 'Yes' : 'No') . "\n";
                            echo "  - Has image: " . (isset($actData['data']['image']) ? 'Yes' : 'No') . "\n";
                        }
                    } else {
                        echo "⚠️  Response is not valid JSON\n";
                    }
                } else {
                    echo "❌ ERROR: Activity detail request failed\n";
                }
            } else {
                echo "⚠️  No activities found in first category\n";
            }
        }
    }
} else {
    echo "❌ Cannot test activity detail endpoint\n";
}

echo "\n=== All tests completed ===\n";
