<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migración para crear la tabla de rutas/senderos
 *
 * Define la estructura de la tabla rutas con campos para:
 * - Información básica (nombre, descripción, dificultad)
 * - Datos técnicos precalculados (distancia_km, duracion, duracion_minutos)
 * - Coordenadas de inicio (lat_inicio, lng_inicio) para el marcador en el mapa
 * - Archivos asociados (imagen_url, gpx_url)
 *
 * Los datos pesados (distancia, duración) se calculan UNA VEZ al guardar
 * mediante ServicioRuta::analizarGpx(), no en cada petición.
 */
return new class extends Migration
{
    /**
     * Crea la tabla rutas con todos los campos necesarios para el mapa
     * y el filtrado por dificultad y duración.
     */
    public function up(): void
    {
        Schema::create('rutas', function (Blueprint $table) {
            $table->id();

            // Información básica
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->enum('dificultad', ['baja', 'media', 'alta']);

            // Datos técnicos PRECALCULADOS (calculados al guardar, no al leer)
            $table->string('duracion')->nullable(); // Ej: "4h 30m"
            $table->decimal('distancia_km', 8, 2)->nullable(); // Ej: 12.45
            $table->integer('duracion_minutos')->nullable(); // Para filtros (corta/media/larga)

            // Coordenadas del punto de inicio (para el marcador en el mapa)
            $table->decimal('lat_inicio', 10, 8)->nullable();
            $table->decimal('lng_inicio', 11, 8)->nullable();

            // Archivos asociados (rutas relativas o absolutas)
            $table->string('imagen_url')->nullable();
            $table->string('gpx_url')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Índices para optimizar consultas filtradas
            $table->index('dificultad');
            $table->index('duracion_minutos');
        });
    }

    /**
     * Revierte la migración eliminando la tabla.
     */
    public function down(): void
    {
        Schema::dropIfExists('rutas');
    }
};
