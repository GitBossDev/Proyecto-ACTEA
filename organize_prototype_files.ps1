# Script Helper para Organizar Archivos Multimedia
# Alto Campoo Prototype

Write-Host "🏔️  Alto Campoo - Organizador de Archivos Multimedia" -ForegroundColor Cyan
Write-Host "=================================================" -ForegroundColor Cyan
Write-Host ""

# Ruta base donde están tus archivos descargados/preparados
$sourceFolder = Read-Host "Ingresa la ruta donde están tus archivos multimedia (ej: C:\Downloads\altocampoo)"

if (-not (Test-Path $sourceFolder)) {
    Write-Host "❌ La ruta no existe: $sourceFolder" -ForegroundColor Red
    exit
}

# Ruta de destino (carpeta temporal para luego subir a MinIO)
$destFolder = "C:\laragon\www\ProyectoACTEA\actea\storage\app\temp_multimedia"

Write-Host "📁 Creando estructura de carpetas..." -ForegroundColor Yellow

# Crear estructura de carpetas
$folders = @(
    "$destFolder\news\images",
    "$destFolder\news\pdfs",
    "$destFolder\routes\images",
    "$destFolder\routes\gpx",
    "$destFolder\routes\pdfs",
    "$destFolder\points\images",
    "$destFolder\points\audio"
)

foreach ($folder in $folders) {
    if (-not (Test-Path $folder)) {
        New-Item -ItemType Directory -Path $folder -Force | Out-Null
        Write-Host "  ✓ Creada: $folder" -ForegroundColor Green
    }
}

Write-Host ""
Write-Host "📋 Listado de archivos esperados:" -ForegroundColor Cyan
Write-Host ""

# === NOTICIAS ===
Write-Host "📰 NOTICIAS (10 imágenes + 5 PDFs)" -ForegroundColor Yellow
Write-Host "Imágenes JPG:" -ForegroundColor White
$newsImages = @(
    "news_01_verano_2026.jpg",
    "news_02_centro_interpretacion.jpg",
    "news_03_ruta_accesible.jpg",
    "news_04_festival_montana.jpg",
    "news_05_astronomia.jpg",
    "news_06_app_movil.jpg",
    "news_07_campamento_ninos.jpg",
    "news_08_gastronomia.jpg",
    "news_09_infraestructura.jpg",
    "news_10_certificacion.jpg"
)
foreach ($img in $newsImages) {
    Write-Host "  - $img"
}

Write-Host "PDFs:" -ForegroundColor White
$newsPdfs = @(
    "news_01_programa_verano.pdf",
    "news_03_guia_accesibilidad.pdf",
    "news_04_programa_festival.pdf",
    "news_07_inscripcion_campamento.pdf",
    "news_10_certificacion_sostenible.pdf"
)
foreach ($pdf in $newsPdfs) {
    Write-Host "  - $pdf"
}

Write-Host ""

# === RUTAS ===
Write-Host "🥾 RUTAS (7 imágenes + 7 GPX + 7 PDFs)" -ForegroundColor Yellow
Write-Host "Imágenes JPG:" -ForegroundColor White
$routeImages = @(
    "route_01_tres_mares.jpg",
    "route_02_rio_hijar.jpg",
    "route_03_miradores.jpg",
    "route_04_cuchillon.jpg",
    "route_05_botanico.jpg",
    "route_06_lagunas.jpg",
    "route_07_bosque.jpg"
)
foreach ($img in $routeImages) {
    Write-Host "  - $img"
}

Write-Host "Archivos GPX:" -ForegroundColor White
$routeGpx = @(
    "route_01_tres_mares.gpx",
    "route_02_rio_hijar.gpx",
    "route_03_miradores.gpx",
    "route_04_cuchillon.gpx",
    "route_05_botanico.gpx",
    "route_06_lagunas.gpx",
    "route_07_bosque.gpx"
)
foreach ($gpx in $routeGpx) {
    Write-Host "  - $gpx"
}

Write-Host "PDFs:" -ForegroundColor White
$routePdfs = @(
    "route_01_tres_mares_guia.pdf",
    "route_02_rio_hijar_guia.pdf",
    "route_03_miradores_guia.pdf",
    "route_04_cuchillon_guia.pdf",
    "route_05_botanico_guia.pdf",
    "route_06_lagunas_guia.pdf",
    "route_07_bosque_guia.pdf"
)
foreach ($pdf in $routePdfs) {
    Write-Host "  - $pdf"
}

Write-Host ""

# === PUNTOS DE INTERÉS ===
Write-Host "📍 PUNTOS DE INTERÉS (10 imágenes + 7 audios)" -ForegroundColor Yellow
Write-Host "Imágenes JPG:" -ForegroundColor White
$poiImages = @(
    "poi_01_mirador_aguila.jpg",
    "poi_02_refugio.jpg",
    "poi_03_cascada.jpg",
    "poi_04_hayedo.jpg",
    "poi_05_laguna.jpg",
    "poi_06_cuevas.jpg",
    "poi_07_prado.jpg",
    "poi_08_valle.jpg",
    "poi_09_robledal.jpg",
    "poi_10_cumbre.jpg"
)
foreach ($img in $poiImages) {
    Write-Host "  - $img"
}

Write-Host "Archivos MP3:" -ForegroundColor White
$poiAudios = @(
    "poi_01_mirador_aguila.mp3",
    "poi_02_refugio.mp3",
    "poi_03_cascada.mp3",
    "poi_07_prado.mp3",
    "poi_08_valle.mp3",
    "poi_09_robledal.mp3",
    "poi_10_cumbre.mp3"
)
foreach ($audio in $poiAudios) {
    Write-Host "  - $audio"
}

Write-Host ""
Write-Host "=================================================" -ForegroundColor Cyan
Write-Host ""

$organize = Read-Host "¿Deseas que el script copie automáticamente los archivos a la estructura correcta? (S/N)"

if ($organize -eq "S" -or $organize -eq "s") {
    Write-Host ""
    Write-Host "🔄 Copiando archivos..." -ForegroundColor Yellow
    
    # Copiar noticias
    foreach ($img in $newsImages) {
        $source = Join-Path $sourceFolder $img
        if (Test-Path $source) {
            Copy-Item $source "$destFolder\news\images\" -Force
            Write-Host "  ✓ Copiado: $img" -ForegroundColor Green
        } else {
            Write-Host "  ⚠ No encontrado: $img" -ForegroundColor Red
        }
    }
    
    foreach ($pdf in $newsPdfs) {
        $source = Join-Path $sourceFolder $pdf
        if (Test-Path $source) {
            Copy-Item $source "$destFolder\news\pdfs\" -Force
            Write-Host "  ✓ Copiado: $pdf" -ForegroundColor Green
        } else {
            Write-Host "  ⚠ No encontrado: $pdf" -ForegroundColor Red
        }
    }
    
    # Copiar rutas
    foreach ($img in $routeImages) {
        $source = Join-Path $sourceFolder $img
        if (Test-Path $source) {
            Copy-Item $source "$destFolder\routes\images\" -Force
            Write-Host "  ✓ Copiado: $img" -ForegroundColor Green
        } else {
            Write-Host "  ⚠ No encontrado: $img" -ForegroundColor Red
        }
    }
    
    foreach ($gpx in $routeGpx) {
        $source = Join-Path $sourceFolder $gpx
        if (Test-Path $source) {
            Copy-Item $source "$destFolder\routes\gpx\" -Force
            Write-Host "  ✓ Copiado: $gpx" -ForegroundColor Green
        } else {
            Write-Host "  ⚠ No encontrado: $gpx" -ForegroundColor Red
        }
    }
    
    foreach ($pdf in $routePdfs) {
        $source = Join-Path $sourceFolder $pdf
        if (Test-Path $source) {
            Copy-Item $source "$destFolder\routes\pdfs\" -Force
            Write-Host "  ✓ Copiado: $pdf" -ForegroundColor Green
        } else {
            Write-Host "  ⚠ No encontrado: $pdf" -ForegroundColor Red
        }
    }
    
    # Copiar puntos de interés
    foreach ($img in $poiImages) {
        $source = Join-Path $sourceFolder $img
        if (Test-Path $source) {
            Copy-Item $source "$destFolder\points\images\" -Force
            Write-Host "  ✓ Copiado: $img" -ForegroundColor Green
        } else {
            Write-Host "  ⚠ No encontrado: $img" -ForegroundColor Red
        }
    }
    
    foreach ($audio in $poiAudios) {
        $source = Join-Path $sourceFolder $audio
        if (Test-Path $source) {
            Copy-Item $source "$destFolder\points\audio\" -Force
            Write-Host "  ✓ Copiado: $audio" -ForegroundColor Green
        } else {
            Write-Host "  ⚠ No encontrado: $audio" -ForegroundColor Red
        }
    }
    
    Write-Host ""
    Write-Host "✅ ¡Archivos organizados!" -ForegroundColor Green
    Write-Host ""
    Write-Host "📂 Los archivos están en: $destFolder" -ForegroundColor Cyan
    Write-Host ""
    Write-Host "📝 Próximos pasos:" -ForegroundColor Yellow
    Write-Host "  1. Sube los archivos a MinIO en la estructura correspondiente"
    Write-Host "  2. Ejecuta el seeder: php artisan db:seed --class=AltoCampooPrototypeSeeder"
    Write-Host "  3. Verifica que las imágenes se vean en el panel de administración"
    
} else {
    Write-Host ""
    Write-Host "ℹ️  No se copiaron archivos. Organízalos manualmente según la guía." -ForegroundColor Yellow
    Write-Host "   Consulta PROTOTYPE_DATA_GUIDE.md para más detalles." -ForegroundColor White
}

Write-Host ""
Write-Host "=================================================" -ForegroundColor Cyan
Write-Host "🎉 Script finalizado" -ForegroundColor Green
Write-Host ""
