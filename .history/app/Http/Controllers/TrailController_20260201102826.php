<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Trail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controlador para la gestión de rutas/senderos de senderismo
 *
 * Maneja las peticiones HTTP relacionadas con las rutas:
 * - index(): Devuelve la vista de la página de rutas (mapa interactivo).
 * - data(): Devuelve JSON con las rutas para el mapa (lectura ligera desde BD).
 *
 * No procesa GPX aquí: los datos pesados se calculan UNA VEZ al guardar
 * (Seeder o panel admin) y se almacenan en la base de datos.
 */
class TrailController extends Controller
{
    /**
     * Muestra la página de rutas con el mapa interactivo.
     */
    public function index(): View
    {
        return view('pages.rutas');
    }

    /**
     * Devuelve las rutas en JSON para el mapa (Fetch/AJAX).
     *
     * Selecciona solo los campos necesarios para pintar marcadores y el modal.
     * Opcionalmente aplica filtros por dificultad y duración si se pasan
     * como query params (útil si en el futuro se usa filtrado en servidor).
     */
    public function data(Request $request): JsonResponse
    {
        $query = Trail::select([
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
            $query->byDifficulty($request->dificultad);
        }

        if ($request->filled('duracion') && $request->duracion !== 'todas') {
            $query->byDuration($request->duracion);
        }

        $trails = $query->get();

        $trails->transform(function ($trail) {
            $trail->imagen_url = $trail->imagen_url ? asset($trail->imagen_url) : null;
            $trail->gpx_url = $trail->gpx_url ? asset($trail->gpx_url) : null;

            return $trail;
        });

        return response()->json($trails);
    }
}
