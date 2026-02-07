<?php

$logFile = 'storage/logs/laravel.log';

if (!file_exists($logFile)) {
    echo "Log file not found\n";
    exit(1);
}

$lines = file($logFile);
$totalLines = count($lines);

echo "Total lines in log: $totalLines\n";
echo "\n=== Last 50 lines of log ===\n\n";

$lastLines = array_slice($lines, -50);
foreach ($lastLines as $line) {
    echo $line;
}
