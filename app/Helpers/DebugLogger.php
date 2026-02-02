<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Logger directo a STDERR para debugging en Docker/Coolify
 * No depende de canales de Monolog, escribe directamente a la salida de error
 */
class DebugLogger
{
    /**
     * Escribir mensaje directamente a STDERR con timestamp
     */
    public static function log(string $emoji, string $message, array $context = []): void
    {
        $timestamp = now()->format('Y-m-d H:i:s');
        $output = "[$timestamp] $emoji $message";
        
        if (!empty($context)) {
            $output .= ' | ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        
        $output .= PHP_EOL;
        
        // Escribir directamente a STDERR (no usa canales de logging)
        file_put_contents('php://stderr', $output);
    }
    
    public static function info(string $message, array $context = []): void
    {
        self::log('ℹ️', $message, $context);
    }
    
    public static function success(string $message, array $context = []): void
    {
        self::log('✅', $message, $context);
    }
    
    public static function warning(string $message, array $context = []): void
    {
        self::log('⚠️', $message, $context);
    }
    
    public static function error(string $message, array $context = []): void
    {
        self::log('❌', $message, $context);
    }
    
    public static function debug(string $message, array $context = []): void
    {
        self::log('🔍', $message, $context);
    }
    
    public static function upload(string $message, array $context = []): void
    {
        self::log('📤', $message, $context);
    }
    
    public static function image(string $message, array $context = []): void
    {
        self::log('🎨', $message, $context);
    }
    
    public static function pdf(string $message, array $context = []): void
    {
        self::log('📄', $message, $context);
    }
}
