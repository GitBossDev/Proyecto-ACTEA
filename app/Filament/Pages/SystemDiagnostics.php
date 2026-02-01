<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Illuminate\Support\Facades\Storage;
use App\Services\MinioService;

class SystemDiagnostics extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-beaker';
    
    protected static ?string $navigationLabel = 'Diagnósticos';
    
    protected static ?string $navigationGroup = 'Sistema';
    
    protected static ?int $navigationSort = 999;
    
    protected static string $view = 'filament.pages.system-diagnostics';
    
    public array $diagnostics = [];
    
    public function mount(): void
    {
        $this->runDiagnostics();
    }
    
    /**
     * Ejecuta todos los diagnósticos del sistema
     */
    protected function runDiagnostics(): void
    {
        $this->diagnostics = [
            'php' => $this->checkPhp(),
            'storage' => $this->checkStorage(),
            'permissions' => $this->checkPermissions(),
            'minio' => $this->checkMinio(),
            'environment' => $this->checkEnvironment(),
            'livewire' => $this->checkLivewire(),
        ];
    }
    
    /**
     * Verifica configuración de PHP
     */
    protected function checkPhp(): array
    {
        return [
            'version' => PHP_VERSION,
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size'),
            'max_execution_time' => ini_get('max_execution_time'),
            'memory_limit' => ini_get('memory_limit'),
            'max_input_time' => ini_get('max_input_time'),
            'file_uploads' => ini_get('file_uploads') ? 'Habilitado' : 'Deshabilitado',
        ];
    }
    
    /**
     * Verifica directorios de storage
     */
    protected function checkStorage(): array
    {
        $basePath = storage_path('app/public');
        $livewireTmpPath = $basePath . '/livewire-tmp';
        
        $diagnostics = [
            'storage_path' => [
                'path' => storage_path(),
                'exists' => is_dir(storage_path()),
                'writable' => is_writable(storage_path()),
            ],
            'public_path' => [
                'path' => $basePath,
                'exists' => is_dir($basePath),
                'writable' => is_writable($basePath),
            ],
            'livewire_tmp' => [
                'path' => $livewireTmpPath,
                'exists' => is_dir($livewireTmpPath),
                'writable' => is_writable($livewireTmpPath),
                'files' => is_dir($livewireTmpPath) ? count(scandir($livewireTmpPath)) - 2 : 0,
            ],
        ];
        
        // Intentar crear archivo de prueba
        $testFile = $livewireTmpPath . '/test-' . time() . '.txt';
        try {
            if (is_dir($livewireTmpPath)) {
                file_put_contents($testFile, 'test');
                $diagnostics['write_test'] = [
                    'success' => file_exists($testFile),
                    'file' => $testFile,
                ];
                @unlink($testFile);
            }
        } catch (\Exception $e) {
            $diagnostics['write_test'] = [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
        
        return $diagnostics;
    }
    
    /**
     * Verifica permisos de archivos
     */
    protected function checkPermissions(): array
    {
        $paths = [
            'storage' => storage_path(),
            'storage/app' => storage_path('app'),
            'storage/app/public' => storage_path('app/public'),
            'storage/app/public/livewire-tmp' => storage_path('app/public/livewire-tmp'),
            'storage/logs' => storage_path('logs'),
            'bootstrap/cache' => base_path('bootstrap/cache'),
        ];
        
        $permissions = [];
        
        foreach ($paths as $name => $path) {
            if (file_exists($path)) {
                $perms = fileperms($path);
                $permissions[$name] = [
                    'path' => $path,
                    'exists' => true,
                    'permissions' => substr(sprintf('%o', $perms), -4),
                    'readable' => is_readable($path),
                    'writable' => is_writable($path),
                    'owner' => function_exists('posix_getpwuid') && function_exists('fileowner') 
                        ? (posix_getpwuid(fileowner($path))['name'] ?? 'unknown')
                        : 'unknown',
                ];
            } else {
                $permissions[$name] = [
                    'path' => $path,
                    'exists' => false,
                ];
            }
        }
        
        return $permissions;
    }
    
    /**
     * Verifica conectividad con MinIO
     */
    protected function checkMinio(): array
    {
        try {
            $minioService = app(MinioService::class);
            
            return [
                'available' => $minioService->isAvailable(),
                'configuration' => $minioService->getConfiguration(),
                'health' => $minioService->healthCheck(),
            ];
        } catch (\Exception $e) {
            return [
                'available' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    /**
     * Verifica variables de entorno críticas
     */
    protected function checkEnvironment(): array
    {
        return [
            'APP_ENV' => config('app.env'),
            'APP_DEBUG' => config('app.debug') ? 'true' : 'false',
            'APP_URL' => config('app.url'),
            'ASSET_URL' => config('app.asset_url') ?: 'null',
            'FILESYSTEM_DISK' => config('filesystems.default'),
            'AWS_ENDPOINT' => config('filesystems.disks.minio.endpoint'),
            'AWS_URL' => config('filesystems.disks.minio.url'),
            'AWS_BUCKET' => config('filesystems.disks.minio.bucket'),
            'LIVEWIRE_ASSET_URL' => config('livewire.asset_url') ?: 'null',
            'SESSION_DRIVER' => config('session.driver'),
            'CACHE_STORE' => config('cache.default'),
        ];
    }
    
    /**
     * Verifica configuración de Livewire
     */
    protected function checkLivewire(): array
    {
        $tmpDisk = config('livewire.temporary_file_upload.disk');
        $tmpDirectory = config('livewire.temporary_file_upload.directory');
        
        return [
            'temporary_upload_disk' => $tmpDisk,
            'temporary_upload_directory' => $tmpDirectory,
            'full_path' => Storage::disk($tmpDisk)->path($tmpDirectory),
            'disk_exists' => array_key_exists($tmpDisk, config('filesystems.disks')),
            'asset_url' => config('livewire.asset_url') ?: 'null',
            'middleware' => config('livewire.middleware_group'),
        ];
    }
    
    /**
     * Recarga los diagnósticos
     */
    public function refresh(): void
    {
        $this->runDiagnostics();
        $this->dispatch('diagnostics-refreshed');
    }
}
