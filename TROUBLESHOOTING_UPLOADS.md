# Troubleshooting: Carga de Archivos a MinIO

## Problema Resuelto: Error 500 al subir imágenes y PDFs

### Síntomas
- Error 500 al intentar subir archivos en la sección de Noticias
- Los archivos aparecen con error en el Network tab del navegador
- Mensaje: "Error durante la subida, tocar para reintentar"

### Causas Identificadas

1. **Configuración incompleta de MinIO en filesystems.php**
   - Faltaba especificar `visibility` y `throw`/`report`
   - No había opciones de cache y metadata

2. **Variables de entorno inconsistentes**
   - `AWS_URL` no configurada correctamente para acceso público
   - Faltaba usar AWS_* variables estándar de Laravel

3. **Proceso de carga no robusto**
   - Filament intentaba procesar archivos antes de crear el registro
   - No había validación de conexión con MinIO antes de subir

4. **Permisos y storage temporal**
   - Los archivos temporales de Livewire necesitaban mejor manejo

---

## Soluciones Implementadas

### 1. Configuración de filesystems.php

Se actualizó la configuración de MinIO con:

```php
'minio' => [
    'driver' => 's3',
    'key' => env('AWS_ACCESS_KEY_ID', env('MINIO_ACCESS_KEY', 'actea_admin')),
    'secret' => env('AWS_SECRET_ACCESS_KEY', env('MINIO_SECRET_KEY', 'ActeaSecure2026!')),
    'region' => env('AWS_DEFAULT_REGION', env('MINIO_REGION', 'us-east-1')),
    'bucket' => env('AWS_BUCKET', env('MINIO_BUCKET', 'actea')),
    'url' => env('AWS_URL', env('MINIO_URL', 'http://localhost:9000/actea')),
    'endpoint' => env('AWS_ENDPOINT', env('MINIO_ENDPOINT', 'http://localhost:9000')),
    'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', true),
    'visibility' => 'public', // ✅ Nuevo
    'throw' => true, // ✅ Lanzar excepciones en errores
    'report' => true, // ✅ Reportar errores
    'options' => [ // ✅ Nuevo
        'CacheControl' => 'max-age=31536000, public',
        'Metadata' => [
            'uploaded-by' => 'actea',
        ],
    ],
    'stream_reads' => true, // ✅ Optimización de lectura
],
```

### 2. Variables de Entorno (.env.coolify.example)

**IMPORTANTE**: Configurar correctamente en Coolify:

```bash
# Usar AWS_* como estándar (Laravel espera estas variables)
AWS_ACCESS_KEY_ID=actea_admin
AWS_SECRET_ACCESS_KEY=ActeaSecure2026!
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=actea
AWS_ENDPOINT=http://minio:9000
AWS_USE_PATH_STYLE_ENDPOINT=true

# ⚠️ OPCIÓN A: Si MinIO NO es accesible públicamente (recomendado para simplificar)
# Laravel servirá los archivos a través de un proxy interno
AWS_URL=https://tudominio.com  # URL de tu aplicación Laravel

# ⚠️ OPCIÓN B: Si expones MinIO públicamente con Coolify
# AWS_URL=https://minio.tudominio.com  # URL pública de MinIO

# FILESYSTEM_DISK debe apuntar a minio
FILESYSTEM_DISK=minio
```

**Cómo funciona el Proxy de Laravel**:
- Si `AWS_URL` = URL de tu app → Laravel usa la ruta `/minio-proxy/{path}` para servir archivos
- Si `AWS_URL` = URL de MinIO público → Las URLs apuntan directamente a MinIO
- El proxy es automático, no requiere configuración adicional

**Nota sobre AWS_URL**: 
- **OPCIÓN A (Recomendada)**: Usar la URL de tu aplicación Laravel (`https://proyectoactea.com`)
  - Los archivos se sirven a través de Laravel en `/minio-proxy/{path}`
  - No necesitas exponer MinIO públicamente
  - Más seguro y simple
  
- **OPCIÓN B**: Exponer MinIO con un subdominio (`https://minio.proyectoactea.com`)
  - Requiere configurar Coolify para exponer el puerto 9000 de MinIO
  - URLs directas a MinIO (más rápido pero más complejo)

### 3. Nuevo Flujo de Carga

**Antes** (problemático):
```
Usuario sube archivo → Livewire recibe archivo → afterStateUpdated procesa inmediatamente → Error
```

**Ahora** (robusto):
```
Usuario sube archivo → Se guarda en storage/app/public temporal → 
Al guardar registro → Hook afterCreate/afterSave procesa archivos →
Mueve a MinIO y crea registro en BD → Limpia temporales
```

#### Cambios en NewsResource.php

FileUpload ahora usa storage local temporal:

```php
Forms\Components\FileUpload::make('main_image_temp')
    ->disk('public')  // ✅ Storage local temporal
    ->directory('temp/news/images')
    ->visibility('public')
    ->preserveFilenames(false)
    ->dehydrated(false)  // ✅ No guardar en BD directamente
```

#### Nuevos Hooks en CreateNews.php y EditNews.php

```php
protected function afterCreate(): void
{
    $this->processUploadedFiles();
}

protected function processUploadedFiles(): void
{
    // 1. Lee archivo temporal de storage/app/public
    // 2. Valida conexión con MinIO
    // 3. Procesa con ImageService/PdfService
    // 4. Sube a MinIO
    // 5. Crea registro en tabla resources
    // 6. Vincula con noticia
    // 7. Limpia archivos temporales
}
```

### 4. Mejoras en ImageService y PdfService

**Validación de Conexión**:
```php
// Verificar que MinIO está disponible antes de procesar
try {
    Storage::disk('minio')->exists('');
} catch (\Exception $e) {
    throw new \RuntimeException('No se puede conectar con MinIO');
}
```

**Logging Detallado**:
```php
Log::info('ImageService: Guardando en MinIO', [
    'folder' => $folder,
    'filename' => $filename,
    'size' => strlen($encodedOptimized),
]);
```

**Validación de Resultados**:
```php
$putResult = Storage::disk('minio')->put($path, $data, 'public');
if (!$putResult) {
    throw new \RuntimeException('No se pudo guardar en MinIO');
}
```

---

## Pasos de Despliegue en Coolify

### 1. Configurar Variables de Entorno

En Coolify, ir a la aplicación → Environment Variables:

```bash
AWS_ACCESS_KEY_ID=actea_admin
AWS_SECRET_ACCESS_KEY=ActeaSecure2026!
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=actea
AWS_ENDPOINT=http://minio:9000
AWS_USE_PATH_STYLE_ENDPOINT=true
AWS_URL=https://tu-dominio-actea.com
FILESYSTEM_DISK=minio
```

### 2. Verificar docker-compose.yml

Asegurar que MinIO esté configurado correctamente:

```yaml
minio:
  image: minio/minio:latest
  environment:
    MINIO_ROOT_USER: "${AWS_ACCESS_KEY_ID:-actea_admin}"
    MINIO_ROOT_PASSWORD: "${AWS_SECRET_ACCESS_KEY:-ActeaSecure2026!}"
  command: server /data --console-address ":9001"
  healthcheck:
    test: ["CMD", "mc", "ready", "local"]
    interval: 30s
    timeout: 10s
    retries: 3
```

### 3. Verificar que el bucket se cree automáticamente

El servicio `minio_setup` crea el bucket y configura permisos:

```yaml
minio_setup:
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

### 4. Verificar Permisos de Storage

El entrypoint.sh configura automáticamente:

```bash
# Crear directorios necesarios
mkdir -p storage/app/public \
         storage/app/livewire-tmp \
         storage/logs

# Configurar permisos
chown -R actea:actea storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
chmod -R 777 storage/app/livewire-tmp storage/logs
```

### 5. Verificar Logs

Después del despliegue, revisar logs en Coolify:

```bash
# Buscar estas líneas en los logs:
✅ Conexión con base de datos establecida
✅ Migraciones completadas
✅ Assets de Vite encontrados
✅ Escritura en livewire-tmp funciona
✅ Enlace simbólico de storage ya existe
```

---

## Verificación Post-Despliegue

### 1. Verificar MinIO

Acceder a la consola de MinIO (si está expuesta):
- URL: `https://tudominio.com:9001` o mediante port-forward
- Usuario: `actea_admin`
- Contraseña: `ActeaSecure2026!`

Verificar:
- ✅ Bucket "actea" existe
- ✅ Permisos: "download" público configurado

### 2. Probar Carga de Archivos

1. Ir a Panel Admin → Noticias → Crear Nueva
2. Completar título y contenido
3. Subir imagen principal (debería mostrar preview)
4. Subir PDF opcional
5. Guardar como Borrador

**Verificar**:
- ✅ Imagen se procesa y sube
- ✅ Preview se genera
- ✅ PDF se sube (si se agregó)
- ✅ Registro se crea en tabla `resources`
- ✅ Relación se establece en `news_resource`

### 3. Revisar Logs Laravel

En Coolify logs o dentro del contenedor:

```bash
# Ver logs de Laravel
tail -f storage/logs/laravel.log

# Buscar:
ImageService: Procesamiento completado exitosamente
PdfService: PDF almacenado exitosamente
CreateNews: Imagen procesada exitosamente
```

### 4. Verificar URLs Públicas

En la tabla de noticias, verificar que las imágenes se muestren correctamente.

Inspeccionar la URL de la imagen:
```
✅ Correcto: https://tudominio.com/actea/news/images/01JKX123...jpg
❌ Incorrecto: http://minio:9000/actea/news/images/...
```

---

## Troubleshooting Común

### Error: "No se puede conectar con MinIO"

**Causa**: MinIO no está levantado o no es accesible desde el contenedor de Laravel.

**Solución**:
```bash
# 1. Verificar que MinIO esté corriendo
docker ps | grep minio

# 2. Verificar healthcheck de MinIO
docker inspect actea_minio | grep Health -A 10

# 3. Probar conexión desde contenedor Laravel
docker exec -it actea_app sh
nc -zv minio 9000
# Debería responder: minio (172.x.x.x:9000) open
```

### Error: "Access Denied" al subir archivos

**Causa**: Credenciales incorrectas o bucket no tiene permisos.

**Solución**:
```bash
# Dentro del contenedor de MinIO o usando mc local
mc alias set myminio http://minio:9000 actea_admin ActeaSecure2026!
mc anonymous set download myminio/actea
```

### Las imágenes no se muestran públicamente

**Causa**: `AWS_URL` no configurado correctamente o bucket no es público.

**Solución**:
1. Verificar `AWS_URL` en variables de entorno
2. Debe ser la URL pública del dominio, NO incluir `/storage`
3. Verificar política del bucket en consola MinIO

### Archivos temporales no se eliminan

**Causa**: Error en `afterCreate`/`afterSave` antes de llegar a la limpieza.

**Solución**:
```bash
# Limpiar manualmente archivos temporales antiguos
docker exec -it actea_app sh
find storage/app/public/temp -type f -mtime +1 -delete
```

### Error 500 genérico

**Verificar**:
1. Logs de Laravel: `storage/logs/laravel.log`
2. Logs de PHP-FPM: `storage/logs/php-errors.log`
3. Logs de Nginx dentro del contenedor
4. Errores de Filament en consola del navegador

---

## Comandos Útiles

### Limpiar Cache Laravel
```bash
docker exec -it actea_app php artisan config:clear
docker exec -it actea_app php artisan cache:clear
docker exec -it actea_app php artisan view:clear
```

### Verificar Configuración
```bash
# Ver configuración de filesystems
docker exec -it actea_app php artisan tinker
>>> config('filesystems.disks.minio')

# Probar escritura en MinIO
>>> Storage::disk('minio')->put('test.txt', 'Hello MinIO')
>>> Storage::disk('minio')->exists('test.txt')
>>> Storage::disk('minio')->url('test.txt')
>>> Storage::disk('minio')->delete('test.txt')
```

### Ver Logs en Tiempo Real
```bash
# Logs de Laravel
docker exec -it actea_app tail -f storage/logs/laravel.log

# Logs de PHP
docker exec -it actea_app tail -f storage/logs/php-errors.log
```

### Reiniciar Servicios
```bash
# Reiniciar solo la app (no afecta BD ni MinIO)
docker restart actea_app

# Reiniciar todo el stack
docker-compose restart
```

---

## Checklist de Verificación

Antes de desplegar, verificar:

- [ ] Variables de entorno configuradas correctamente
- [ ] `FILESYSTEM_DISK=minio`
- [ ] `AWS_URL` apunta al dominio público
- [ ] `AWS_ENDPOINT` apunta a `http://minio:9000`
- [ ] MinIO healthcheck pasa
- [ ] Bucket "actea" existe con permisos públicos
- [ ] Storage local tiene permisos 775/777
- [ ] php.ini tiene `upload_max_filesize=20M` y `post_max_size=20M`

Después de desplegar, verificar:

- [ ] Subir imagen en Noticias funciona
- [ ] Preview de imagen se genera
- [ ] Subir PDF funciona
- [ ] Imágenes se muestran públicamente
- [ ] URLs de archivos son accesibles
- [ ] No hay errores en logs de Laravel

---

## Notas Adicionales

### Límites de Tamaño

Configurados en:
- **PHP**: `upload_max_filesize=20M`, `post_max_size=20M`
- **Imágenes**: Máximo 5MB (validado en Filament y ImageService)
- **PDFs**: Máximo 10MB (validado en Filament y PdfService)

### Formatos Soportados

- **Imágenes**: JPEG, PNG, WebP, HEIC
- **Documentos**: PDF únicamente

### Procesamiento de Imágenes

1. Original → Redimensionada a máx 1920x1080 (calidad 85%)
2. Preview → 500px ancho (calidad 80%)
3. Formato final: JPEG
4. Nombres anonimizados con ULID

### Seguridad

- Nombres de archivos anonimizados (ULID)
- Validación de MIME types
- Límites de tamaño estrictos
- Archivos temporales se eliminan después de procesarse
- Credenciales de MinIO en variables de entorno

---

**Última actualización**: Febrero 1, 2026
**Versión**: 1.0.0
