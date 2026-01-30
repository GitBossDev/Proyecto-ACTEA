# Actualización: Sistema de Imágenes con Preview y Nombres Descriptivos

**Proyecto:** Turismo Alto Campo - Backend ACTEA  
**Fecha:** 30 de Enero, 2026

---

## 📋 Resumen de Cambios

Se han implementado mejoras significativas en el sistema de manejo de imágenes y archivos:

1. **Campo de nombre descriptivo para imágenes** (similar a PDFs)
2. **Generación automática de imagen preview** (500px para tarjetas/carruseles)
3. **Corrección de vista previa de imágenes** en Filament con MinIO
4. **Organización de archivos por carpetas** en MinIO

---

## 🖼️ Sistema de Imágenes Mejorado

### Generación Dual de Imágenes

Cuando se sube una imagen al sistema, ahora se generan **dos versiones automáticamente**:

#### 1. Imagen Optimizada (Principal)
- **Dimensiones:** Máximo 1920x1080px
- **Formato:** JPG
- **Calidad:** 85%
- **Uso:** Vista completa de noticias, galerías
- **Nombre:** `01KG783TCE0T4KYM4YHSFPKN33.jpg`

#### 2. Imagen Preview (Miniatura)
- **Dimensiones:** 500px de ancho (altura proporcional)
- **Formato:** JPG
- **Calidad:** 80%
- **Uso:** Tarjetas, carruseles, listados
- **Nombre:** `01KG783TCE0T4KYM4YHSFPKN33_preview.jpg` (mismo base + sufijo)

### Ventajas del Sistema Dual

✅ **Rendimiento:** Cargas más rápidas en listados con imágenes pequeñas  
✅ **Ancho de banda:** Menos datos transferidos en previsualizaciones  
✅ **UX mejorada:** Tiempos de carga perceptibles más cortos  
✅ **Calidad óptima:** Imagen completa disponible cuando se necesita

---

## 📁 Estructura de Archivos en MinIO

```
actea/  (bucket)
├── news/
│   ├── images/
│   │   ├── 01KG783TCE0T4KYM4YHSFPKN33.jpg          ← Optimizada (1920x1080)
│   │   ├── 01KG783TCE0T4KYM4YHSFPKN33_preview.jpg  ← Preview (500px)
│   │   ├── 01KG7DRMTE1X5KQC32YHSABCD.jpg
│   │   ├── 01KG7DRMTE1X5KQC32YHSABCD_preview.jpg
│   │   └── ...
│   └── pdfs/
│       ├── 01KG783TCKDH9VKQC89Y59J3S2.pdf
│       └── ...
├── routes/  (futuro)
│   ├── images/
│   └── gpx/
└── pois/  (futuro)
    └── images/
```

---

## 🗄️ Cambios en Base de Datos

### Migración Ejecutada

**Archivo:** `2026_01_30_182745_add_main_image_filename_to_news_table.php`

```php
Schema::table('news', function (Blueprint $table) {
    $table->string('main_image_filename', 255)
        ->nullable()
        ->after('main_image')
        ->comment('Nombre descriptivo de la imagen principal');
});
```

### Tabla `news` Actualizada

```sql
news
├── id
├── title
├── slug
├── content
├── title_en
├── content_en
├── main_image              ← Ruta: news/images/01KG783....jpg
├── main_image_filename     ← NUEVO: "Evento Verano 2026"
├── pdf_file                ← Ruta: news/pdfs/01KG783....pdf
├── pdf_filename            ← "Reglamento 2026"
├── published_at
├── status
├── user_id
├── created_at
├── updated_at
└── deleted_at
```

---

## 🔧 Cambios en el Código

### 1. ImageService - Generación Dual

**Archivo:** [app/Services/ImageService.php](app/Services/ImageService.php)

**Método actualizado:**
```php
public function processAndStore(UploadedFile $file, string $folder = 'news/images'): array
{
    $baseFilename = Str::ulid()->toBase32();
    
    // Leer imagen original
    $image = $this->imageManager->read($file->getPathname());
    
    // Imagen optimizada (1920x1080)
    $optimizedImage = clone $image;
    $optimizedImage->scale(width: 1920, height: 1080);
    $encodedOptimized = $optimizedImage->toJpeg(quality: 85);
    
    // Imagen preview (500px)
    $previewImage = clone $image;
    $previewImage->scale(width: 500);
    $encodedPreview = $previewImage->toJpeg(quality: 80);
    
    // Guardar ambas en MinIO
    $path = "{$folder}/{$baseFilename}.jpg";
    $previewPath = "{$folder}/{$baseFilename}_preview.jpg";
    
    Storage::disk('minio')->put($path, (string) $encodedOptimized, 'public');
    Storage::disk('minio')->put($previewPath, (string) $encodedPreview, 'public');
    
    return [
        'path' => $path,
        'preview_path' => $previewPath,
    ];
}
```

**Cambios clave:**
- Retorna array con ambas rutas en lugar de solo string
- Usa `clone` para mantener imagen original intacta
- Genera preview con ancho de 500px (altura proporcional)
- Sufijo `_preview` para identificación fácil

### 2. Modelo News - Accessor para Preview

**Archivo:** [app/Models/News.php](app/Models/News.php)

**Nuevos métodos:**
```php
/**
 * Obtener URL de imagen preview para tarjetas/carruseles
 */
public function getMainImagePreviewUrlAttribute(): ?string
{
    if (!$this->main_image) {
        return null;
    }

    // Reemplazar .jpg por _preview.jpg
    $previewPath = str_replace('.jpg', '_preview.jpg', $this->main_image);
    
    return \Storage::disk('minio')->url($previewPath);
}
```

**Uso en código:**
```php
$news = News::first();

// Imagen completa para vista detallada
echo $news->main_image_url;
// http://localhost:9000/actea/news/images/01KG783TCE0T4KYM4YHSFPKN33.jpg

// Preview para tarjeta
echo $news->main_image_preview_url;
// http://localhost:9000/actea/news/images/01KG783TCE0T4KYM4YHSFPKN33_preview.jpg

// Nombre descriptivo
echo $news->main_image_filename;
// "Evento Verano 2026"
```

### 3. NewsResource - Campo de Nombre

**Archivo:** [app/Filament/Resources/NewsResource.php](app/Filament/Resources/NewsResource.php)

**Formulario actualizado:**
```php
Forms\Components\FileUpload::make('main_image')
    ->label('Imagen Principal')
    ->image()
    ->disk('minio')
    ->directory('news/images')
    ->visibility('public')
    ->live()  // ← Actualiza formulario en tiempo real
    ->helperText('Se generará versión optimizada (1920x1080) y preview (500px).')
    ->columnSpanFull(),

Forms\Components\TextInput::make('main_image_filename')
    ->label('Nombre de la Imagen')
    ->maxLength(255)
    ->helperText('Nombre descriptivo (ej: "Evento Verano 2026")')
    ->visible(fn (Forms\Get $get): bool => filled($get('main_image')))  // ← Solo si hay imagen
    ->columnSpanFull(),
```

**Características:**
- Campo `main_image_filename` aparece automáticamente al subir imagen
- Se oculta si no hay imagen seleccionada
- Similar al comportamiento de `pdf_filename`

---

## ✅ Corrección de Vista Previa

### Problema Original

Al editar una noticia y hacer clic en la vista previa de la imagen en Filament, se quedaba cargando eternamente porque:
1. La URL apuntaba a storage local en lugar de MinIO
2. El FileUpload no tenía configurado el disco correcto

### Solución Implementada

**Configuración correcta en FileUpload:**
```php
Forms\Components\FileUpload::make('main_image')
    ->disk('minio')              // ← Usa disco MinIO
    ->visibility('public')       // ← URLs públicas
    ->directory('news/images')   // ← Carpeta organizada
```

**Accessor en modelo:**
```php
public function getMainImageUrlAttribute(): ?string
{
    return \Storage::disk('minio')->url($this->main_image);
}
```

Ahora Filament puede:
- ✅ Mostrar vista previa correctamente
- ✅ Cargar imagen desde MinIO
- ✅ Permitir reemplazo de imagen
- ✅ Descargar imagen desde el panel

---

## 🎨 Uso en Frontend (Futuro)

### Ejemplo en Blade

```blade
{{-- Tarjeta de noticia (usa preview) --}}
<div class="news-card">
    <img src="{{ $news->main_image_preview_url }}" 
         alt="{{ $news->main_image_filename ?? $news->title }}"
         class="w-full h-48 object-cover">
    
    <h3>{{ $news->title }}</h3>
    <p>{{ Str::limit($news->content, 100) }}</p>
</div>

{{-- Vista completa de noticia (usa optimizada) --}}
<article class="news-detail">
    <img src="{{ $news->main_image_url }}" 
         alt="{{ $news->main_image_filename ?? $news->title }}"
         class="w-full max-w-4xl mx-auto">
    
    <h1>{{ $news->title }}</h1>
    <div>{!! $news->content !!}</div>
</article>
```

### Ejemplo en API JSON

```json
{
  "id": 1,
  "title": "Nueva Ruta de Senderismo",
  "slug": "nueva-ruta-de-senderismo",
  "images": {
    "full": "http://localhost:9000/actea/news/images/01KG783TCE0T4KYM4YHSFPKN33.jpg",
    "preview": "http://localhost:9000/actea/news/images/01KG783TCE0T4KYM4YHSFPKN33_preview.jpg",
    "alt": "Evento Verano 2026"
  },
  "content": "...",
  "published_at": "2026-01-30T10:00:00Z"
}
```

---

## 📊 Comparativa de Tamaños

### Imagen Original: 3000x2000px (2.5MB)

**Después del procesamiento:**

| Versión | Dimensiones | Calidad | Tamaño | Uso |
|---------|-------------|---------|--------|-----|
| **Optimizada** | 1920x1280px | 85% | ~450KB | Vista completa |
| **Preview** | 500x333px | 80% | ~45KB | Tarjetas/Listados |

**Ahorro:** 90% en preview vs imagen original

---

## 🧪 Pruebas

### 1. Crear Noticia Nueva

```bash
# 1. Ir al panel
http://localhost/admin/news/create

# 2. Completar formulario
Título: "Prueba de Imágenes Preview"
Contenido: "Probando el sistema dual de imágenes"

# 3. Subir imagen
- Seleccionar archivo JPG/PNG
- Esperar procesamiento
- Campo "Nombre de la Imagen" aparece automáticamente
- Escribir: "Imagen de Prueba"

# 4. Guardar como borrador
```

### 2. Verificar en MinIO

```
http://localhost:9001

# Navegar a: actea > news > images
# Deberías ver:
- 01KG783TCE0T4KYM4YHSFPKN33.jpg          (Optimizada)
- 01KG783TCE0T4KYM4YHSFPKN33_preview.jpg  (Preview)
```

### 3. Verificar URLs en Código

```php
$news = News::first();

// Verificar que ambas URLs funcionan
dump([
    'full' => $news->main_image_url,
    'preview' => $news->main_image_preview_url,
    'filename' => $news->main_image_filename,
]);
```

### 4. Editar Noticia Existente

```bash
# 1. Ir a editar noticia
http://localhost/admin/news/1/edit

# 2. Verificar vista previa de imagen
- Click en imagen actual
- Debería cargarse correctamente (no infinitamente)
- Puedes reemplazar la imagen
- Campo de nombre editable
```

---

## 🔍 Troubleshooting

### Problema: Vista previa se queda cargando

**Causa:** MinIO no está corriendo o mal configurado

**Solución:**
```bash
# Verificar MinIO
docker ps | grep minio

# Reiniciar si es necesario
docker-compose restart minio

# Verificar .env
cat .env | grep MINIO
```

### Problema: Solo se genera imagen optimizada, no preview

**Causa:** Código antiguo de ImageService en caché

**Solución:**
```bash
php artisan config:clear
php artisan cache:clear
php artisan view:clear
```

### Problema: No aparece campo "Nombre de la Imagen"

**Causa:** Campo `main_image` no está marcado como `live()`

**Solución:** Ya corregido en NewsResource con `->live()`

### Problema: URLs con caracteres extraños

**Causa:** Bucket MinIO no configurado como público

**Solución:**
```bash
docker exec actea_minio mc anonymous set download local/actea
```

---

## 🎯 Próximos Pasos

1. **Implementar en otros recursos:**
   - Rutas (RouteResource)
   - Puntos de Interés (POIResource)
   - Páginas estáticas

2. **API para Frontend:**
   - Endpoint que retorne URLs de preview
   - Incluir nombres descriptivos de imágenes
   - Lazy loading con preview primero

3. **Optimizaciones adicionales:**
   - Generar múltiples tamaños (thumbnails)
   - Formato WebP para mejor compresión
   - Lazy loading progresivo

4. **Migración de imágenes existentes:**
   - Script para procesar imágenes antiguas
   - Generar previews retroactivamente
   - Actualizar referencias

---

## 📝 Resumen de Archivos Modificados

### Nuevos Archivos
- `database/migrations/2026_01_30_182745_add_main_image_filename_to_news_table.php`
- `ACTUALIZACION_IMAGENES_PREVIEW.md` (este archivo)

### Archivos Modificados
- `app/Services/ImageService.php` - Generación dual de imágenes
- `app/Models/News.php` - Accessor para preview y campo filename
- `app/Filament/Resources/NewsResource.php` - Campo de nombre de imagen
- `app/Services/PdfService.php` - Ya usa MinIO correctamente

### Comandos Ejecutados
```bash
php artisan make:migration add_main_image_filename_to_news_table --table=news
php artisan migrate
docker-compose up -d  # Asegurar MinIO corriendo
```

---

## ✨ Beneficios Finales

### Para Editores/Administradores:
- ✅ Nombres descriptivos para identificar imágenes
- ✅ Vista previa funcional en Filament
- ✅ Procesamiento automático (no requiere herramientas externas)
- ✅ Organización clara en carpetas

### Para Desarrolladores Frontend:
- ✅ Dos versiones de imagen disponibles
- ✅ URLs públicas accesibles
- ✅ Nombres descriptivos para alt text
- ✅ Mejor rendimiento en listados

### Para Usuarios Finales:
- ✅ Carga más rápida de páginas
- ✅ Menos consumo de datos móviles
- ✅ Mejor experiencia de usuario
- ✅ Imágenes de alta calidad cuando se necesitan

---

**Última actualización:** 30 de Enero, 2026
