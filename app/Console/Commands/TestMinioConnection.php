<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;

class TestMinioConnection extends Command
{
    protected $signature = 'minio:test';
    
    protected $description = 'Prueba la conectividad con MinIO desde el contenedor';
    
    public function handle(): int
    {
        $this->info('🔍 Probando conectividad con MinIO...');
        $this->newLine();
        
        // 1. Mostrar configuración
        $this->info('📋 Configuración:');
        $endpoint = config('filesystems.disks.minio.endpoint');
        $bucket = config('filesystems.disks.minio.bucket');
        $key = config('filesystems.disks.minio.key');
        $region = config('filesystems.disks.minio.region');
        $url = config('filesystems.disks.minio.url');
        
        $this->components->twoColumnDetail('Endpoint', $endpoint);
        $this->components->twoColumnDetail('Bucket', $bucket);
        $this->components->twoColumnDetail('Access Key', $key);
        $this->components->twoColumnDetail('Region', $region);
        $this->components->twoColumnDetail('Public URL', $url);
        $this->newLine();
        
        // 2. Probar resolución DNS
        $this->info('🌐 Probando resolución DNS...');
        $host = parse_url($endpoint, PHP_URL_HOST);
        $this->components->twoColumnDetail('Host', $host);
        
        $dnsResult = gethostbyname($host);
        if ($dnsResult === $host) {
            $this->components->error("❌ No se pudo resolver: {$host}");
        } else {
            $this->components->info("✅ Resuelve a: {$dnsResult}");
        }
        $this->newLine();
        
        // 3. Probar conectividad HTTP
        $this->info('🔌 Probando conectividad HTTP...');
        try {
            $healthUrl = rtrim($endpoint, '/') . '/minio/health/live';
            $this->components->twoColumnDetail('URL', $healthUrl);
            
            $response = Http::timeout(5)->get($healthUrl);
            
            if ($response->successful()) {
                $this->components->info('✅ Conectividad HTTP exitosa');
            } else {
                $this->components->error("❌ Status: {$response->status()}");
            }
        } catch (\Exception $e) {
            $this->components->error("❌ Error: {$e->getMessage()}");
        }
        $this->newLine();
        
        // 4. Probar credenciales y acceso al bucket
        $this->info('🔑 Probando credenciales y acceso...');
        try {
            // Intentar listar objetos
            $files = Storage::disk('minio')->files('');
            $this->components->info('✅ Credenciales correctas - Bucket accesible');
            $this->components->twoColumnDetail('Archivos en root', (string)count($files));
            
            if (count($files) > 0) {
                $this->info('Primeros 5 archivos:');
                foreach (array_slice($files, 0, 5) as $file) {
                    $this->line("  - {$file}");
                }
            }
            
        } catch (\Exception $e) {
            $this->components->error('❌ Error de acceso');
            $this->error($e->getMessage());
            $this->newLine();
            $this->warn('Posibles causas:');
            $this->line('  1. Credenciales incorrectas');
            $this->line('  2. Bucket no existe');
            $this->line('  3. Permisos insuficientes');
        }
        $this->newLine();
        
        // 5. Intentar crear archivo de prueba
        $this->info('📝 Probando escritura...');
        try {
            $testPath = 'test-' . time() . '.txt';
            $testContent = 'Test desde ' . gethostname() . ' - ' . now();
            
            $result = Storage::disk('minio')->put($testPath, $testContent);
            
            if ($result) {
                $this->components->info('✅ Escritura exitosa');
                $this->components->twoColumnDetail('Archivo creado', $testPath);
                
                // Verificar que se puede leer
                $readContent = Storage::disk('minio')->get($testPath);
                if ($readContent === $testContent) {
                    $this->components->info('✅ Lectura exitosa');
                }
                
                // Limpiar
                Storage::disk('minio')->delete($testPath);
                $this->components->info('✅ Archivo de prueba eliminado');
                
            } else {
                $this->components->error('❌ No se pudo escribir');
            }
            
        } catch (\Exception $e) {
            $this->components->error('❌ Error de escritura');
            $this->error($e->getMessage());
        }
        $this->newLine();
        
        // 6. Información de red del contenedor
        $this->info('🖥️  Información del contenedor:');
        $this->components->twoColumnDetail('Hostname', gethostname());
        
        // Intentar obtener IP
        $ip = gethostbyname(gethostname());
        $this->components->twoColumnDetail('IP', $ip);
        
        // Probar ping a minio (si existe el comando)
        if (function_exists('exec')) {
            $this->newLine();
            $this->info('🏓 Probando ping a minio...');
            exec('ping -c 1 minio 2>&1', $output, $returnCode);
            if ($returnCode === 0) {
                $this->components->info('✅ Ping exitoso');
            } else {
                $this->components->error('❌ Ping falló');
                $this->line(implode("\n", $output));
            }
        }
        
        $this->newLine();
        $this->info('✅ Pruebas completadas');
        
        return self::SUCCESS;
    }
}
