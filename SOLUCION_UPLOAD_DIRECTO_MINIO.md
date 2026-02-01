# ✅ SOLUCIÓN FINAL - Upload Directo a MinIO

## 🔍 Problema Identificado

El error 500 ocurría en `/livewire/upload-file` (fase temporal de Livewire), NO en nuestro código de procesamiento.

**Causa raíz:** Livewire intentaba guardar archivos temporales en `storage/app/livewire-tmp`, pero algo fallaba en esa fase (permisos, configuración PHP, límites de memoria, etc.).

## 💡 Solución Implementada

**Cambio de estrategia**: Eliminar dependencia del sistema de uploads temporales de Livewire.

### Antes ❌
```
Usuario → Livewire Upload → storage/app/livewire-tmp → [ERROR 500]
                                    ↓
                          [Nunca llegaba aquí]
                          afterCreate() → MinIO
```

### Ahora ✅
```
Usuario → Livewire Upload → MinIO/temp → afterCreate() → MinIO/final
                             ✅           ✅              ✅
```

## 📝 Cambios Realizados

### 1. NewsResource.php
```php
// ANTES: Upload temporal a disk public
Forms\Components\FileUpload::make('main_image_temp')
    ->disk('public')  // ❌ Causaba error 500
    ->directory('temp/news/images')

// AHORA: Upload directo a MinIO
Forms\Components\FileUpload::make('main_image_temp')
    ->disk('minio')   // ✅ Va directo a MinIO
    ->directory('temp/news/images')
```

### 2. CreateNews.php - processUploadedFiles()

**Flujo actualizado:**
1. Archivo ya está en MinIO (directory: `temp/news/images/`)
2. Descargar contenido de MinIO: `Storage::disk('minio')->get($path)`
3. Crear archivo temporal local en `/tmp/`
4. Crear `UploadedFile` desde archivo local
5. Procesar con ImageService → guarda en `news/images/`
6. Eliminar temporales (MinIO + local)

**Código:**
```php
// El archivo ya está en MinIO
$tempContent = Storage::disk('minio')->get($imagePath);

// Crear archivo local temporal para procesarlo
$tempLocalPath = sys_get_temp_dir() . '/' . basename($imagePath);
file_put_contents($tempLocalPath, $tempContent);

// Procesar con ImageService
$imageService->processAndStore($uploadedFile, 'news/images', ...);

// Limpiar
Storage::disk('minio')->delete($imagePath); // MinIO temp
@unlink($tempLocalPath); // Local temp
```

## ✅ Ventajas

1. **No depende de livewire-tmp** - Elimina el punto de falla
2. **No depende de storage/app/public** - Elimina problemas de permisos
3. **Upload directo a MinIO** - Menos movimientos de archivos
4. **Funciona en cualquier entorno** - Docker, Coolify, local
5. **Logs completos** - DebugLogger en cada paso

## 🎯 Estructura Final en MinIO

```
actea/
├── temp/
│   ├── news/
│   │   ├── images/     # Uploads temporales de Filament
│   │   └── pdfs/       # PDFs temporales
│   └── [eliminados después de procesarlos]
├── news/
│   ├── images/         # Imágenes optimizadas finales (1920x1080)
│   ├── previews/       # Previews (500px)
│   └── pdfs/           # PDFs finales
```

## 🚀 Despliegue

```bash
git add .
git commit -m "fix: upload directo a MinIO sin livewire-tmp"
git push origin main
```

## 🔍 Qué Verás en los Logs

```
[2026-02-01 12:45:00] DEBUG: REQUEST INICIADO | {"method":"POST","uri":"/livewire/update"}
[2026-02-01 12:45:01] 📤 INICIO processUploadedFiles (CREATE) | {"news_id":123}
[2026-02-01 12:45:01] 🎨 Procesando imagen principal | {"temp_path":"temp/news/images/abc.jpg"}
[2026-02-01 12:45:01] 🔍 Archivo descargado de MinIO | {"minio_path":"temp/...","size_bytes":123456}
[2026-02-01 12:45:02] ✅ UploadedFile creado | {"name":"foto.jpg","size_mb":0.12}
[2026-02-01 12:45:02] 📤 Llamando a ImageService
[2026-02-01 12:45:02] 🎨 [ImageService] INICIO processAndStore
[2026-02-01 12:45:02] 🔍 Validando imagen
[2026-02-01 12:45:02] ✅ Imagen válida
[2026-02-01 12:45:02] 🔍 Verificando disponibilidad de MinIO
[2026-02-01 12:45:02] ✅ MinIO disponible
[2026-02-01 12:45:03] ✅ Imagen procesada por ImageService | {"resource_id":45}
[2026-02-01 12:45:03] ✅ Recurso vinculado a noticia
[2026-02-01 12:45:03] ℹ️ Archivos temporales eliminados
[2026-02-01 12:45:03] ✅ FIN processUploadedFiles - ÉXITO
```

Si hay error:
```
[2026-02-01 12:45:03] ❌ ERROR EN processUploadedFiles | {"error":"Connection refused",...}
```

## 🛠️ Si Aún Falla

Si después de este cambio aún hay error 500 en `/livewire/upload-file`, significaría que:

1. **MinIO no está accesible** desde el contenedor app
2. **Credenciales incorrectas** de MinIO
3. **Límites de PHP** (upload_max_filesize, post_max_size, memory_limit)

En ese caso, verificar:
```bash
# Dentro del contenedor
php artisan minio:check --detailed

# Ver configuración PHP
php -i | grep -E "upload_max_filesize|post_max_size|memory_limit"
```

---

**Esta es la solución definitiva que debería funcionar en Coolify.**
