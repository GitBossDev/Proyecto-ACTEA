<?php

namespace App\Http\Controllers;

use App\Models\Route;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Página de inicio: hero, rutas destacadas (API routes), novedades.
     */
    public function index(): View
    {
        $rutasDestacadas = Route::published()
            ->with(['resources'])
            ->inRandomOrder()
            ->limit(5)
            ->get();

        $noticias = [
            [
                'titulo' => 'Apertura de temporada invernal',
                'fecha' => '04 NOV 2025',
                'img' => 'assets/img/novedad1.jpg',
                'extracto' => 'La estación prepara sus pistas con espesores de hasta 1 metro...'
            ],
            [
                'titulo' => 'Nueva ruta guiada nocturna',
                'fecha' => '28 OCT 2025',
                'img' => 'assets/img/novedad2.jpg',
                'extracto' => 'Descubre el cielo estrellado de Alto Campoo con nuestros guías...'
            ],
            [
                'titulo' => 'Taller de fotografía de naturaleza',
                'fecha' => '15 OCT 2025',
                'img' => 'assets/img/novedad3.jpg',
                'extracto' => 'Aprende a capturar la fauna local este fin de semana...'
            ]
        ];

        return view('pages.inicio', compact('rutasDestacadas', 'noticias'));
    }
}
