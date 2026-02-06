<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PointOfInterestDetailResource;
use App\Models\PointOfInterest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API Controller para Puntos de Interés
 * 
 * Proporciona endpoints REST para consultar puntos de interés con soporte multiidioma
 */
class PointOfInterestController extends Controller
{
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
            \Log::error('Error al incrementar visitas de punto de interés: ' . $e->getMessage(), [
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
