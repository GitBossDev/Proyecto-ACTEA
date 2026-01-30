# Implementación de MinIO y Coordenadas de Rutas

**Proyecto:** Turismo Alto Campo - Backend ACTEA  
**Fecha:** 30 de Enero, 2026

---

## 📋 Resumen de Cambios

Este documento detalla dos implementaciones importantes:

1. **MinIO:** Almacenamiento local S3-compatible para archivos multimedia
2. **Coordenadas en Rutas:** Campos de latitud/longitud para punto inicial

---

## 🗄️ Parte 1: MinIO - Almacenamiento de Archivos

### ¿Qué es MinIO?

MinIO es un servidor de almacenamiento de objetos de alto rendimiento, compatible con la API de Amazon S3. Funciona como una "nube local" para almacenar todos los archivos del proyecto.

**Ventajas:**
- ✅ Compatible con S3 (mismo código funciona en AWS)
- ✅ Almacenamiento local sin costos externos
- ✅ Interfaz web para gestionar archivos
- ✅ URLs públicas para acceso directo
- ✅ Escalable y de alto rendimiento

### Tipos de Archivos Almacenados

- **Imágenes:** JPG, PNG, WebP, HEIC (noticias, rutas, POIs)
- **PDFs:** Documentos adjuntos a noticias
- **Videos:** Contenido multimedia (futuro)
- **GPX:** Archivos de rutas GPS (futuro)

---

## 🚀 Configuración de MinIO

### 1. Docker Compose

Se agregó el servicio MinIO al [docker-compose.yml](docker-compose.yml):

```yaml
services:
  minio:
    image: minio/minio:latest
    container_name: actea_minio
    ports:
      - "9000:9000"  # API
      - "9001:9001"  # Console Web UI
    environment:
      MINIO_ROOT_USER: "actea_admin"
      MINIO_ROOT_PASSWORD: "ActeaSecure2026!"
      MINIO_REGION: "us-east-1"
    command: server /data --console-address ":9001"
    volumes:
      - minio_data:/data
    networks:
      - actea_network

  minio_setup:
    # Crea bucket 'actea' automáticamente al iniciar
    image: minio/mc:latest
    depends_on:
      minio:
        condition: service_healthy
    entrypoint: >
      /bin/sh -c "
      mc alias set myminio http://minio:9000 actea_admin ActeaSecure2026!;
      mc mb myminio/actea --ignore-existing;
      mc anonymous set download myminio/actea;
      exit 0;
      "
```

### 2. Iniciar Servicios

```bash
# Levantar MinIO y LibreTranslate
docker-compose up -d

# Verificar que estén corriendo
docker ps
```

**Acceso a la Consola Web:**
- URL: http://localhost:9001
- Usuario: `actea_admin`
- Contraseña: `ActeaSecure2026!`

### 3. Variables de Entorno (.env)

Agregar al archivo `.env`:

```env
# MinIO Configuration
MINIO_ACCESS_KEY=actea_admin
MINIO_SECRET_KEY=ActeaSecure2026!
MINIO_REGION=us-east-1
MINIO_BUCKET=actea
MINIO_ENDPOINT=http://localhost:9000
MINIO_URL=http://localhost:9000
```

### 4. Filesystem Laravel

Se configuró el disco `minio` en [config/filesystems.php](config/filesystems.php):

```php
'minio' => [
    'driver' => 's3',
    'key' => env('MINIO_ACCESS_KEY', 'actea_admin'),
    'secret' => env('MINIO_SECRET_KEY', 'ActeaSecure2026!'),
    'region' => env('MINIO_REGION', 'us-east-1'),
    'bucket' => env('MINIO_BUCKET', 'actea'),
    'url' => env('MINIO_URL', 'http://localhost:9000'),
    'endpoint' => env('MINIO_ENDPOINT', 'http://localhost:9000'),
    'use_path_style_endpoint' => true,
],
```

---

## 🔧 Cambios en el Código

### 1. ImageService

**Archivo:** [app/Services/ImageService.php](app/Services/ImageService.php)

**Cambios principales:**
- ✅ Almacena en disco `minio` en lugar de `public`
- ✅ Usa ULID para nombres de archivo únicos (formato: `01KG783TCE0T4KYM4YHSFPKN33.jpg`)
- ✅ Método `getUrl()` para obtener URLs de MinIO
- ✅ Convertir imágenes a JPG y redimensionar a 1920x1080

**Ejemplo de uso:**
```php
$imageService = app(ImageService::class);
$path = $imageService->processAndStore($uploadedFile, 'news/images');
// Resultado: "news/images/01KG783TCE0T4KYM4YHSFPKN33.jpg"

$url = $imageService->getUrl($path);
// URL: "http://localhost:9000/actea/news/images/01KG783TCE0T4KYM4YHSFPKN33.jpg"
```

### 2. PdfService

**Archivo:** [app/Services/PdfService.php](app/Services/PdfService.php)

**Cambios principales:**
- ✅ Almacena en disco `minio`
- ✅ Usa ULID para nombres de archivo
- ✅ Método `getUrl()` para obtener URLs de MinIO
- ✅ Validación de tamaño máximo 10MB

**Ejemplo de uso:**
```php
$pdfService = app(PdfService::class);
$result = $pdfService->store($uploadedFile, 'news/pdfs');
// Resultado: [
//   'path' => 'news/pdfs/01KG783TCKDH9VKQC89Y59J3S2.pdf',
//   'original_name' => 'Documento Original.pdf'
// ]

$url = $pdfService->getUrl($result['path']);
// URL: "http://localhost:9000/actea/news/pdfs/01KG783TCKDH9VKQC89Y59J3S2.pdf"
```

### 3. Modelo News

**Archivo:** [app/Models/News.php](app/Models/News.php)

**Cambios en accessors:**
```php
// ANTES (usando storage/public)
public function getMainImageUrlAttribute(): ?string
{
    return $this->main_image ? asset('storage/' . $this->main_image) : null;
}

// AHORA (usando MinIO)
public function getMainImageUrlAttribute(): ?string
{
    if (!$this->main_image) {
        return null;
    }
    return \Storage::disk('minio')->url($this->main_image);
}
```

**URLs generadas:**
- Antes: `http://localhost/storage/news/images/1738247120_abc123.jpg`
- Ahora: `http://localhost:9000/actea/news/images/01KG783TCE0T4KYM4YHSFPKN33.jpg`

### 4. NewsResource (Filament)

**Archivo:** [app/Filament/Resources/NewsResource.php](app/Filament/Resources/NewsResource.php)

**Cambios en FileUpload:**
```php
Forms\Components\FileUpload::make('main_image')
    ->label('Imagen Principal')
    ->image()
    ->disk('minio')  // ← Nuevo
    ->directory('news/images')
    ->visibility('public')  // ← Nuevo
    ->helperText('Almacenado en MinIO.')
    
Forms\Components\FileUpload::make('pdf_file')
    ->label('Documento PDF')
    ->disk('minio')  // ← Nuevo
    ->directory('news/pdfs')
    ->visibility('public')  // ← Nuevo
```

---

## 📂 Estructura de Carpetas en MinIO

```
actea/  (bucket)
├── news/
│   ├── images/
│   │   ├── 01KG783TCE0T4KYM4YHSFPKN33.jpg
│   │   ├── 01KG7DRMTE1X5KQC32YHSABCD.jpg
│   │   └── ...
│   └── pdfs/
│       ├── 01KG783TCKDH9VKQC89Y59J3S2.pdf
│       ├── 01KG7DPQXE2Y6LRD43ZITBCDE.pdf
│       └── ...
├── routes/  (futuro)
│   ├── images/
│   └── gpx/
├── pois/  (futuro)
│   └── images/
└── videos/  (futuro)
```

---

## 🔍 Verificación de MinIO

### Consola Web

1. Abrir: http://localhost:9001
2. Login: `actea_admin` / `ActeaSecure2026!`
3. Ver bucket `actea` con archivos

### Desde Laravel

```php
use Illuminate\Support\Facades\Storage;

// Verificar conexión
Storage::disk('minio')->exists('test.txt');

// Listar archivos
Storage::disk('minio')->files('news/images');

// Subir archivo de prueba
Storage::disk('minio')->put('test.txt', 'Hello MinIO!', 'public');

// Obtener URL pública
$url = Storage::disk('minio')->url('test.txt');
echo $url; // http://localhost:9000/actea/test.txt
```

### Desde Terminal

```bash
# Verificar que el contenedor esté corriendo
docker ps | grep minio

# Ver logs
docker logs actea_minio

# Acceder al contenedor
docker exec -it actea_minio sh
```

---

## 🗺️ Parte 2: Coordenadas de Punto Inicial en Rutas

### Migración Ejecutada

**Archivo:** `database/migrations/2026_01_30_111243_add_start_coordinates_to_routes_table.php`

```php
Schema::table('routes', function (Blueprint $table) {
    $table->decimal('start_latitude', 10, 8)
        ->nullable()
        ->comment('Latitud del punto inicial de la ruta');
    
    $table->decimal('start_longitude', 11, 8)
        ->nullable()
        ->comment('Longitud del punto inicial de la ruta');
    
    // Índice para búsquedas por coordenadas
    $table->index(['start_latitude', 'start_longitude'], 'routes_start_coords_index');
});
```

**Estado:** ✅ Migración ejecutada exitosamente

### Estructura de Tabla `routes`

**Columnas actualizadas:**
```sql
routes
├── id
├── name
├── slug
├── description
├── distance_km
├── duration_hours
├── difficulty
├── elevation_positive
├── elevation_negative
├── max_altitude
├── min_altitude
├── start_latitude  ← NUEVO (nullable)
├── start_longitude ← NUEVO (nullable)
├── status
├── user_id
├── created_at
├── updated_at
└── deleted_at
```

### Uso Futuro (Pendiente)

**Cuando se implemente RouteResource en Filament:**

1. **Formulario de Creación:**
   - Campo de mapa interactivo para seleccionar punto inicial
   - Campos numéricos para latitud/longitud
   - Validación de rangos válidos

2. **Tabla de Listado:**
   - Mostrar coordenadas
   - Link para abrir en Google Maps
   - Filtrar por proximidad geográfica

3. **API Pública:**
   - Buscar rutas cercanas a una ubicación
   - Calcular distancia desde posición del usuario
   - Integrar con mapas interactivos en frontend

**Ejemplo de código futuro:**
```php
// RouteResource.php (futuro)
Forms\Components\Grid::make(2)
    ->schema([
        Forms\Components\TextInput::make('start_latitude')
            ->label('Latitud Inicial')
            ->numeric()
            ->minValue(-90)
            ->maxValue(90)
            ->step(0.00000001),
        
        Forms\Components\TextInput::make('start_longitude')
            ->label('Longitud Inicial')
            ->numeric()
            ->minValue(-180)
            ->maxValue(180)
            ->step(0.00000001),
    ]),

// O mejor: campo de mapa interactivo
Forms\Components\View::make('forms.map-picker')
    ->label('Ubicación del Punto Inicial')
```

**Por ahora:** Los campos existen en la BD pero no tienen lógica de población. Se poblarán cuando se cree el formulario de rutas.

---

## 🧪 Pruebas

### Prueba 1: Subir Noticia con Imagen

1. Ir a: http://localhost/admin/news/create
2. Completar formulario
3. Subir imagen principal
4. Guardar como borrador
5. Verificar en MinIO consola: http://localhost:9001
6. Ver imagen en: `actea/news/images/`

### Prueba 2: Verificar URLs

```php
$news = News::first();
echo $news->main_image_url;
// http://localhost:9000/actea/news/images/01KG783TCE0T4KYM4YHSFPKN33.jpg

echo $news->pdf_url;
// http://localhost:9000/actea/news/pdfs/01KG783TCKDH9VKQC89Y59J3S2.pdf
```

### Prueba 3: Eliminar Archivos

```php
// Al eliminar noticia, los archivos se eliminan de MinIO
$news->delete();
// Los archivos main_image y pdf_file se eliminan automáticamente
```

---

## 🔐 Seguridad y Producción

### Credenciales

**⚠️ IMPORTANTE:** Cambiar credenciales en producción

```env
# Producción
MINIO_ACCESS_KEY=tu_clave_segura
MINIO_SECRET_KEY=tu_contraseña_muy_segura_y_larga
```

### Backups

```bash
# Backup del volumen de MinIO
docker run --rm \
  -v actea_minio_data:/data \
  -v $(pwd)/backup:/backup \
  alpine tar czf /backup/minio-backup-$(date +%Y%m%d).tar.gz /data

# Restaurar
docker run --rm \
  -v actea_minio_data:/data \
  -v $(pwd)/backup:/backup \
  alpine tar xzf /backup/minio-backup-20260130.tar.gz -C /
```

### URLs Públicas

En producción, configurar dominio personalizado:

```env
MINIO_URL=https://cdn.turismoaltocampo.com
MINIO_ENDPOINT=https://cdn.turismoaltocampo.com
```

---

## 📊 Resumen de Archivos Modificados

### Nuevos Archivos
- `database/migrations/2026_01_30_111243_add_start_coordinates_to_routes_table.php`
- `IMPLEMENTACION_MINIO_COORDENADAS.md` (este archivo)

### Archivos Modificados
- `docker-compose.yml` - Agregado servicio MinIO
- `config/filesystems.php` - Configurado disco minio
- `app/Services/ImageService.php` - Cambio a MinIO + ULID
- `app/Services/PdfService.php` - Cambio a MinIO + ULID
- `app/Models/News.php` - URLs con MinIO
- `app/Filament/Resources/NewsResource.php` - FileUpload con disco minio

### Comandos Ejecutados
```bash
php artisan make:migration add_start_coordinates_to_routes_table --table=routes
php artisan migrate
docker-compose up -d
```

---

## 🎯 Próximos Pasos

1. **Implementar RouteResource con:**
   - Campo de mapa para seleccionar coordenadas iniciales
   - Subida de archivos GPX
   - Galería de imágenes de la ruta

2. **Implementar POIResource con:**
   - Coordenadas del punto de interés
   - Galería de imágenes

3. **Migrar archivos existentes:**
   - Si ya tienes archivos en `storage/app/public`
   - Script de migración a MinIO

4. **Configurar CDN en producción:**
   - Usar MinIO detrás de Nginx/Cloudflare
   - SSL/HTTPS para URLs seguras

---

## 🆘 Troubleshooting

### MinIO no inicia

```bash
# Ver logs
docker logs actea_minio

# Reiniciar servicio
docker-compose restart minio
```

### Error "Connection refused"

```bash
# Verificar que esté corriendo
docker ps | grep minio

# Verificar puerto 9000
netstat -an | grep 9000
```

### Archivos no se suben

```bash
# Verificar permisos en Docker
docker exec actea_minio ls -la /data

# Verificar bucket existe
docker exec actea_minio mc ls local/actea
```

### URLs no funcionan

1. Verificar `.env` tiene las variables correctas
2. Limpiar caché de configuración:
   ```bash
   php artisan config:clear
   php artisan cache:clear
   ```
3. Verificar bucket es público:
   ```bash
   docker exec actea_minio mc anonymous set download local/actea
   ```

---

**Última actualización:** 30 de Enero, 2026
