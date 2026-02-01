<?php

declare(strict_types=1);

namespace App\Services;

use Exception;

/**
 * Servicio de lógica de negocio para rutas/senderos
 *
 * Contiene la lógica separada del controlador:
 * - Carga y procesamiento de archivos GPX
 * - Cálculos de distancia (fórmula de Haversine)
 * - Extracción de coordenadas de inicio y duración
 *
 * Los cálculos se ejecutan UNA SOLA VEZ (al guardar la ruta en Seeder o panel admin),
 * no en cada petición del usuario.
 */
class ServicioRuta
{
    /**
     * Analiza un archivo GPX y extrae datos técnicos automáticamente.
     *
     * @param string $nombreArchivo Nombre del archivo en public/assets/gpx/
     * @return array{lat_inicio: float, lng_inicio: float, distancia_km: float, duracion_texto: string, duracion_minutos: int}|null
     */
    public function analizarGpx(string $nombreArchivo): ?array
    {
        $rutaCompleta = public_path('assets/gpx/' . $nombreArchivo);

        if (!file_exists($rutaCompleta)) {
            return null;
        }

        try {
            $xml = simplexml_load_file($rutaCompleta);

            if ($xml === false) {
                return null;
            }

            $puntos = $xml->trk->trkseg->trkpt ?? null;

            if ($puntos === null || count($puntos) === 0) {
                return null;
            }

            $inicio = $puntos[0];

            $distanciaTotal = 0;
            $radioTierra = 6371; // km

            $tiempoInicio = isset($inicio->time)
                ? strtotime((string) $inicio->time)
                : 0;
            $tiempoFin = $tiempoInicio;

            for ($i = 0; $i < count($puntos) - 1; $i++) {
                $lat1 = (float) $puntos[$i]['lat'];
                $lon1 = (float) $puntos[$i]['lon'];
                $lat2 = (float) $puntos[$i + 1]['lat'];
                $lon2 = (float) $puntos[$i + 1]['lon'];

                $dLat = deg2rad($lat2 - $lat1);
                $dLon = deg2rad($lon2 - $lon1);

                $a = sin($dLat / 2) * sin($dLat / 2) +
                    cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
                    sin($dLon / 2) * sin($dLon / 2);
                $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

                $distanciaTotal += $radioTierra * $c;

                if (isset($puntos[$i + 1]->time)) {
                    $tiempoFin = strtotime((string) $puntos[$i + 1]->time);
                }
            }

            $duracionSegundos = $tiempoFin - $tiempoInicio;
            $horas = floor($duracionSegundos / 3600);
            $minutos = floor(($duracionSegundos % 3600) / 60);

            $duracionTexto = ($duracionSegundos > 0)
                ? "{$horas}h {$minutos}m"
                : 'N/A';

            return [
                'lat_inicio' => (float) $inicio['lat'],
                'lng_inicio' => (float) $inicio['lon'],
                'distancia_km' => round($distanciaTotal, 2),
                'duracion_texto' => $duracionTexto,
                'duracion_minutos' => (int) floor($duracionSegundos / 60),
            ];
        } catch (Exception $e) {
            return null;
        }
    }
}
