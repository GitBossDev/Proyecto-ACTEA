<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CheckUploadConfig extends Command
{
    protected $signature = 'upload:check';
    
    protected $description = 'Verifica la configuración de uploads del sistema';
    
    public function handle(): int
    {
        $this->info('🔍 Verificando configuración de uploads...');
        $this->newLine();
        
        // PHP Configuration
        $this->components->twoColumnDetail(
            '<fg=yellow>PHP Version</>',
            PHP_VERSION
        );
        
        $this->components->twoColumnDetail(
            '<fg=yellow>upload_max_filesize</>',
            ini_get('upload_max_filesize')
        );
        
        $this->components->twoColumnDetail(
            '<fg=yellow>post_max_size</>',
            ini_get('post_max_size')
        );
        
        $this->components->twoColumnDetail(
            '<fg=yellow>memory_limit</>',
            ini_get('memory_limit')
        );
        
        $this->components->twoColumnDetail(
            '<fg=yellow>max_execution_time</>',
            ini_get('max_execution_time') . 's'
        );
        
        $this->components->twoColumnDetail(
            '<fg=yellow>max_input_time</>',
            ini_get('max_input_time') . 's'
        );
        
        $this->components->twoColumnDetail(
            '<fg=yellow>file_uploads</>',
            ini_get('file_uploads') ? '<fg=green>Habilitado</>' : '<fg=red>Deshabilitado</>'
        );
        
        $this->newLine();
        
        // Livewire Configuration
        $tmpDisk = config('livewire.temporary_file_upload.disk');
        $tmpDir = config('livewire.temporary_file_upload.directory');
        
        $this->components->twoColumnDetail(
            '<fg=cyan>Livewire Temp Disk</>',
            $tmpDisk
        );
        
        $this->components->twoColumnDetail(
            '<fg=cyan>Livewire Temp Directory</>',
            $tmpDir
        );
        
        // Verificar path real
        try {
            $fullPath = Storage::disk($tmpDisk)->path($tmpDir);
            $exists = is_dir($fullPath);
            $writable = $exists && is_writable($fullPath);
            
            $this->components->twoColumnDetail(
                '<fg=cyan>Full Path</>',
                $fullPath
            );
            
            $this->components->twoColumnDetail(
                '<fg=cyan>Exists</>',
                $exists ? '<fg=green>✓</>' : '<fg=red>✗</>'
            );
            
            $this->components->twoColumnDetail(
                '<fg=cyan>Writable</>',
                $writable ? '<fg=green>✓</>' : '<fg=red>✗</>'
            );
            
            if ($exists) {
                $perms = substr(sprintf('%o', fileperms($fullPath)), -4);
                $this->components->twoColumnDetail(
                    '<fg=cyan>Permissions</>',
                    $perms
                );
                
                // Contar archivos
                $files = scandir($fullPath);
                $fileCount = count($files) - 2; // Excluir . y ..
                
                $this->components->twoColumnDetail(
                    '<fg=cyan>Files in directory</>',
                    (string)$fileCount
                );
            }
            
            // Test de escritura
            $this->newLine();
            $this->info('🔬 Probando escritura...');
            
            $testFile = $tmpDir . '/test-' . time() . '.txt';
            Storage::disk($tmpDisk)->put($testFile, 'test content');
            
            if (Storage::disk($tmpDisk)->exists($testFile)) {
                $this->components->info('✅ Escritura exitosa');
                Storage::disk($tmpDisk)->delete($testFile);
            } else {
                $this->components->error('❌ No se pudo escribir');
                return self::FAILURE;
            }
            
        } catch (\Exception $e) {
            $this->components->error('Error: ' . $e->getMessage());
            return self::FAILURE;
        }
        
        $this->newLine();
        
        // Storage Disks
        $this->info('💾 Storage Disks Disponibles:');
        foreach (config('filesystems.disks') as $name => $config) {
            $driver = $config['driver'] ?? 'unknown';
            $this->components->twoColumnDetail(
                "  <fg=yellow>{$name}</>",
                $driver
            );
        }
        
        $this->newLine();
        $this->components->info('✅ Verificación completada');
        
        return self::SUCCESS;
    }
}
