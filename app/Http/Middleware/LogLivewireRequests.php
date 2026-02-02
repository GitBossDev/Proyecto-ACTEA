<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogLivewireRequests
{
    /**
     * Loggear todos los requests de Livewire para debugging
     * 
     * Registra información detallada de cada request incluyendo:
     * - Componente y método
     * - Archivos subidos
     * - Datos del request
     * - Errores si existen
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $isLivewireRequest = $request->is('livewire/*') || $request->hasHeader('X-Livewire');
        
        if ($isLivewireRequest) {
            $startTime = microtime(true);
            
            // Log del request entrante
            Log::channel('livewire')->info('🔵 LIVEWIRE REQUEST INICIO', [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'component' => $request->input('components.0.snapshot') ?? 'unknown',
                'updates' => $request->input('components.0.updates') ?? [],
                'has_files' => $request->hasFile('components.0.updates.0.payload.value'),
                'files_count' => count($request->allFiles()),
                'content_length' => $request->header('Content-Length'),
                'memory_before' => memory_get_usage(true) / 1024 / 1024 . ' MB',
            ]);
            
            // Log de archivos si existen
            if ($request->hasFile('components.0.updates.0.payload.value')) {
                $files = $request->file('components.0.updates.0.payload.value');
                $files = is_array($files) ? $files : [$files];
                
                foreach ($files as $index => $file) {
                    Log::channel('livewire')->debug('📎 ARCHIVO DETECTADO', [
                        'index' => $index,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getMimeType(),
                        'size' => $file->getSize(),
                        'size_mb' => round($file->getSize() / 1024 / 1024, 2),
                        'extension' => $file->getClientOriginalExtension(),
                        'path' => $file->getPathname(),
                        'error' => $file->getError(),
                        'is_valid' => $file->isValid(),
                    ]);
                }
            }
        }
        
        $response = $next($request);
        
        if ($isLivewireRequest) {
            $duration = round((microtime(true) - $startTime) * 1000, 2);
            
            // Log del response
            $statusCode = $response->getStatusCode();
            $isError = $statusCode >= 400;
            
            $logLevel = $isError ? 'error' : 'info';
            $emoji = $isError ? '🔴' : '🟢';
            
            Log::channel('livewire')->$logLevel("{$emoji} LIVEWIRE REQUEST FIN", [
                'status' => $statusCode,
                'duration_ms' => $duration,
                'memory_after' => memory_get_usage(true) / 1024 / 1024 . ' MB',
                'memory_peak' => memory_get_peak_usage(true) / 1024 / 1024 . ' MB',
            ]);
            
            // Si hay error, log del contenido del response
            if ($isError) {
                Log::channel('livewire')->error('❌ RESPONSE ERROR CONTENT', [
                    'status' => $statusCode,
                    'content_preview' => substr($response->getContent(), 0, 500),
                ]);
            }
        }
        
        return $response;
    }
}
