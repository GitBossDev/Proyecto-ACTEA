<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Aws\S3\S3Client;

class SetupMinioBucket extends Command
{
    protected $signature = 'minio:setup';
    protected $description = 'Configurar bucket de MinIO con permisos públicos';

    public function handle(): int
    {
        $this->info('🔧 Configurando bucket de MinIO...');
        $this->newLine();

        try {
            $config = config('filesystems.disks.minio');
            $bucketName = $config['bucket'];

            $this->line("Bucket: {$bucketName}");
            $this->line("Endpoint: {$config['endpoint']}");
            $this->newLine();

            // Crear cliente S3
            $client = new S3Client([
                'version' => 'latest',
                'region' => $config['region'],
                'endpoint' => $config['endpoint'],
                'use_path_style_endpoint' => true,
                'credentials' => [
                    'key' => $config['key'],
                    'secret' => $config['secret'],
                ],
            ]);

            // Verificar si el bucket existe
            if (!$client->doesBucketExist($bucketName)) {
                $this->info('📦 Creando bucket...');
                $client->createBucket(['Bucket' => $bucketName]);
                $this->info('✅ Bucket creado');
            } else {
                $this->info('✅ Bucket ya existe');
            }

            // Establecer política pública de lectura
            $this->info('🔓 Configurando política pública...');
            
            $policy = [
                'Version' => '2012-10-17',
                'Statement' => [
                    [
                        'Effect' => 'Allow',
                        'Principal' => ['AWS' => ['*']],
                        'Action' => ['s3:GetObject'],
                        'Resource' => ["arn:aws:s3:::{$bucketName}/*"],
                    ],
                ],
            ];

            $client->putBucketPolicy([
                'Bucket' => $bucketName,
                'Policy' => json_encode($policy),
            ]);

            $this->newLine();
            $this->info('✅ Bucket configurado correctamente');
            $this->info('📂 Todos los archivos en el bucket son ahora públicamente accesibles');
            $this->newLine();
            $this->line('Puedes subir archivos usando:');
            $this->line("Storage::disk('minio')->put('ruta/archivo.jpg', \$contenido, 'public');");

            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error('❌ Error: ' . $e->getMessage());
            $this->newLine();
            $this->warn('Asegúrate de que el contenedor de MinIO esté ejecutándose:');
            $this->line('docker ps | grep minio');
            
            return self::FAILURE;
        }
    }
}

