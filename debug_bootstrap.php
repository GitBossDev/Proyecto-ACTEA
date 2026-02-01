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
]);
