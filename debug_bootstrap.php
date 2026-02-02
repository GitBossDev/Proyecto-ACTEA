<?php

// Script temporal para testing - agregar al inicio de public/index.php

// Logging directo a stderr
function debug_log($message, $context = []) {
    $timestamp = date('Y-m-d H:i:s');
    $output = "[$timestamp] DEBUG: $message";
    if (!empty($context)) {
        $output .= ' | ' . json_encode($context, JSON_UNESCAPED_UNICODE);
    }
    $output .= PHP_EOL;
    file_put_contents('php://stderr', $output);
}

// Interceptar TODOS los errores y excepciones
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    debug_log("ERROR PHP", [
        'errno' => $errno,
        'error' => $errstr,
        'file' => $errfile,
        'line' => $errline
    ]);
    return false; // Continuar con el manejador normal
});

set_exception_handler(function($exception) {
    debug_log("EXCEPTION NO CAPTURADA", [
        'message' => $exception->getMessage(),
        'file' => $exception->getFile(),
        'line' => $exception->getLine(),
        'trace' => substr($exception->getTraceAsString(), 0, 500)
    ]);
});

debug_log("REQUEST INICIADO", [
    'method' => $_SERVER['REQUEST_METHOD'] ?? 'unknown',
    'uri' => $_SERVER['REQUEST_URI'] ?? 'unknown',
    'files' => !empty($_FILES) ? array_keys($_FILES) : [],
    'content_length' => $_SERVER['CONTENT_LENGTH'] ?? '0',
    'content_type' => $_SERVER['CONTENT_TYPE'] ?? 'unknown',
]);

// Si es el endpoint de upload, loggear más detalles
if (isset($_SERVER['REQUEST_URI']) && strpos($_SERVER['REQUEST_URI'], '/livewire/upload-file') !== false) {
    debug_log("🔥 UPLOAD-FILE ENDPOINT ALCANZADO", [
        'php_version' => PHP_VERSION,
        'memory_limit' => ini_get('memory_limit'),
        'upload_max_filesize' => ini_get('upload_max_filesize'),
        'post_max_size' => ini_get('post_max_size'),
        'max_execution_time' => ini_get('max_execution_time'),
        'files_count' => count($_FILES),
        'post_keys' => array_keys($_POST),
        'input_stream_available' => file_exists('php://input'),
    ]);
    
    // Intentar loggear el input raw si existe
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = file_get_contents('php://input', false, null, 0, 1000);
        debug_log("🔥 UPLOAD INPUT RAW (primeros 1000 bytes)", [
            'length' => strlen($input),
            'starts_with' => substr($input, 0, 100),
        ]);
    }
}

