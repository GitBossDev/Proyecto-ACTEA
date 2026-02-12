<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PointOfInterestDetailResource;
use App\Http\Resources\PointOfInterestResource;
use App\Models\PointOfInterest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Log;

/**
 * API Controller para Puntos de Interés
 * 
 * Proporciona endpoints REST para consultar puntos de interés con soporte multiidioma
 */
class PointOfInterestController extends Controller
{
    /**
     * Listado de puntos de interés ordenados por visitas (paginado)
     * 
     * Endpoint: GET /api/points-of-interest
     * 
     * Retorna todos los puntos de interés publicados ordenados por:
     * 1. Número de visitas (descendente)
     * 2. Nombre alfabético (ascendente) como criterio de desempate
     * 
     * Query params:
     * - lang: es|en (default: es)
     * - per_page: int (default: 10, max: 50)
     * - page: int (default: 1)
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
                'per_page' => 'sometimes|integer|min:1|max:50',
                'page' => 'sometimes|integer|min:1',
            ]);

            $lang = $validated['lang'] ?? 'es';
            $perPage = $validated['per_page'] ?? 10;

            // Obtener puntos de interés publicados
            $query = PointOfInterest::published();

            // Filtrar por idioma inglés solo si tiene traducción
            if ($lang === 'en') {
                $query->whereNotNull('description_en')
                      ->where('description_en', '!=', '');
            }

            // Ordenar por visitas (descendente) y luego alfabéticamente
            $query->orderBy('views_count', 'desc')
                  ->orderBy('name', 'asc');

            // Paginar resultados
            $pointsOfInterest = $query->paginate($perPage);

            // Transformar con Resource personalizado
            return PointOfInterestResource::collection($pointsOfInterest)
                ->additional([
                    'meta' => [
                        'locale' => $lang,
                        'total' => $pointsOfInterest->total(),
                        'per_page' => $pointsOfInterest->perPage(),
                        'current_page' => $pointsOfInterest->currentPage(),
                        'last_page' => $pointsOfInterest->lastPage(),
                        'links' => $pointsOfInterest->linkCollection()->toArray(),
                    ],
                ]);

        } catch (\Exception $e) {
            Log::error('Error al obtener listado de puntos de interés', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'Error al obtener los puntos de interés',
                'error' => 'INTERNAL_ERROR',
            ], 500);
        }
    }

    /**
     * Detalle completo de punto de interés para página individual
     * 
     * Endpoint: GET /api/points-of-interest/{slug}
     * 
     * Retorna:
     * - Nombre, descripción, imagen principal
     * - Latitud y longitud
     * - URL de YouTube (si está disponible)
     * - URL de audio (si está disponible)
     * 
     * Query params:
     * - lang: es|en (default: es)
     * 
     * @param Request $request
     * @param string $slug Slug del punto de interés
     * @return PointOfInterestDetailResource|JsonResponse
     */
    public function show(Request $request, string $slug): PointOfInterestDetailResource|JsonResponse
    {
        try {
            // Validar parámetros
            $validated = $request->validate([
                'lang' => 'sometimes|string|in:es,en',
            ]);

            $lang = $validated['lang'] ?? 'es';

            // Buscar punto de interés por slug
            $query = PointOfInterest::where('slug', $slug)
                ->published()
                ->with(['resources', 'routes.resources']);

            // Si se solicita inglés, verificar que tenga traducción
            if ($lang === 'en') {
                $query->whereNotNull('description_en')
                      ->where('description_en', '!=', '');
            }

            $pointOfInterest = $query->first();

            if (!$pointOfInterest) {
                $message = $lang === 'en' 
                    ? 'Point of interest not found or translation unavailable' 
                    : 'Punto de interés no encontrado o sin traducción disponible';
                    
                return response()->json([
                    'message' => $message,
                    'error' => 'NOT_FOUND',
                ], 404);
            }

            return new PointOfInterestDetailResource($pointOfInterest);

        } catch (\Exception $e) {
            \Log::error('Error al obtener detalle de punto de interés: ' . $e->getMessage(), [
                'slug' => $slug,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'message' => 'Error al obtener el punto de interés',
                'error' => 'INTERNAL_ERROR',
            ], 500);
        }
    }

    /**
     * Incrementar contador de visitas de un punto de interés
     * 
     * Endpoint: POST /api/points-of-interest/{slug}/view
     * 
     * Incrementa en 1 el contador views_count del punto de interés.
     * No requiere autenticación. Sin distinción de idiomas.
     * 
     * @param string $slug Slug del punto de interés
     * @return JsonResponse
     */
    public function incrementView(string $slug): JsonResponse
    {
        try {
            // Buscar punto de interés publicado por slug
            $pointOfInterest = PointOfInterest::where('slug', $slug)
                ->published()
                ->first();

            if (!$pointOfInterest) {
                return response()->json([
                    'message' => 'Punto de interés no encontrado',
                    'error' => 'NOT_FOUND',
                ], 404);
            }

            // Incrementar contador de visitas
            $pointOfInterest->increment('views_count');

            return response()->json([
                'message' => 'Visita registrada exitosamente',
                'data' => [
                    'slug' => $pointOfInterest->slug,
                    'views_count' => $pointOfInterest->fresh()->views_count,
                ],
            ], 200);

        } catch (\Exception $e) {
            Log::error('Error al incrementar visitas de punto de interés: ' . $e->getMessage(), [
                'slug' => $slug,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'message' => 'Error al registrar visita',
                'error' => 'INTERNAL_ERROR',
            ], 500);
        }
    }
}
