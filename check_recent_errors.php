<?php

$logFile = 'storage/logs/laravel.log';
$lines = file($logFile);

// Buscar las últimas 100 líneas que contengan "Error" o "Exception"
$errorLines = [];
$count = 0;

for ($i = count($lines) - 1; $i >= 0 && $count < 100; $i--) {
    if (stripos($lines[$i], 'error') !== false || 
        stripos($lines[$i], 'exception') !== false ||
        stripos($lines[$i], 'SQLSTATE') !== false) {
        $errorLines[] = $lines[$i];
        $count++;
        
        // Include next 10 lines for context
        for ($j = $i + 1; $j < min($i + 11, count($lines)); $j++) {
            $errorLines[] = $lines[$j];
        }
    }
}

$errorLines = array_reverse($errorLines);
$recent = array_slice($errorLines, -50);

foreach ($recent as $line) {
    echo $line;
}
