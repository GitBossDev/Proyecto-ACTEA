<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Ruta;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fábrica para generar rutas de prueba (tests y desarrollo)
 */
class RutaFactory extends Factory
{
    protected $model = Ruta::class;

    public function definition(): array
    {
        return [
            'nombre' => fake()->words(3, true),
            'descripcion' => fake()->paragraph(),
            'dificultad' => fake()->randomElement(['baja', 'media', 'alta']),
            'duracion' => fake()->randomElement(['1h 00m', '2h 30m', '4h 00m']),
            'duracion_minutos' => fake()->randomElement([60, 150, 240]),
            'distancia_km' => fake()->randomFloat(2, 1, 15),
            'lat_inicio' => 43.0 + fake()->randomFloat(4, 0, 0.1),
            'lng_inicio' => -4.3 - fake()->randomFloat(4, 0, 0.1),
            'imagen_url' => 'assets/img/herorutas.jpg',
            'gpx_url' => null,
        ];
    }
}
