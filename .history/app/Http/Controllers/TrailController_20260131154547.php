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







    private function procesarGpx($filename)
    {
        $path = public_path('assets/gpx/' . $filename);

        // 1. Verificamos si el archivo existe para no romper la web
        if (!file_exists($path)) {
            return null;
        }

        // 2. Leemos el XML (PHP tiene funciones nativas muy rápidas para esto)
        $xml = simplexml_load_file($path);

        // 3. Obtenemos el primer punto (trkpt) del primer segmento (trkseg)
        // La estructura del GPX estándar es: gpx -> trk -> trkseg -> trkpt
        $primerPunto = $xml->trk->trkseg->trkpt[0];

        return [
            'lat' => (float) $primerPunto['lat'],
            'lng' => (float) $primerPunto['lon'],
            // Si quisieras, aquí podrías calcular distancia total sumando puntos,
            // pero por eficiencia, mejor leer solo el inicio ahora.
        ];
    }
}
