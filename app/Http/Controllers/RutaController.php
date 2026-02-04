<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Controlador para las páginas públicas de rutas de senderismo.
 *
 * - index(): Vista del mapa de rutas (datos vía API GET /api/routes en el frontend).
 * - show(): Vista de detalle de una ruta por slug (datos vía API GET /api/routes/{slug} en el frontend).
 */
class RutaController extends Controller
{
    /**
     * Muestra la página del mapa de rutas.
     */
    public function index(): View
    {
        return view('pages.rutas');
    }

    /**
     * Muestra la página de detalle de una ruta por slug.
     */
    public function show(string $slug): View
    {
        return view('pages.ruta-detalle', ['slug' => $slug]);
    }
}
