<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityCategoryResource;
use App\Http\Resources\ActivityCategoryDetailResource;
use App\Models\ActivityCategory;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ActivityCategoryController extends Controller
{
    /**
     * Lista de categorías de actividades ordenadas
     * 
     * Retorna todas las categorías publicadas ordenadas según
     * el orden configurado en el CMS
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'lang' => 'sometimes|string|in:es,en',
        ]);

        $lang = $request->input('lang', 'es');

        try {
            $query = ActivityCategory::published()
                ->ordered();

            // Filtrar por idioma inglés solo si tiene descripción
            if ($lang === 'en') {
                $query->whereNotNull('description_en')
                    ->where('description_en', '!=', '');
            }

            $categories = $query->get();

            return response()->json([
                'data' => ActivityCategoryResource::collection($categories)->additional([
                    'locale' => $lang,
                ]),
                'meta' => [
                    'total' => $categories->count(),
                    'locale' => $lang,
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Error al obtener categorías de actividades', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'Error al obtener las categorías',
                'error' => 'SERVER_ERROR',
            ], 500);
        }
    }

    /**
     * Detalle de categoría con sus actividades
     * 
     * Retorna información completa de la categoría y lista
     * de actividades relacionadas ordenadas
     */
    public function show(Request $request, string $slug): JsonResponse
    {
        $request->validate([
            'lang' => 'sometimes|string|in:es,en',
        ]);

        $lang = $request->input('lang', 'es');

        try {
            $query = ActivityCategory::where('slug', $slug)
                ->published()
                ->with(['publishedActivities' => function ($query) {
                    $query->orderBy('order');
                }]);

            // Filtrar por idioma inglés
            if ($lang === 'en') {
                $query->whereNotNull('description_en')
                    ->where('description_en', '!=', '');
            }

            $category = $query->first();

            if (!$category) {
                return response()->json([
                    'message' => 'Categoría no encontrada',
                    'error' => 'NOT_FOUND',
                ], 404);
            }

            // Filtrar actividades por idioma si es inglés
            if ($lang === 'en') {
                $category->setRelation(
                    'publishedActivities',
                    $category->publishedActivities->filter(function ($activity) {
                        return !empty($activity->description_en);
                    })
                );
            }

            return response()->json([
                'data' => new ActivityCategoryDetailResource($category, $lang),
            ]);

        } catch (\Exception $e) {
            Log::error('Error al obtener detalle de categoría', [
                'slug' => $slug,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'Error al obtener la categoría',
                'error' => 'SERVER_ERROR',
            ], 500);
        }
    }
}
