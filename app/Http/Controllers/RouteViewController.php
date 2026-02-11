<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Route;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Controlador para acciones web relacionadas con rutas (uso de sesión).
 *
 * incrementarVisitas: registra una visita por sesión; la respuesta JSON
 * (counted, etc.) es solo para consumo técnico, no se muestra en el front.
 */
class RouteViewController extends Controller
{
    /**
     * Clave de sesión para almacenar las rutas vistas
     * Solo se usa en la ruta web /rutas/{slug}/view
     * No se usa en la API
     * Session key viewed es un array de slugs de las rutas vistas
     * Si la ruta ya esta vista, se devuelve counted: false y no se incrementa el contador de visitas
     * Si la ruta no esta vista, se incrementa el contador de visitas y se guarda el slug en sesión
     * Se devuelve counted: true y el contador de visitas actualizado
     * 
     */
    private const SESSION_KEY_VIEWED = 'route_views';

    /**
     * Incrementa el contador de visitas de una ruta una sola vez por sesión.
     *
     * Ruta: POST /rutas/{slug}/view
     * Nombre: rutas.view
     *
     * Si la sesión ya tiene registrado este slug, no se incrementa (respuesta counted: false).
     * En caso contrario se incrementa views_count y se guarda el slug en sesión.
     * Respuesta JSON solo para desarrolladores; el front no muestra mensajes.
     *
     * @param Request $request
     * @param string $slug Slug de la ruta
     * @return JsonResponse
     */
    public function incrementarVisitas(Request $request, string $slug): JsonResponse
    {
        $viewed = $request->session()->get(self::SESSION_KEY_VIEWED, []);

        if (in_array($slug, $viewed, true)) {
            return response()->json([
                'counted' => false,
            ], 200);
        }

        $route = Route::where('slug', $slug)->published()->first();

        if (!$route) {
            return response()->json([
                'message' => 'Ruta no encontrada',
                'error' => 'NOT_FOUND',
            ], 404);
        }

        $route->increment('views_count');
        $viewed = $request->session()->get(self::SESSION_KEY_VIEWED, []);
        $viewed[] = $slug;
        $request->session()->put(self::SESSION_KEY_VIEWED, $viewed);

        return response()->json([
            'counted' => true,
            'views_count' => $route->fresh()->views_count,
        ], 200);
    }
}
