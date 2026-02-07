<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\RouteDetailResource;
use App\Http\Resources\RouteListResource;
use App\Http\Resources\RouteModalResource;
use App\Models\Route;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * API Controller para Rutas
 * 
 * Proporciona endpoints REST para consultar rutas con soporte multiidioma
 */
class RouteController extends Controller
{
    /**
     * Lista de rutas publicadas para mapa inicial
     * 
     * Endpoint: GET /api/routes
     * 
     * Retorna:
     * - ID, nombre, slug
     * - Latitud/longitud inicial (para marcadores en mapa)
     * - Dificultad (para colorear marcadores)
     * - Duración en minutos (para filtros)
     * 
     * Query params:
     * - lang: es|en (default: es)
     * - difficulty: facil|moderada|dificil (opcional)
     * - max_duration: int (filtrar rutas <= X minutos)
     * 
     * @param Request $request
     * @return AnonymousResourceCollection|JsonResponse
     */
    public function index(Request $request): AnonymousResourceCollection|JsonResponse
    {
        try {
            // Validar parámetros
            $validated = $request->validate([
                'lang' => 'sometimes|string|in:es,en',
                'difficulty' => 'sometimes|string|in:facil,moderada,dificil',
                'max_duration' => 'sometimes|integer|min:1',
            ]);

            $lang = $validated['lang'] ?? 'es';

            // Obtener rutas publicadas
            $query = Route::published()
                ->with(['resources'])
                ->orderBy('name');

            // Filtrar por idioma disponible
            if ($lang === 'en') {
                $query->whereNotNull('description_en')
                      ->where('description_en', '!=', '');
            }

            // Filtrar por dificultad si se especifica
            if (isset($validated['difficulty'])) {
                $query->byDifficulty($validated['difficulty']);
            }

            // Filtrar por duración máxima si se especifica
            if (isset($validated['max_duration'])) {
                $query->where('duration_minutes', '<=', $validated['max_duration']);
            }

            $routes = $query->get();

            return RouteListResource::collection($routes)
                ->additional([
                    'meta' => [
                        'total' => $routes->count(),
                        'locale' => $lang,
                    ]
                ]);

        } catch (\Exception $e) {
            \Log::error('Error al obtener listado de rutas: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'message' => 'Error al obtener las rutas',
                'error' => 'INTERNAL_ERROR',
            ], 500);
        }
    }

    /**
     * Detalle de ruta para modal (por ID)
     * 
     * Endpoint: GET /api/routes/{id}/modal
     * 
     * Retorna:
     * - Nombre, slug, imagen preview
     * - Distancia, duración, dificultad
     * - URL archivo GPX (para dibujar en mapa)
     * - Puntos de interés relacionados (nombre, slug, imagen, lat/lng, orden)
     * 
     * Query params:
     * - lang: es|en (default: es)
     * 
     * @param Request $request
     * @param int $id ID de la ruta
     * @return RouteModalResource|JsonResponse
     */
    public function showModal(Request $request, int $id): RouteModalResource|JsonResponse
    {
        try {
            // Validar parámetros
            $validated = $request->validate([
                'lang' => 'sometimes|string|in:es,en',
            ]);

            $lang = $validated['lang'] ?? 'es';

            // Buscar ruta por ID
            $query = Route::where('id', $id)
                ->published()
                ->with([
                    'resources',
                    'pointsOfInterest' => function ($query) {
                        $query->published()
                            ->with(['resources'])
                            ->orderByPivot('order');
                    }
                ]);

            // Si se solicita inglés, verificar que tenga traducción
            if ($lang === 'en') {
                $query->whereNotNull('description_en')
                      ->where('description_en', '!=', '');
            }

            $route = $query->first();

            if (!$route) {
                $message = $lang === 'en' 
                    ? 'Route not found or translation unavailable' 
                    : 'Ruta no encontrada o sin traducción disponible';
                    
                return response()->json([
                    'message' => $message,
                    'error' => 'NOT_FOUND',
                ], 404);
            }

            return new RouteModalResource($route);

        } catch (\Exception $e) {
            \Log::error('Error al obtener detalle modal de ruta: ' . $e->getMessage(), [
                'id' => $id,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'message' => 'Error al obtener la ruta',
                'error' => 'INTERNAL_ERROR',
            ], 500);
        }
    }

    /**
     * Detalle completo de ruta para página individual (por slug)
     * 
     * Endpoint: GET /api/routes/{slug}
     * 
     * Retorna toda la información de la ruta:
     * - Nombre, descripción, imagen principal
     * - Estadísticas completas (distancia, duración, elevación, altitud)
     * - URLs de archivos PDF y GPX
     * - Puntos de interés ordenados (nombre, slug, imagen preview)
     * 
     * Query params:
     * - lang: es|en (default: es)
     * 
     * @param Request $request
     * @param string $slug Slug de la ruta
     * @return RouteDetailResource|JsonResponse
     */
    public function show(Request $request, string $slug): RouteDetailResource|JsonResponse
    {
        try {
            // Validar parámetros
            $validated = $request->validate([
                'lang' => 'sometimes|string|in:es,en',
            ]);

            $lang = $validated['lang'] ?? 'es';

            // Buscar ruta por slug
            $query = Route::where('slug', $slug)
                ->published()
                ->with([
                    'resources',
                    'pointsOfInterest' => function ($query) {
                        $query->published()
                            ->with(['resources'])
                            ->orderByPivot('order');
                    }
                ]);

            // Si se solicita inglés, verificar que tenga traducción
            if ($lang === 'en') {
                $query->whereNotNull('description_en')
                      ->where('description_en', '!=', '');
            }

            $route = $query->first();

            if (!$route) {
                $message = $lang === 'en' 
                    ? 'Route not found or translation unavailable' 
                    : 'Ruta no encontrada o sin traducción disponible';
                    
                return response()->json([
                    'message' => $message,
                    'error' => 'NOT_FOUND',
                ], 404);
            }

            return new RouteDetailResource($route);

        } catch (\Exception $e) {
            \Log::error('Error al obtener detalle de ruta: ' . $e->getMessage(), [
                'slug' => $slug,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'message' => 'Error al obtener la ruta',
                'error' => 'INTERNAL_ERROR',
            ], 500);
        }
    }

    /**
     * Incrementar contador de visitas de una ruta
     * 
     * Endpoint: POST /api/routes/{slug}/view
     * 
     * Incrementa en 1 el contador views_count de la ruta.
     * No requiere autenticación. Sin distinción de idiomas.
     * 
     * @param string $slug Slug de la ruta
     * @return JsonResponse
     */
    public function incrementView(string $slug): JsonResponse
    {
        try {
            // Buscar ruta publicada por slug
            $route = Route::where('slug', $slug)
                ->published()
                ->first();

            if (!$route) {
                return response()->json([
                    'message' => 'Ruta no encontrada',
                    'error' => 'NOT_FOUND',
                ], 404);
            }

            // Incrementar contador de visitas
            $route->increment('views_count');

            return response()->json([
                'message' => 'Visita registrada exitosamente',
                'data' => [
                    'slug' => $route->slug,
                    'views_count' => $route->fresh()->views_count,
                ],
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Error al incrementar visitas de ruta: ' . $e->getMessage(), [
                'slug' => $slug,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'message' => 'Error al registrar visita',
                'error' => 'INTERNAL_ERROR',
            ], 500);
        }
    }

    /**
     * Top 5 rutas más visitadas para carrusel destacado
     * 
     * Endpoint: GET /api/routes/featured
     * 
     * Retorna las 5 rutas más visitadas para el carrusel del index.
     * En caso de empate en views_count, ordena alfabéticamente por nombre.
     * 
     * Query params:
     * - lang: es|en (default: es)
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function featured(Request $request): JsonResponse
    {
        try {
            // Validar parámetros
            $validated = $request->validate([
                'lang' => 'sometimes|string|in:es,en',
            ]);

            $lang = $validated['lang'] ?? 'es';

            // Obtener top 5 rutas más visitadas
            $query = Route::published()
                ->with(['resources'])
                ->orderBy('views_count', 'desc')
                ->orderBy('name', 'asc')
                ->limit(5);

            // Filtrar por idioma disponible
            if ($lang === 'en') {
                $query->whereNotNull('description_en')
                      ->where('description_en', '!=', '');
            }

            $routes = $query->get();

            return response()->json([
                'data' => \App\Http\Resources\RouteFeaturedResource::collection($routes),
                'meta' => [
                    'total' => $routes->count(),
                    'locale' => $lang,
                ],
            ]);

        } catch (\Exception $e) {
            \Log::error('Error al obtener rutas destacadas: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'message' => 'Error al obtener las rutas destacadas',
                'error' => 'INTERNAL_ERROR',
            ], 500);
        }
    }
}
