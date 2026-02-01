<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modelo Eloquent para rutas/senderos de senderismo
 *
 * Representa una ruta con sus propiedades:
 * - Nombre, descripción, dificultad
 * - Archivo GPX asociado
 * - Distancia, duración y coordenadas de inicio (precalculados)
 */
class Ruta extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'rutas';

    /**
     * Campos que se pueden asignar masivamente (create/update).
     */
    protected $fillable = [
        'nombre',
        'descripcion',
        'dificultad',
        'duracion',
        'duracion_minutos',
        'distancia_km',
        'lat_inicio',
        'lng_inicio',
        'imagen_url',
        'gpx_url',
    ];

    /**
     * Conversión de tipos para atributos.
     */
    protected $casts = [
        'distancia_km' => 'decimal:2',
        'duracion_minutos' => 'integer',
        'lat_inicio' => 'decimal:8',
        'lng_inicio' => 'decimal:8',
    ];

    /**
     * Filtra por dificultad (baja, media, alta).
     */
    public function scopePorDificultad($query, string $dificultad): mixed
    {
        return $query->where('dificultad', $dificultad);
    }

    /**
     * Filtra por rango de duración en minutos:
     * - corta: menos de 2h (< 120 min)
     * - media: entre 2h y 4h (120-240 min)
     * - larga: más de 4h (> 240 min)
     */
    public function scopePorDuracion($query, string $rango): mixed
    {
        return match ($rango) {
            'corta' => $query->where('duracion_minutos', '<', 120),
            'media' => $query->whereBetween('duracion_minutos', [120, 240]),
            'larga' => $query->where('duracion_minutos', '>', 240),
            default => $query,
        };
    }
}
