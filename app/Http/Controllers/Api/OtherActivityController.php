<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OtherActivityDetailResource;
use App\Models\OtherActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\JsonResponse;

class OtherActivityController extends Controller
{
    /**
     * Detalle de una actividad específica
     * 
     * Retorna información completa de la actividad incluyendo
     * su categoría relacionada
     */
    public function show(Request $request, string $slug): JsonResponse
    {
        $request->validate([
            'lang' => 'sometimes|string|in:es,en',
        ]);

        $lang = $request->input('lang', 'es');

        try {
            $query = OtherActivity::where('slug', $slug)
                ->published();

            // Filtrar por idioma inglés
            if ($lang === 'en') {
                $query->whereNotNull('description_en')
                    ->where('description_en', '!=', '');
            }

            $activity = $query->first();

            if (!$activity) {
                return response()->json([
                    'message' => 'Actividad no encontrada',
                    'error' => 'NOT_FOUND',
                ], 404);
            }

            return response()->json([
                'data' => new OtherActivityDetailResource($activity, $lang),
            ]);

        } catch (\Exception $e) {
            Log::error('Error al obtener detalle de actividad', [
                'slug' => $slug,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'Error al obtener la actividad',
                'error' => 'SERVER_ERROR',
            ], 500);
        }
    }
}
