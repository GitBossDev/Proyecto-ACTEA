<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use phpGPX\phpGPX;
use phpGPX\Models\GpxFile;
use phpGPX\Models\Point;

class GpxService
{
    /**
     * Extraer metadatos de un archivo GPX
     * 
     * @param UploadedFile $file Archivo GPX subido
     * @return array Array con metadatos extraídos
     * @throws \RuntimeException Si el archivo no es válido
     */
    public function extractMetadata(UploadedFile $file): array
    {
        try {
            // Validar extensión del archivo
            $extension = strtolower($file->getClientOriginalExtension());
            if ($extension !== 'gpx') {
                throw new \RuntimeException('El archivo debe ser un GPX válido (extensión .gpx)');
            }

            // Validar tamaño (máximo 2MB)
            if ($file->getSize() > 2 * 1024 * 1024) {
                throw new \RuntimeException('El archivo GPX no puede exceder 2MB');
            }

            Log::info('Procesando archivo GPX', [
                'filename' => $file->getClientOriginalName(),
                'size' => $file->getSize(),
                'mime' => $file->getMimeType(),
            ]);

            // Crear instancia de phpGPX
            $gpx = new phpGPX();
            
            // Cargar el archivo GPX
            $gpxFile = $gpx->load($file->getPathname());
            
            if (!$gpxFile) {
                throw new \RuntimeException('No se pudo procesar el archivo GPX');
            }

            // Extraer metadatos
            $metadata = $this->calculateMetrics($gpxFile);
            
            Log::info('Metadatos GPX extraídos', $metadata);
            
            return $metadata;

        } catch (\Exception $e) {
            Log::error('Error procesando archivo GPX: ' . $e->getMessage(), [
                'filename' => $file->getClientOriginalName(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            throw new \RuntimeException('Error al procesar el archivo GPX: ' . $e->getMessage());
        }
    }

    /**
     * Calcular métricas de la ruta GPX
     * 
     * @param GpxFile $gpxFile Archivo GPX parseado
     * @return array Métricas calculadas
     */
    private function calculateMetrics(GpxFile $gpxFile): array
    {
        $totalDistance = 0;
        $totalElevationGain = 0;
        $totalElevationLoss = 0;
        $maxElevation = null;
        $minElevation = null;
        $startLatitude = null;
        $startLongitude = null;
        $allPoints = [];

        // Obtener todos los puntos de todas las rutas y tracks
        foreach ($gpxFile->tracks as $track) {
            foreach ($track->segments as $segment) {
                foreach ($segment->points as $point) {
                    $allPoints[] = $point;
                }
            }
        }

        foreach ($gpxFile->routes as $route) {
            foreach ($route->points as $point) {
                $allPoints[] = $point;
            }
        }

        if (empty($allPoints)) {
            throw new \RuntimeException('El archivo GPX no contiene puntos de ruta válidos');
        }

        // Obtener coordenadas del punto inicial
        $firstPoint = $allPoints[0];
        $startLatitude = $firstPoint->latitude;
        $startLongitude = $firstPoint->longitude;

        // Calcular distancia total y elevaciones
        $previousPoint = null;
        
        foreach ($allPoints as $point) {
            // Actualizar elevaciones mínima y máxima
            if ($point->elevation !== null) {
                if ($maxElevation === null || $point->elevation > $maxElevation) {
                    $maxElevation = $point->elevation;
                }
                if ($minElevation === null || $point->elevation < $minElevation) {
                    $minElevation = $point->elevation;
                }

                // Calcular desniveles
                if ($previousPoint && $previousPoint->elevation !== null) {
                    $elevationDiff = $point->elevation - $previousPoint->elevation;
                    if ($elevationDiff > 0) {
                        $totalElevationGain += $elevationDiff;
                    } else {
                        $totalElevationLoss += abs($elevationDiff);
                    }
                }
            }

            // Calcular distancia
            if ($previousPoint) {
                $totalDistance += $this->haversineDistance(
                    $previousPoint->latitude,
                    $previousPoint->longitude,
                    $point->latitude,
                    $point->longitude
                );
            }

            $previousPoint = $point;
        }

        // Estimar duración basada en la distancia y desnivel
        // Regla de Naismith: 1 hora por cada 5 km + 1 hora por cada 600m de desnivel
        $estimatedHours = ($totalDistance / 5) + ($totalElevationGain / 600);
        $estimatedMinutes = $estimatedHours * 60;

        return [
            'distance_km' => round($totalDistance, 2),
            'duration_minutes' => round($estimatedMinutes),
            'elevation_positive' => round($totalElevationGain),
            'elevation_negative' => round($totalElevationLoss),
            'max_altitude' => $maxElevation ? round($maxElevation) : null,
            'min_altitude' => $minElevation ? round($minElevation) : null,
            'start_latitude' => round($startLatitude, 8),
            'start_longitude' => round($startLongitude, 8),
        ];
    }

    /**
     * Calcular distancia entre dos puntos usando la fórmula de Haversine
     * 
     * @param float $lat1 Latitud del primer punto
     * @param float $lon1 Longitud del primer punto
     * @param float $lat2 Latitud del segundo punto
     * @param float $lon2 Longitud del segundo punto
     * @return float Distancia en kilómetros
     */
    private function haversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371; // Radio de la Tierra en kilómetros

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    /**
     * Validar archivo GPX
     * 
     * @param UploadedFile $file
     * @return bool
     */
    public function isValidGpxFile(UploadedFile $file): bool
    {
        try {
            // Verificar extensión
            if ($file->getClientOriginalExtension() !== 'gpx') {
                return false;
            }

            // Verificar tamaño (máximo 2MB)
            if ($file->getSize() > 2 * 1024 * 1024) {
                return false;
            }

            // Intentar parsear el archivo
            $gpx = new phpGPX();
            $gpxFile = $gpx->load($file->getPathname());

            return $gpxFile !== null;

        } catch (\Exception $e) {
            Log::warning('Archivo GPX inválido', [
                'filename' => $file->getClientOriginalName(),
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
}