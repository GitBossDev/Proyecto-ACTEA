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
        // 1. LISTA DE DEFINICIONES (Solo lo que cambia)
        // Aquí es donde añadirás nuevos GPX en el futuro. ¡Es muy fácil!
        $definiciones = [
            [
                'id' => 1,
                'nombre' => 'Circular Alto Campoo',
                'archivo' => 'circular-alto-campoo.gpx', // Nombre del archivo físico
                'img' => 'herorutas.jpg',
                'dificultad' => 'media',
                'duracion' => '4h 00m',
                'distancia' => 6.5,
                'descripcion' => 'Ruta circular completa por la estación pasando por Tres Mares.'
            ],
            // [
            //    'id' => 2,
            //    'nombre' => 'Otra Ruta Nueva',
            //    'archivo' => 'ruta-nueva.gpx', ...
            // ]
        ];

        $rutasProcesadas = [];

        // 2. BUCLE AUTOMÁTICO (La Maquinaria)
        foreach ($definiciones as $def) {
            // Llamamos al helper para sacar coordenadas
            $meta = $this->procesarGpx($def['archivo']);

            // Si el archivo no existe, saltamos esta ruta para que no de error
            if (!$meta) continue;

            // Construimos el objeto final mezclando datos manuales + automáticos
            $rutasProcesadas[] = [
                'id' => $def['id'],
                'nombre' => $def['nombre'],
                'descripcion' => $def['descripcion'],
                'dificultad' => $def['dificultad'],
                'duracion' => $def['duracion'],
                'distancia_km' => $def['distancia'],

                // DATOS AUTOMÁTICOS
                'lat_inicio' => $meta['lat'],
                'lng_inicio' => $meta['lng'],
                'gpx_url' => asset('assets/gpx/' . $def['archivo']),
                'imagen_url' => asset('assets/img/' . $def['img'])
            ];
        }

        return response()->json($rutasProcesadas);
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
