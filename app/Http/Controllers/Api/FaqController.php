<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FaqResource;
use App\Models\Faq;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * API Controller para Preguntas Frecuentes
 * 
 * Proporciona endpoints REST para consultar FAQs
 * con soporte multiidioma (español/inglés) y agrupación por categorías
 */
class FaqController extends Controller
{
    /**
     * Lista de FAQs publicadas agrupadas por categoría
     * 
     * Endpoint: GET /api/faqs
     * 
     * Query params:
     * - lang: es|en (default: es)
     * 
     * Retorna FAQs agrupadas por categoría en el orden configurado
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        // Validar parámetros
        $validated = $request->validate([
            'lang' => 'sometimes|string|in:es,en',
        ]);

        $lang = $validated['lang'] ?? 'es';

        try {
            // Obtener FAQs publicadas ordenadas
            $query = Faq::published()->ordered();
            
            // Filtrar por idioma disponible
            if ($lang === 'en') {
                // Solo mostrar FAQs que tienen pregunta, respuesta Y categoría en inglés
                $query->whereNotNull('question_en')
                      ->whereNotNull('answer_en')
                      ->whereNotNull('category_en')
                      ->where('question_en', '!=', '')
                      ->where('answer_en', '!=', '')
                      ->where('category_en', '!=', '');
            }
            
            $faqs = $query->get();
            
            // Agrupar por categoría
            $grouped = $faqs->groupBy($lang === 'en' ? 'category_en' : 'category')
                           ->map(function ($categoryFaqs, $categoryName) use ($lang) {
                               return [
                                   'category' => $categoryName,
                                   'category_order' => $categoryFaqs->first()->category_order,
                                   'questions' => FaqResource::collection($categoryFaqs)
                               ];
                           })
                           ->sortBy('category_order')
                           ->values();

            return response()->json([
                'data' => $grouped,
                'meta' => [
                    'total_categories' => $grouped->count(),
                    'total_faqs' => $faqs->count(),
                    'locale' => $lang,
                ]
            ]);
            
        } catch (\Exception $e) {
            // Log del error
            \Log::error('Error al obtener FAQs: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'error' => 'Error al obtener las preguntas frecuentes',
                'message' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Lista de categorías disponibles con conteo de FAQs
     * 
     * Endpoint: GET /api/faqs/categories
     * 
     * Query params:
     * - lang: es|en (default: es)
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function categories(Request $request): JsonResponse
    {
        // Validar parámetros
        $validated = $request->validate([
            'lang' => 'sometimes|string|in:es,en',
        ]);

        $lang = $validated['lang'] ?? 'es';

        try {
            $query = Faq::published();
            
            // Filtrar por idioma disponible
            if ($lang === 'en') {
                $query->whereNotNull('question_en')
                      ->whereNotNull('answer_en')
                      ->whereNotNull('category_en')
                      ->where('question_en', '!=', '')
                      ->where('answer_en', '!=', '')
                      ->where('category_en', '!=', '');
            }
            
            $categoryField = $lang === 'en' ? 'category_en' : 'category';
            
            // Obtener categorías con conteo
            $categories = $query->select($categoryField, 'category_order')
                                ->selectRaw('COUNT(*) as count')
                                ->groupBy($categoryField, 'category_order')
                                ->orderBy('category_order')
                                ->get()
                                ->map(function ($item) use ($categoryField) {
                                    return [
                                        'name' => $item->{$categoryField},
                                        'count' => $item->count,
                                        'order' => $item->category_order,
                                    ];
                                });

            return response()->json([
                'data' => $categories,
                'meta' => [
                    'total_categories' => $categories->count(),
                    'locale' => $lang,
                ]
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Error al obtener categorías de FAQs: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'error' => 'Error al obtener las categorías',
                'message' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }
}
