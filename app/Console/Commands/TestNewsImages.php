<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\News;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class TestNewsImages extends Command
{
    protected $signature = 'news:test-images';
    protected $description = 'Verificar configuración de imágenes de noticias';

    public function handle(): int
    {
        $this->info('🔍 Verificando imágenes de noticias...');
        $this->newLine();

        $news = News::whereNotNull('main_image')->get();

        if ($news->isEmpty()) {
            $this->warn('No hay noticias con imágenes.');
            return self::SUCCESS;
        }

        foreach ($news as $item) {
            $this->line("📰 Noticia: {$item->title}");
            $this->line("   ID: {$item->id}");
            
            // Imagen principal
            if ($item->main_image) {
                $mainExists = Storage::disk('minio')->exists($item->main_image);
                $mainUrl = Storage::disk('minio')->url($item->main_image);
                $this->line("   🖼️  Imagen principal:");
                $this->line("      Path: {$item->main_image}");
                $this->line("      Existe: " . ($mainExists ? '✅' : '❌'));
                $this->line("      URL: {$mainUrl}");
            }
            
            // Preview (generado dinámicamente)
            if ($item->main_image) {
                $pathInfo = pathinfo($item->main_image);
                $previewPath = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '_preview.' . $pathInfo['extension'];
                $previewExists = Storage::disk('minio')->exists($previewPath);
                $previewUrl = $item->main_image_preview_url;
                
                $this->line("   🔍 Imagen preview (generada dinámicamente):");
                $this->line("      Path calculado: {$previewPath}");
                $this->line("      Existe: " . ($previewExists ? '✅' : '❌'));
                $this->line("      URL: {$previewUrl}");
            }
            
            $this->newLine();
        }

        return self::SUCCESS;
    }
}

