<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Ruta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controlador para la página y datos de rutas/senderos
 *
 * - index(): Devuelve la vista de la página de rutas (mapa interactivo).
 * - datos(): Devuelve JSON con las rutas para el mapa (lectura desde BD).
 */
class RutaController extends Controller
{
    /**
     * Muestra la página de rutas con el mapa interactivo.
     */
    public function index(): View
    {
        return view('pages.rutas');
    }

    /**
     * Devuelve las rutas en JSON para el mapa (Fetch desde el front).
     *
     * Opcionalmente aplica filtros por dificultad y duración si se pasan
     * como query params.
     */
    public function datos(Request $request): JsonResponse
    {
        $consulta = Ruta::select([
            'id',
            'nombre',
            'descripcion',
            'dificultad',
            'duracion',
            'duracion_minutos',
            'distancia_km',
            'lat_inicio',
            'lng_inicio',
            'imagen_url',
            'gpx_url',
        ]);

        if ($request->filled('dificultad') && $request->dificultad !== 'todas') {
            $consulta->porDificultad($request->dificultad);
        }

        if ($request->filled('duracion') && $request->duracion !== 'todas') {
            $consulta->porDuracion($request->duracion);
        }

        $rutas = $consulta->get();

        $rutas->transform(function ($ruta) {
            $ruta->imagen_url = $ruta->imagen_url ? asset($ruta->imagen_url) : null;
            $ruta->gpx_url = $ruta->gpx_url ? asset($ruta->gpx_url) : null;

            return $ruta;
        });

        return response()->json($rutas);
    }
}
