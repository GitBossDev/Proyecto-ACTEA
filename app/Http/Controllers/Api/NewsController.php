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
use Illuminate\Support\Facades\Log;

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
     * - per_page: int (default: 10, max: 50)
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

        $perPage = $validated['per_page'] ?? 10;

        try {
            // Obtener noticias publicadas ordenadas por fecha
            $news = News::published()
                ->with(['user', 'resources'])
                ->recent()
                ->paginate($perPage);

            return NewsListResource::collection($news);
            
        } catch (\Exception $e) {
            // Log del error
            Log::error('Error al obtener listado de noticias: ' . $e->getMessage(), [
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

        try {
            // Buscar noticia por slug
            $news = News::where('slug', $slug)
                ->published()
                ->with(['user', 'resources'])
                ->first();

            // Validar que existe
            if (!$news) {
                return response()->json([
                    'message' => 'Noticia no encontrada',
                    'error' => 'NOT_FOUND',
                ], 404);
            }

            return new NewsDetailResource($news);
            
        } catch (\Exception $e) {
            // Log del error
            Log::error('Error al obtener detalle de noticia: ' . $e->getMessage(), [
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
            Log::error('Error al obtener últimas noticias: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            abort(500, 'Error al obtener las noticias');
        }
    }
}
