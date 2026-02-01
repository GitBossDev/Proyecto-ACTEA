<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Ruta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pruebas del controlador de rutas
 *
 * - Página de rutas (vista)
 * - Endpoint /api/rutas/datos (JSON)
 * - Filtros por dificultad y duración
 */
class RutaControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_pagina_rutas_devuelve_vista(): void
    {
        $respuesta = $this->get(route('rutas.index'));

        $respuesta->assertStatus(200);
        $respuesta->assertViewIs('pages.rutas');
    }

    public function test_endpoint_datos_devuelve_json_rutas(): void
    {
        Ruta::factory()->count(3)->create();

        $respuesta = $this->getJson(route('rutas.datos'));

        $respuesta->assertStatus(200);
        $respuesta->assertJsonStructure([
            '*' => [
                'id',
                'nombre',
                'descripcion',
                'dificultad',
                'duracion',
                'distancia_km',
                'lat_inicio',
                'lng_inicio',
                'imagen_url',
                'gpx_url',
            ],
        ]);
        $this->assertCount(3, $respuesta->json());
    }

    public function test_filtro_dificultad_reduce_resultados(): void
    {
        Ruta::factory()->create(['dificultad' => 'baja']);
        Ruta::factory()->create(['dificultad' => 'alta']);

        $respuesta = $this->getJson(route('rutas.datos', ['dificultad' => 'baja']));

        $respuesta->assertStatus(200);
        $datos = $respuesta->json();
        $this->assertCount(1, $datos);
        $this->assertSame('baja', $datos[0]['dificultad']);
    }

    public function test_filtro_duracion_corta_funciona(): void
    {
        Ruta::factory()->create(['duracion_minutos' => 60]);
        Ruta::factory()->create(['duracion_minutos' => 300]);

        $respuesta = $this->getJson(route('rutas.datos', ['duracion' => 'corta']));

        $respuesta->assertStatus(200);
        $datos = $respuesta->json();
        $this->assertCount(1, $datos);
        $this->assertLessThan(120, $datos[0]['duracion_minutos']);
    }
}
