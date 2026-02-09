<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\Resource;
use Filament\Widgets\Widget;

/**
 * Widget de uso de almacenamiento en MinIO
 * Muestra uso total y desglose por tipo de archivo
 */
class StorageUsageWidget extends Widget
{
    protected static ?int $sort = 6;
    
    protected static string $view = 'filament.widgets.storage-usage-widget';
    
    protected int | string | array $columnSpan = 'full';

    public function getStorageData(): array
    {
        // Total de todos los recursos (convertir a int para evitar TypeError)
        $totalSize = (int) (Resource::sum('size') ?? 0);

        // Desglose por tipo
        $images = (int) (Resource::where('type', 'image')->sum('size') ?? 0);
        $documents = (int) (Resource::where('type', 'document')->sum('size') ?? 0);
        $gpx = (int) (Resource::where('mime_type', 'application/gpx+xml')->sum('size') ?? 0);
        $audio = (int) (Resource::where('mime_type', 'LIKE', 'audio/%')->sum('size') ?? 0);

        return [
            'total' => $totalSize,
            'total_formatted' => $this->formatBytes($totalSize),
            'breakdown' => [
                [
                    'type' => 'Imágenes',
                    'icon' => 'heroicon-o-photo',
                    'size' => $images,
                    'formatted' => $this->formatBytes($images),
                    'percentage' => $totalSize > 0 ? round(($images / $totalSize) * 100) : 0,
                    'color' => 'success',
                    'count' => Resource::where('type', 'image')->count(),
                ],
                [
                    'type' => 'Documentos PDF',
                    'icon' => 'heroicon-o-document-text',
                    'size' => $documents,
                    'formatted' => $this->formatBytes($documents),
                    'percentage' => $totalSize > 0 ? round(($documents / $totalSize) * 100) : 0,
                    'color' => 'danger',
                    'count' => Resource::where('type', 'document')
                        ->where('mime_type', 'application/pdf')
                        ->count(),
                ],
                [
                    'type' => 'Archivos GPX',
                    'icon' => 'heroicon-o-map',
                    'size' => $gpx,
                    'formatted' => $this->formatBytes($gpx),
                    'percentage' => $totalSize > 0 ? round(($gpx / $totalSize) * 100) : 0,
                    'color' => 'info',
                    'count' => Resource::where('mime_type', 'application/gpx+xml')->count(),
                ],
                [
                    'type' => 'Audio',
                    'icon' => 'heroicon-o-musical-note',
                    'size' => $audio,
                    'formatted' => $this->formatBytes($audio),
                    'percentage' => $totalSize > 0 ? round(($audio / $totalSize) * 100) : 0,
                    'color' => 'warning',
                    'count' => Resource::where('mime_type', 'LIKE', 'audio/%')->count(),
                ],
            ],
        ];
    }

    private function formatBytes(int $bytes, int $precision = 2): string
    {
        if ($bytes === 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $pow = floor(log($bytes, 1024));
        $pow = min($pow, count($units) - 1);

        $bytes /= pow(1024, $pow);

        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}
