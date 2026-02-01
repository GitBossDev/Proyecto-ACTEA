<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Ruta;
use App\Services\ServicioRuta;
use Illuminate\Database\Seeder;

/**
 * Seeder para poblar la tabla de rutas
 *
 * Crea datos iniciales de rutas para desarrollo. Las que tienen GPX
 * se procesan con ServicioRuta para calcular distancia, duración y
 * coordenadas; las que no tienen GPX se crean con datos manuales.
 */
class RutaSeeder extends Seeder
{
    public function run(): void
    {
        $servicio = new ServicioRuta();

        // Ruta 1: Con GPX real (datos calculados automáticamente)
        $archivoGpx = 'circular-alto-campoo.gpx';
        $datosGpx = $servicio->analizarGpx($archivoGpx);

        Ruta::create([
            'nombre' => 'Circular Alto Campoo',
            'descripcion' => 'Ruta circular completa por la estación. Recorrido clásico pasando por Tres Mares.',
            'dificultad' => 'media',
            'duracion' => $datosGpx['duracion_texto'] ?? '4h 00m',
            'duracion_minutos' => $datosGpx['duracion_minutos'] ?? 240,
            'distancia_km' => $datosGpx['distancia_km'] ?? 6.5,
            'lat_inicio' => $datosGpx['lat_inicio'] ?? 43.038,
            'lng_inicio' => $datosGpx['lng_inicio'] ?? -4.372,
            'imagen_url' => 'assets/img/herorutas.jpg',
            'gpx_url' => 'assets/gpx/' . $archivoGpx,
        ]);

        // Ruta 2: Sin GPX (datos manuales)
        Ruta::create([
            'nombre' => 'Paseo Brañavieja',
            'descripcion' => 'Caminata sencilla ideal para familias.',
            'dificultad' => 'baja',
            'duracion' => '1h 00m',
            'duracion_minutos' => 60,
            'distancia_km' => 2.5,
            'lat_inicio' => 43.034,
            'lng_inicio' => -4.385,
            'imagen_url' => 'assets/img/herorutas.jpg',
            'gpx_url' => null,
        ]);
    }
}
