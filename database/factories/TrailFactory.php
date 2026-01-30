<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Trail;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory para generar trails de prueba
 * 
 * Genera datos falsos realistas para testing:
 * - Nombres de rutas
 * - Descripciones
 * - Valores de distancia/elevación
 */
class TrailFactory extends Factory
{
    protected $model = Trail::class;

    // TODO: Implementar método definition()
}
