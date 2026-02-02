# Verificación de Archivos Subidos

## Problemas Solucionados ✅

### 1. Slug Duplicado  
**Problema:** Al crear noticias con títulos idénticos, generaba error de constraint violation.

**Causa Raíz:** Filament establece el campo `slug` desde `$this->data` ANTES de que se dispare el evento `creating` del modelo. El método `boot()` nunca se ejecutaba a tiempo.

**Solución:** 
- Agregado método `mutateFormDataBeforeCreate()` en CreateNews.php
- Genera slug único ANTES de que Filament cree el registro
- Método `News::generateUniqueSlug()` ahora es público (antes protected)
- Contador comienza desde 2: `titulo`, `titulo-2`, `titulo-3`

**Archivos:**
- [CreateNews.php](app/Filament/Resources/NewsResource/Pages/CreateNews.php#L19-L32)
- [News.php](app/Models/News.php#L75-L103)

---

### 2. Array to String Conversion + Archivos no procesados ⚠️ CAUSA RAÍZ
**Problema:** Error al procesar archivos subidos desde Livewire Y archivos acumulándose en livewire-tmp sin procesarse.

**Causa Raíz REAL:** 
1. **Campos con `dehydrated(false)` NO están en `$this->data`**
   - Los FileUpload tienen `->dehydrated(false)` para no incluirlos en el guardado del modelo
   - Filament/Livewire los guarda en el estado del formulario, NO en `$this->data`
   - `processUploadedFiles()` intentaba acceder a `$this->data['main_image_temp']` que siempre era `null`
   - Por eso los archivos nunca se procesaban y se acumulaban en livewire-tmp

2. **Livewire devuelve arrays**
   - Cuando sí hay valor, devuelve array de rutas, no string individual

**Solución:** 
- Usar `$this->form->getState()` en lugar de `$this->data` para acceder a campos dehydrated
- Detectar si es array y extraer primer elemento
- Modificado `CreateNews::processUploadedFiles()` y `EditNews::processUploadedFiles()`

**Archivos:**
- [CreateNews.php](app/Filament/Resources/NewsResource/Pages/CreateNews.php#L140-L170)
- [EditNews.php](app/Filament/Resources/NewsResource/Pages/EditNews.php#L138-L175)

```php
// INCORRECTO - No funciona con dehydrated(false)
if (!empty($this->data['main_image_temp'])) { // Siempre null!
    $imagePath = $this->data['main_image_temp'];
}

// CORRECTO - Accede al estado completo del formulario
$formState = $this->form->getState();
if (!empty($formState['main_image_temp'])) {
    $imagePath = $formState['main_image_temp'];
    if (is_array($imagePath)) {
        $imagePath = $imagePath[0] ?? null;
    }
}
```

---

### 3. Previsualización en Edición
**Problema:** No se veía la imagen actual al editar una noticia.

**Causa:** No había campo en el formulario para mostrar la imagen existente, solo para subir nueva.

**Solución:** 
- Agregado campo `Placeholder` que muestra imagen preview actual
- Detecta automáticamente si la imagen está en MinIO o storage local
- URLs usan proxy `/minio-proxy/` que maneja fallback automático
- Solo visible en modo edición si existe imagen

**Archivos:**
- [NewsResource.php](app/Filament/Resources/NewsResource.php#L82-L113)
- [Resource.php](app/Models/Resource.php#L80-L104) - URLs simplificadas usando proxy

**Mejora en Resource Model:**
- Método `getUrlAttribute()` y `getPreviewUrlAttribute()` ahora siempre usan proxy
- El proxy `/minio-proxy/` detecta automáticamente MinIO o storage local
- No más detección costosa de existencia en cada llamada

---

## Verificación de Imágenes Generadas

### MinioService Mejorado

**Problema anterior:** `isAvailable()` usaba `Storage::disk('minio')->exists('')` que podía fallar.

**Solución:** Ahora hace test de escritura/lectura:
1. Escribe archivo temporal `test-availability-{timestamp}.txt`
2. Lee el archivo y verifica contenido
3. Elimina el archivo
4. Solo retorna `true` si todas las operaciones tienen éxito

**Archivo:** [MinioService.php](app/Services/MinioService.php#L18-L56)

**Beneficios:**
- Test más robusto de conectividad y permisos
- Logs detallados en cada paso
- Verifica write + read + delete

---

### Especificaciones de ImageService

El servicio genera **2 versiones** de cada imagen subida:

#### 1. Imagen Optimizada (1080p)
- **Dimensiones:** Máximo 1920x1080px manteniendo proporción
- **Formato:** JPEG
- **Calidad:** 85%
- **Nombre:** `{ULID}.jpg` (ejemplo: `01JHTK8N7XQAZ0W9C9E1B2P3Y4.jpg`)

#### 2. Imagen Preview (500px)
- **Dimensiones:** 500px de ancho manteniendo proporción
- **Formato:** JPEG
- **Calidad:** 80%
- **Nombre:** `{ULID}_preview.jpg` (ejemplo: `01JHTK8N7XQAZ0W9C9E1B2P3Y4_preview.jpg`)

**Archivo:** [app/Services/ImageService.php](app/Services/ImageService.php#L38-L200)

### Ubicación de Archivos

Los archivos se almacenan en:

1. **MinIO (prioritario):** `bucket: actea` → `news/images/`
2. **Fallback (storage local):** `storage/app/public/news/images/`

El sistema detecta automáticamente si MinIO está disponible y usa fallback si es necesario.

---

## Endpoints de Diagnóstico

### 1. Verificar Conectividad MinIO
```
URL: https://proyectoactea.com/debug-minio
```

**Muestra:**
- Configuración de MinIO (endpoint, bucket, región)
- Resolución DNS del host `minio`
- Conectividad HTTP al health endpoint
- Listado de archivos en bucket
- Test de escritura

### 2. Verificar Recursos en Base de Datos
```
URL: https://proyectoactea.com/debug-resources
```

**Muestra últimas 20 imágenes:**
- ID, nombre, fecha, tamaño
- Path en MinIO
- **Verificación de existencia:**
  - ✓/✗ Archivo principal en MinIO
  - ✓/✗ Preview en MinIO
  - ✓/✗ Archivo principal en storage local
  - ✓/✗ Preview en storage local
- URLs generadas
- Preview visual (si carga correctamente)
- Noticias asociadas

**Archivo:** [routes/debug.php](routes/debug.php)

---

## Cómo Verificar Manualmente

### Opción 1: Via Web (Recomendado)
1. Accede a `https://proyectoactea.com/debug-resources`
2. Verás listado de todas las imágenes con su estado
3. Las imágenes con ✓ verde están correctamente almacenadas
4. Las imágenes con ✗ rojo tienen problemas

### Opción 2: Via Logs
```bash
# Ver logs de uploads
tail -f storage/logs/uploads-*.log

# Ver logs de Laravel
tail -f storage/logs/laravel-*.log
```

### Opción 3: MinIO Console (si está disponible)
```
URL: https://storage.proyectoactea.com
Usuario: actea_admin
Password: ActeaSecure2026!
```

Si el endpoint no es accesible públicamente, MinIO Console no estará disponible desde fuera del contenedor.

---

## Flujo de Carga de Imágenes

```
1. Usuario sube imagen en formulario Filament
   ↓
2. Livewire guarda en storage/app/public/livewire-tmp/
   (retorna array de paths)
   ↓
3. CreateNews::afterCreate() llama processUploadedFiles()
   ↓
4. Se extrae el primer elemento del array
   ↓
5. Se crea UploadedFile desde archivo temporal
   ↓
6. ImageService::processAndStore()
   - Valida imagen
   - Verifica disponibilidad MinIO
   - Genera nombre único (ULID)
   - Crea versión 1080p (85% quality)
   - Crea versión 500px preview (80% quality)
   - Guarda ambas en MinIO o fallback a 'public'
   - Crea registro en tabla 'resources'
   ↓
7. Se vincula resource con news en tabla pivot
   ↓
8. Se elimina archivo temporal de livewire-tmp
   ↓
9. ✅ Imagen disponible en news->mainImage()
```

---

## Acceso a MinIO desde Terminal

**⚠️ IMPORTANTE:** No puedes ejecutar comandos directamente en los contenedores debido a que el servidor reinicia los contenedores al hacerlo.

### Alternativas:

#### 1. Via MinIO Client (mc) - Dentro del contenedor
```bash
# Esto causará restart del contenedor
docker exec -it actea-app-1 sh
mc alias set myminio http://minio:9000 actea_admin ActeaSecure2026!
mc ls myminio/actea/news/images/
```

#### 2. Via PHP (Desde debug route)
Ya implementado en `/debug-minio` - no requiere terminal.

#### 3. Via Storage Facade (Artisan command)
Si necesitas crear un comando personalizado:
```php
use Illuminate\Support\Facades\Storage;

$files = Storage::disk('minio')->allFiles('news/images');
foreach ($files as $file) {
    echo $file . "\n";
}
```

---

## Solución de Problemas

### ✗ MinIO no disponible
**Síntoma:** `debug-minio` muestra error en HTTP connectivity.

**Causa:** Contenedor app no puede conectar con contenedor minio.

**Diagnóstico:**
1. Verificar que servicio minio esté corriendo en Coolify
2. Verificar red Docker (deben estar en misma red)
3. Revisar variable `AWS_ENDPOINT=http://minio:9000`

**Solución temporal:** El sistema usa fallback a `storage/app/public/` automáticamente.

### ✗ Imagen no carga en frontend
**Síntoma:** Preview muestra "Error al cargar imagen".

**Causa posible:**
1. Archivo no existe en MinIO ni en storage local
2. Proxy `/minio-proxy/` no funciona correctamente
3. URL incorrecta en `Resource::getPreviewUrlAttribute()`

**Diagnóstico:**
1. Accede a `/debug-resources`
2. Busca la imagen problemática
3. Verifica qué checks muestran ✗
4. Intenta acceder directamente a la URL del preview

### ✗ Preview no se genera
**Síntoma:** `debug-resources` muestra main ✓ pero preview ✗.

**Causa:** Error en ImageService al generar preview.

**Diagnóstico:**
```bash
# Revisar logs de uploads
tail -100 storage/logs/uploads-YYYY-MM-DD.log | grep "preview"
```

---

## Próximos Pasos

### Configurar Acceso Público a MinIO
Para que las imágenes sean accesibles directamente sin proxy:

1. **En Coolify:** Configurar dominio `storage.proyectoactea.com` apuntando al servicio MinIO
2. **Actualizar variable:** `AWS_URL=https://storage.proyectoactea.com`
3. **Beneficios:**
   - URLs directas a MinIO
   - No pasa por proxy Laravel
   - Mejor performance
   - CDN-friendly

### Migrar Archivos Existentes
Si hay archivos en `storage/app/public/` que necesitan migrarse a MinIO:

```php
// Crear comando Artisan personalizado
php artisan make:command MigrateFilesToMinio

// Implementar:
$localFiles = Storage::disk('public')->allFiles('news/images');
foreach ($localFiles as $file) {
    $content = Storage::disk('public')->get($file);
    Storage::disk('minio')->put($file, $content);
}
```

---

## Estado Actual

- ✅ Slug duplicado: SOLUCIONADO
- ✅ Array conversion: SOLUCIONADO
- ✅ Preview en edición: IMPLEMENTADO
- ✅ Generación de 2 versiones (1080p + 500px): CONFIRMADO
- ✅ Formato JPEG: CONFIRMADO
- ✅ Diagnósticos web: IMPLEMENTADOS
- 🔄 Conectividad MinIO: EN PROGRESO (usando fallback)
- ⏳ Acceso público MinIO: PENDIENTE

**Última actualización:** 2026-02-01
