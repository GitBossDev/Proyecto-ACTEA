<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modelo Eloquent para rutas/senderos de senderismo
 * 
 * Representa un trail con sus propiedades:
 * - Nombre, descripción, dificultad
 * - Archivo GPX asociado
 * - Distancia, elevación, duración estimada
 * 
 * Nota: Se usa Trail en lugar de Route para evitar conflictos
 * con la fachada Route de Laravel
 */
class Trail extends Model
{
    use HasFactory, SoftDeletes;

    // TODO: Definir $fillable, $casts y relaciones
}
