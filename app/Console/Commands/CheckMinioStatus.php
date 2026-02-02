<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\MinioService;
use Illuminate\Console\Command;

class CheckMinioStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'minio:check
                          {--detailed : Mostrar información detallada}
                          {--stats : Mostrar estadísticas del bucket}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Verificar el estado de conexión con MinIO';

    /**
     * Execute the console command.
     */
    public function handle(MinioService $minioService): int
    {
        $this->info('🔍 Verificando conexión con MinIO...');
        $this->newLine();

        try {
            // Mostrar configuración
            $config = $minioService->getConfiguration();
            
            $this->components->twoColumnDetail('Endpoint', $config['endpoint']);
            $this->components->twoColumnDetail('URL Pública', $config['url']);
            $this->components->twoColumnDetail('Bucket', $config['bucket']);
            $this->components->twoColumnDetail('Región', $config['region']);
            $this->components->twoColumnDetail('Access Key', substr($config['access_key'], 0, 5) . '***');
            $this->newLine();

            // Health check
            if ($this->option('detailed')) {
                $this->info('🏥 Ejecutando health check completo...');
                $this->newLine();
                
                $result = $minioService->healthCheck();
                
                // Mostrar checks individuales
                $checks = $result['checks'];
                $this->components->twoColumnDetail(
                    'Conexión',
                    $checks['connection'] ? '<fg=green>✓ OK</>' : '<fg=red>✗ FALLO</>'
                );
                $this->components->twoColumnDetail(
                    'Bucket',
                    $checks['bucket'] ?? false ? '<fg=green>✓ OK</>' : '<fg=red>✗ FALLO</>'
                );
                $this->components->twoColumnDetail(
                    'Escritura',
                    $checks['write'] ?? false ? '<fg=green>✓ OK</>' : '<fg=red>✗ FALLO</>'
                );
                $this->components->twoColumnDetail(
                    'Lectura',
                    $checks['read'] ?? false ? '<fg=green>✓ OK</>' : '<fg=red>✗ FALLO</>'
                );
                $this->components->twoColumnDetail(
                    'Eliminación',
                    $checks['delete'] ?? false ? '<fg=green>✓ OK</>' : '<fg=red>✗ FALLO</>'
                );
                $this->newLine();
                
                if ($result['success']) {
                    $this->components->info($result['message']);
                } else {
                    $this->components->warn($result['message']);
                }
                
                // SIEMPRE retornar 0 (éxito) para no bloquear el entrypoint
                return 0;
            }
            
        } else {
            // Check simple
            if ($minioService->isAvailable()) {
                $this->components->info('✅ MinIO está disponible y funcionando');
            } else {
                $this->components->warn('⚠️  MinIO NO está disponible');
                $this->newLine();
                $this->warn('Ejecuta con --detailed para más información');
            }
        }

        // Estadísticas
        if ($this->option('stats')) {
            $this->newLine();
            $this->info('📊 Estadísticas del bucket...');
            $this->newLine();
            
            $stats = $minioService->getBucketStats();
            
            if ($stats) {
                $this->components->twoColumnDetail('Total de archivos', number_format($stats['total_files']));
                $this->components->twoColumnDetail('Tamaño total', $stats['total_size_mb'] . ' MB');
            } else {
                $this->components->warn('No se pudieron obtener estadísticas');
            }
        }

        $this->newLine();
        
        // SIEMPRE retornar 0 para no causar errores en scripts
        return 0;
        
        } catch (\Exception $e) {
            $this->components->error('Error al verificar MinIO: ' . $e->getMessage());
            $this->warn('Esto no debería bloquear la aplicación');
            // SIEMPRE retornar 0 incluso si hay excepciones
            return 0;
        }
    }
        
        return $minioService->isAvailable() ? Command::SUCCESS : Command::FAILURE;
    }
}
