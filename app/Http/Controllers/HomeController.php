<?php

namespace App\Http\Controllers;

use App\Models\Ruta; 
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        // 1. Obtenemos rutas destacadas (ej: las de dificultad 'media' o aleatorias)
        // Si tienes un campo 'destacada' en la BBDD úsalo, si no, cogemos 5 random.
        $rutasDestacadas = Ruta::inRandomOrder()->limit(5)->get();

        // 2. Simulamos noticias (Aquí se conectará con el Modelo de Noticias en el futuro)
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