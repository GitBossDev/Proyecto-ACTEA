# 🔍 Instrucciones para Debug de Uploads

## Sistema de Logging Detallado Implementado

Se ha implementado un sistema completo de logging que **automáticamente aparece en la consola de Coolify**.

## ✅ Configuración Automática

Los logs ahora se escriben simultáneamente en:
1. **STDERR** → Visible automáticamente en la consola de logs de Coolify
2. **Archivos** → `storage/logs/uploads.log` y `storage/logs/livewire.log` (backup)

**NO necesitas ejecutar comandos dentro del contenedor** - todos los logs aparecerán automáticamente en la interfaz de Coolify.

## 📝 Logs Generados

### 1. Logs de Livewire (automáticos en consola)
- 🔵 Inicio de petición (URL, método, componente)
- 📎 Archivos subidos (nombre, tipo MIME, tamaño, validación)
- 💾 Uso de memoria (inicio y pico)
- 🟢 Petición exitosa (código de estado, duración)
- 🔴 Errores (código de estado, contenido de respuesta)

### 2. Logs de Uploads (automáticos en consola)

#### CreateNews / EditNews
- 🔵 Inicio de `processUploadedFiles()`
- 📸 Procesamiento de imagen principal
- 📄 Procesamiento de PDF
- 🔍 Verificación de archivos temporales
- 🟢 Éxito / 🔴 Error

#### ImageService
- 🎨 Inicio de `processAndStore()`
- 🔍 Validación de imagen
- 🔍 Verificación de MinIO
- 📖 Lectura con Intervention Image
- 🔄 Redimensionamiento (1920x1080)
- 🔄 Generación de preview (500px)
- ☁️ Guardado en MinIO
- 💾 Creación de registro en BD
- 🟢 Éxito / 🔴 Error con stack trace completo

#### PdfService
- 📄 Inicio de `store()`
- 🔍 Validación de PDF
- 🔍 Verificación de MinIO
- ☁️ Guardado en MinIO
- 🟢 Éxito / 🔴 Error

#### MinioService
- 🔍 Verificación de disponibilidad
- ✅ Conexión exitosa / ❌ Error de conexión

## 🚀 Pasos para Obtener los Logs

### 1. Commit y Push de los Cambios

```bash
git add .
git commit -m "fix: logging automático a stderr para Coolify"
git push origin main
```

### 2. Desplegar en Coolify

Coolify detectará el push automáticamente y desplegará la nueva versión.

### 3. Ver los Logs en Tiempo Real

1. Ve a la interfaz de Coolify
2. Abre tu aplicación ACTEA
3. Ve a la pestaña **"Logs"**
4. Los logs aparecerán automáticamente en tiempo real

### 4. Intentar Subir un Archivo

1. Accede al admin de Filament
2. Ve a Noticias → Crear Noticia
3. Intenta subir una imagen (y opcionalmente un PDF)
4. **Inmediatamente ve a la pestaña de Logs en Coolify**
5. Verás el flujo completo de ejecución con emojis 🔵🔍✅🔴

### 5. Identificar el Error

Busca en los logs las líneas con:
- 🔴 (error)
- ❌ (fallo)
- Las líneas que vienen inmediatamente después del error con el stack trace

## 🎯 Qué Buscar en los Logs

Los logs te dirán exactamente dónde está fallando:

### ❌ Error en Livewire (antes de llegar a processUploadedFiles)
```
🔴 POST /livewire/update [500] 1234ms
Error Content: [contenido del error]
```
→ El problema está en la subida de Livewire o en afterCreate/afterSave

### ❌ Error en processUploadedFiles
```
🔵 INICIO processUploadedFiles
📸 Procesando imagen principal
❌ Archivo temporal NO EXISTE
```
→ El archivo temporal no se guardó correctamente

### ❌ Error en ImageService - MinIO no disponible
```
🎨 [ImageService] INICIO processAndStore
🔍 Verificando disponibilidad de MinIO
❌ [MinioService] Servicio NO DISPONIBLE
```
→ MinIO no está accesible

### ❌ Error en ImageService - Error de GD
```
📖 Leyendo imagen con Intervention Image (GD Driver)
🔴 [ImageService] ERROR EN processAndStore
error: Failed to read image
```
→ Problema con la librería de procesamiento de imágenes

### ❌ Error en ImageService - Error guardando en MinIO
```
☁️ Guardando imagen optimizada en MinIO
🔴 [ImageService] ERROR EN processAndStore
error: S3Exception...
```
→ Problema de conexión o permisos en MinIO

## 📊 Información Adicional

Cada log incluye:
- ⏰ Timestamp exacto
- 💾 Uso de memoria en cada paso
- 📏 Tamaño de archivos
- 🔧 Dimensiones de imágenes
- 📍 Rutas de archivos
- 🆔 IDs de registros creados

## 🛠️ Verificación Adicional

También puedes ejecutar el comando de diagnóstico de MinIO:

```bash
docker exec actea-app php artisan minio:check --detailed
```

Esto verificará:
- ✅ Conexión al endpoint
- ✅ Acceso al bucket
- ✅ Permisos de escritura
- ✅ Permisos de lectura
- ✅ Permisos de eliminación

## 📋 Checklist

- [ ] Commit y push realizado
- [ ] Despliegue en Coolify completado
- [ ] Intento de subida realizado (anotar hora)
- [ ] Logs extraídos
- [ ] Logs filtrados por fecha/hora
- [ ] Error identificado en los logs
- [ ] Stack trace completo copiado

---

**Siguiente paso:** Una vez que compartas los logs completos, podré identificar exactamente dónde está fallando y proponer la solución específica.
