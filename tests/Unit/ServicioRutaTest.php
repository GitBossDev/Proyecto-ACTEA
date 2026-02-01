<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ServicioRuta;
use Tests\TestCase;

/**
 * Pruebas unitarias del servicio de rutas (análisis GPX)
 *
 * - analizarGpx() con archivo existente devuelve datos calculados
 * - analizarGpx() con archivo inexistente devuelve null
 */
class ServicioRutaTest extends TestCase
{
    private ServicioRuta $servicio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->servicio = new ServicioRuta();
    }

    public function test_analizar_gpx_con_archivo_existente_devuelve_datos(): void
    {
        $resultado = $this->servicio->analizarGpx('circular-alto-campoo.gpx');

        $this->assertNotNull($resultado);
        $this->assertIsArray($resultado);
        $this->assertArrayHasKey('lat_inicio', $resultado);
        $this->assertArrayHasKey('lng_inicio', $resultado);
        $this->assertArrayHasKey('distancia_km', $resultado);
        $this->assertArrayHasKey('duracion_texto', $resultado);
        $this->assertArrayHasKey('duracion_minutos', $resultado);
        $this->assertGreaterThan(0, $resultado['distancia_km']);
    }

    public function test_analizar_gpx_con_archivo_inexistente_devuelve_null(): void
    {
        $resultado = $this->servicio->analizarGpx('no-existe.gpx');

        $this->assertNull($resultado);
    }
}
