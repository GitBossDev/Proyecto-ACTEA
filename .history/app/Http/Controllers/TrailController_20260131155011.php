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
        // SIMULACIÓN DE LA BASE DE DATOS DEL CMS
        // En el futuro, esto será: Trail::all()
        // El administrador solo ha subido el archivo y elegido la foto/dificultad.
        $entradasCms = [
            [
                'id' => 1,
                'archivo' => 'circular-alto-campoo.gpx',
                'img' => 'herorutas.jpg',
                'dificultad' => 'media' // Esto es subjetivo, mejor definirlo a mano
            ],
            // Puedes añadir aquí otro archivo si quieres probar
        ];

        $rutasFinales = [];

        foreach ($entradasCms as $entrada) {
            // 1. Procesamos el archivo "crudo"
            $datosAutomaticos = $this->procesarGpx($entrada['archivo']);

            if (!$datosAutomaticos) continue; // Si falla, saltamos

            // 2. Mezclamos los datos automáticos con los manuales del CMS
            // array_merge sobreescribe si hay claves duplicadas, pero aquí son distintas
            $rutasFinales[] = array_merge($datosAutomaticos, [
                'id' => $entrada['id'],
                'dificultad' => $entrada['dificultad'],
                'imagen_url' => asset('assets/img/' . $entrada['img'])
            ]);
        }

        return response()->json($rutasFinales);
    }






    /**
     * Motor que analiza el GPX y devuelve todas las estadísticas calculadas.
     */
    private function procesarGpx($filename)
    {
        $path = public_path('assets/gpx/' . $filename);

        if (!file_exists($path)) {
            return null;
        }

        $xml = simplexml_load_file($path);

        // 1. Datos Básicos
        // Forzamos el cast a (string) o (float) porque SimpleXML devuelve objetos
        $nombre = (string) $xml->trk->name;

        // Si no hay descripción en el GPX, la dejamos vacía o ponemos una por defecto
        $descripcion = (string) $xml->trk->desc;

        // 2. Coordenadas de Inicio
        $puntos = $xml->trk->trkseg->trkpt;
        $inicio = $puntos[0];

        // 3. Bucle Matemático: Calcular Distancia y Duración
        $distanciaTotal = 0;
        $tiempoInicio = strtotime((string) $inicio->time);
        $tiempoFin = $tiempoInicio;

        // Radio de la Tierra para fórmula Haversine
        $radioTierra = 6371;

        // Recorremos los puntos para sumar distancias
        for ($i = 0; $i < count($puntos) - 1; $i++) {
            $lat1 = (float) $puntos[$i]['lat'];
            $lon1 = (float) $puntos[$i]['lon'];
            $lat2 = (float) $puntos[$i + 1]['lat'];
            $lon2 = (float) $puntos[$i + 1]['lon'];

            // Fórmula de Haversine (Distancia entre dos coordenadas)
            $dLat = deg2rad($lat2 - $lat1);
            $dLon = deg2rad($lon2 - $lon1);

            $a = sin($dLat / 2) * sin($dLat / 2) +
                cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
                sin($dLon / 2) * sin($dLon / 2);

            $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
            $distanciaTotal += $radioTierra * $c;

            // Actualizamos el tiempo del último punto
            if (isset($puntos[$i + 1]->time)) {
                $tiempoFin = strtotime((string) $puntos[$i + 1]->time);
            }
        }

        // 4. Formatear Resultados

        // Duración: Diferencia entre el último y primer punto
        $duracionSegundos = $tiempoFin - $tiempoInicio;
        $horas = floor($duracionSegundos / 3600);
        $minutos = floor(($duracionSegundos % 3600) / 60);

        // Si el GPX no tiene tiempos (a veces pasa), poner "N/A"
        $duracionTexto = ($duracionSegundos > 0) ? "{$horas}h {$minutos}m" : "Sin datos";

        return [
            'nombre' => $nombre ?: 'Ruta sin nombre', // Fallback si está vacío
            'descripcion' => $descripcion ?: 'Ruta importada automáticamente.',
            'lat_inicio' => (float) $inicio['lat'],
            'lng_inicio' => (float) $inicio['lon'],
            'distancia_km' => round($distanciaTotal, 2), // Redondeamos a 2 decimales
            'duracion' => $duracionTexto,
            // Devolvemos la URL ya preparada para que el mapa la use
            'gpx_url' => asset('assets/gpx/' . $filename)
        ];
    }
}
