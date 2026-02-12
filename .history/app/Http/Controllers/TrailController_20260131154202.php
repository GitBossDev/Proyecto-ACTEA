<?php

declare(strict_types=1);

namespace App\Http\Controllers;

/**
 * Controlador para la gestión de rutas/senderos de senderismo
 * 
 * Maneja las peticiones HTTP relacionadas con los trails:
 * - Listado de rutas
 * - Detalle de una ruta específica
 * - API endpoints para el mapa interactivo
 */
class TrailController extends Controller
{

    public function data()
    {
        $trails = [
            [
                'id' => 1,
                'nombre' => 'Circular Alto Campoo',
                'descripcion' => 'Ruta circular completa por la estación. Recorrido clásico pasando por Tres Mares.',
                'dificultad' => 'media',
                'duracion' => '4h 00m', // Calculado según los tiempos de tu GPX (09:39 a 13:40)
                'distancia_km' => 6.5,    // Aprox. según los puntos

                // COORDENADAS EXACTAS DEL INICIO DE TU GPX
                'lat_inicio' => 43.038083,
                'lng_inicio' => -4.372614,

                // LA RUTA AL ARCHIVO NUEVO
                'gpx_url' => asset('assets/gpx/circular-alto-campoo.gpx'),

                'imagen_url' => asset('assets/img/herorutas.jpg')
            ]
        ];

        return response()->json($trails);
    }
}
