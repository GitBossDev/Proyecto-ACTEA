<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TranslationService
{
    /**
     * URL de la API de LibreTranslate
     * 
     * CONFIGURACIÓN REQUERIDA:
     * - Actualizar esta URL cuando el contenedor Docker de LibreTranslate esté desplegado
     * - Formato esperado: http://libretranslate:5000 (nombre del servicio en docker-compose)
     * - O usar IP/dominio si está en servidor externo
     */
    protected string $apiUrl;

    public function __construct()
    {
        // TODO: Mover a archivo .env cuando LibreTranslate esté desplegado
        // LIBRETRANSLATE_URL=http://libretranslate:5000
        $this->apiUrl = config('services.libretranslate.url', 'http://localhost:5000');
    }

    /**
     * Traducir texto de español a inglés usando LibreTranslate
     * 
     * @param string $text Texto en español a traducir
     * @param string $format Formato del texto ('text' o 'html')
     * @return string|null Texto traducido al inglés o null si falla
     */
    public function translateToEnglish(string $text, string $format = 'text'): ?string
    {
        try {
            // Limpiar entidades HTML problemáticas antes de traducir
            if ($format === 'html') {
                $text = str_replace(['&nbsp;', '&#160;'], ' ', $text);
            }

            $response = Http::timeout(30)->post("{$this->apiUrl}/translate", [
                'q' => $text,
                'source' => 'es',
                'target' => 'en',
                'format' => $format,
            ]);

            if ($response->successful()) {
                return $response->json('translatedText');
            }

            Log::warning('Error en traducción LibreTranslate', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return null;

        } catch (\Exception $e) {
            Log::error('Excepción al traducir con LibreTranslate: ' . $e->getMessage(), [
                'text_length' => strlen($text),
                'trace' => $e->getTraceAsString(),
            ]);

            return null;
        }
    }

    /**
     * Traducir múltiples textos de forma eficiente
     * 
     * @param array $texts Array de textos a traducir
     * @param array $formats Array de formatos por clave (opcional)
     * @return array Array con las traducciones (mismo índice que entrada)
     */
    public function translateMultiple(array $texts, array $formats = []): array
    {
        $translations = [];

        foreach ($texts as $key => $text) {
            $format = $formats[$key] ?? 'text';
            $translations[$key] = $this->translateToEnglish($text, $format);
        }

        return $translations;
    }

    /**
     * Verificar si el servicio de LibreTranslate está disponible
     * 
     * @return bool
     */
    public function isAvailable(): bool
    {
        try {
            $response = Http::timeout(5)->get("{$this->apiUrl}/languages");
            return $response->successful();
        } catch (\Exception $e) {
            return false;
        }
    }
}
