<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use phpGPX\phpGPX;
use phpGPX\Models\GpxFile;
use phpGPX\Models\Point;
use Illuminate\Support\Str;

class GpxService
{
    protected MinioService $minioService;

    public function __construct(MinioService $minioService)
    {
        $this->minioService = $minioService;
    }

    /**
     * Guardar GPX con nombre anonimizado
     * 
     * @param UploadedFile $file Archivo GPX subido
     * @param string $folder Carpeta donde guardar en MinIO
     * @return array ['path' => ruta_archivo, 'original_name' => nombre_original]
     * @throws \RuntimeException Si hay error al guardar
     */
    public function store(UploadedFile $file, string $folder): array
    {
        try {
            \Illuminate\Support\Facades\Log::channel('uploads')->info('📄 [GpxService] INICIO store', [
                'filename' => $file->getClientOriginalName(),
                'size' => $file->getSize() . ' bytes (' . round($file->getSize() / 1024 / 1024, 2) . ' MB)',
                'mime' => $file->getMimeType(),
                'folder' => $folder,
                'memory' => memory_get_usage(true) / 1024 / 1024 . ' MB',
            ]);
            
            // Validar que el archivo sea un GPX válido
            \Illuminate\Support\Facades\Log::channel('uploads')->debug('🔍 Validando GPX');
            if (!$this->isValidGpx($file)) {
                throw new \RuntimeException('El archivo no es un GPX válido o excede el tamaño máximo');
            }
            \Illuminate\Support\Facades\Log::channel('uploads')->info('✅ GPX válido');
            
            // Verificar conexión con MinIO ANTES de procesar
            \Illuminate\Support\Facades\Log::channel('uploads')->debug('🔍 Verificando disponibilidad de MinIO');
            $minioAvailable = $this->minioService->isAvailable();
            
            if (!$minioAvailable) {
                \Illuminate\Support\Facades\Log::channel('uploads')->warning('⚠️ MinIO no disponible - usando storage local', [
                    'disk' => 'public',
                    'endpoint' => config('services.minio.endpoint'),
                ]);
                // Continuamos con storage local en lugar de lanzar excepción
            } else {
                \Illuminate\Support\Facades\Log::channel('uploads')->info('✅ MinIO disponible');
            }
            
            // Generar nombre anónimo único usando ULID
            $filename = Str::ulid()->toBase32() . '.gpx';
            
            \Illuminate\Support\Facades\Log::channel('uploads')->info('🔧 Nombre generado', [
                'filename' => $filename,
            ]);
            
            // Construir ruta completa
            $path = "{$folder}/{$filename}";
            
            // Seleccionar disk según disponibilidad de MinIO
            $disk = $minioAvailable ? 'minio' : 'public';
            
            \Illuminate\Support\Facades\Log::channel('uploads')->info('☁️  Guardando GPX', [
                'disk' => $disk,
                'path' => $path,
                'size' => $file->getSize(),
            ]);
            
            // Guardar archivo
            $putResult = Storage::disk($disk)->put($path, $file->get(), 'public');
            
            if (!$putResult) {
                throw new \RuntimeException("No se pudo guardar el GPX en {$disk}");
            }
            
            \Illuminate\Support\Facades\Log::channel('uploads')->info('🟢 [GpxService] FIN store - ÉXITO', [
                'path' => $path,
                'size' => $file->getSize(),
                'original_name' => $file->getClientOriginalName(),
                'result' => $putResult,
                'memory_peak' => memory_get_peak_usage(true) / 1024 / 1024 . ' MB',
            ]);
            
            return [
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
            ];
            
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::channel('uploads')->error('🔴 [GpxService] ERROR EN store', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'input_file' => $file->getClientOriginalName() ?? 'unknown',
            ]);
            throw $e;
        }
    }

    /**
     * Eliminar PDF del storage
     * 
     * @param string|null $path Ruta del archivo a eliminar
     * @return bool
     */
    public function delete(?string $path): bool
    {
        if (!$path) {
            return false;
        }

        return Storage::disk('minio')->delete($path);
    }

    /**
     * Obtener URL pública del PDF
     * 
     * @param string|null $path Ruta del archivo en MinIO
     * @return string|null URL completa del archivo
     */
    public function getUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        return Storage::disk('minio')->url($path);
    }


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
    public function isValidGpx(UploadedFile $file): bool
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