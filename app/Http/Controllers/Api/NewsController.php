<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NewsDetailResource;
use App\Http\Resources\NewsListResource;
use App\Models\News;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * API Controller para Noticias
 * 
 * Proporciona endpoints REST para consultar noticias
 * con soporte multiidioma (español/inglés)
 */
class NewsController extends Controller
{
    /**
     * Lista de noticias publicadas (paginadas)
     * 
     * Endpoint: GET /api/news
     * 
     * Query params:
     * - lang: es|en (default: es)
    * - per_page: int (default: 6, max: 50)
     * - page: int (default: 1)
     * 
     * @param Request $request
     * @return AnonymousResourceCollection
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        // Validar parámetros
        $validated = $request->validate([
            'lang' => 'sometimes|string|in:es,en',
            'per_page' => 'sometimes|integer|min:1|max:50',
            'page' => 'sometimes|integer|min:1',
        ]);

        // Cambio: forzar 6 noticias por pagina.
        $perPage = 6;
        $lang = $validated['lang'] ?? 'es';

        try {
            // Obtener noticias publicadas ordenadas por fecha
            $query = News::published()->recent();
            
            // Filtrar por idioma disponible
            if ($lang === 'en') {
                // Solo mostrar noticias que tienen título Y contenido en inglés
                $query->whereNotNull('title_en')
                      ->whereNotNull('content_en')
                      ->where('title_en', '!=', '')
                      ->where('content_en', '!=', '');
            }
            
            $news = $query->paginate($perPage);

            return NewsListResource::collection($news)
                ->additional([
                    'meta' => [
                        'total' => $news->total(),
                        'per_page' => $news->perPage(),
                        'current_page' => $news->currentPage(),
                        'last_page' => $news->lastPage(),
                        'from' => $news->firstItem(),
                        'to' => $news->lastItem(),
                    ]
                ]);
            
        } catch (\Exception $e) {
            // Log del error
            \Log::error('Error al obtener listado de noticias: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            abort(500, 'Error al obtener las noticias');
        }
    }

    /**
     * Obtiene el detalle completo de una noticia
     * 
     * Endpoint: GET /api/news/{slug}
     * 
     * Query params:
     * - lang: es|en (default: es)
     * 
     * @param Request $request
     * @param string $slug
     * @return NewsDetailResource|JsonResponse
     */
    public function show(Request $request, string $slug): NewsDetailResource|JsonResponse
    {
        // Validar parámetros
        $validated = $request->validate([
            'lang' => 'sometimes|string|in:es,en',
        ]);

        $lang = $validated['lang'] ?? 'es';

        try {
            // Buscar noticia por slug
            $query = News::where('slug', $slug)->published();
            
            // Si se solicita inglés, verificar que tenga traducción
            if ($lang === 'en') {
                $query->whereNotNull('title_en')
                      ->whereNotNull('content_en')
                      ->where('title_en', '!=', '')
                      ->where('content_en', '!=', '');
            }
            
            $news = $query->first();

            // Validar que existe
            if (!$news) {
                $message = $lang === 'en' 
                    ? 'Noticia no encontrada o sin traducción disponible' 
                    : 'Noticia no encontrada';
                    
                return response()->json([
                    'message' => $message,
                    'error' => 'NOT_FOUND',
                ], 404);
            }

            return new NewsDetailResource($news);
            
        } catch (\Exception $e) {
            // Log del error
            \Log::error('Error al obtener detalle de noticia: ' . $e->getMessage(), [
                'slug' => $slug,
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'message' => 'Error al obtener la noticia',
                'error' => 'INTERNAL_ERROR',
            ], 500);
        }
    }

    /**
     * Obtiene las últimas N noticias (endpoint auxiliar)
     * 
     * Endpoint: GET /api/news/latest/{count}
     * 
     * Query params:
     * - lang: es|en (default: es)
     * 
     * @param Request $request
     * @param int $count Cantidad de noticias (max: 20)
     * @return AnonymousResourceCollection
     */
    public function latest(Request $request, int $count = 5): AnonymousResourceCollection
    {
        // Validar parámetros
        $validated = $request->validate([
            'lang' => 'sometimes|string|in:es,en',
        ]);

        // Limitar máximo a 20
        $count = min($count, 20);

        try {
            $news = News::published()
                ->with(['user', 'resources'])
                ->recent()
                ->limit($count)
                ->get();

            return NewsListResource::collection($news);
            
        } catch (\Exception $e) {
            // Log del error
            \Log::error('Error al obtener últimas noticias: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            abort(500, 'Error al obtener las noticias');
        }
    }
}
