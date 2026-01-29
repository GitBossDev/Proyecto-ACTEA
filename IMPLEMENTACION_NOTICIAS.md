# Configuración del Panel de Noticias en Filament

## 📋 Descripción General

Este módulo implementa un sistema completo de gestión de noticias con las siguientes características:

- ✅ **Formulario multiidioma** (Español e Inglés con traducción automática)
- ✅ **Procesamiento inteligente de imágenes** (anonimización, conversión JPG, redimensionado)
- ✅ **Carga de archivos PDF** con anonimización
- ✅ **Editor de texto enriquecido** (negrita, cursiva, listas, enlaces)
- ✅ **Workflow de aprobación** (borrador → pendiente → publicado)
- ✅ **Traducción automática** vía LibreTranslate API

---

## 🚀 Pasos de Implementación

### 1. Instalar Dependencias

```bash
# Librería para procesamiento de imágenes
composer require intervention/image

# Ejecutar migración para agregar campos de traducción
php artisan migrate
```

### 2. Configurar Storage para Archivos Públicos

```bash
# Crear enlace simbólico de storage a public
php artisan storage:link
```

Esto crea: `public/storage` → `storage/app/public`

### 3. Configurar LibreTranslate (Docker Compose)

Crea o actualiza `docker-compose.yml` en la raíz del proyecto:

```yaml
version: '3.8'

services:
  libretranslate:
    image: libretranslate/libretranslate:latest
    container_name: actea_libretranslate
    restart: unless-stopped
    ports:
      - "5000:5000"
    environment:
      LT_HOST: "0.0.0.0"
      LT_PORT: "5000"
      # Solo cargar modelos español-inglés (optimización)
      LT_LOAD_ONLY: "es,en"
      LT_CHAR_LIMIT: "10000"
    healthcheck:
      test: ["CMD-SHELL", "curl -f http://localhost:5000/languages || exit 1"]
      interval: 30s
      timeout: 10s
      retries: 3
```

**Desplegar el contenedor:**

```bash
docker-compose up -d libretranslate
```

**⚠️ IMPORTANTE: Primera Ejecución**

La primera vez que ejecutes LibreTranslate, tardará **5-10 minutos** en descargar los modelos de idioma (~6GB). Durante este tiempo:
- El contenedor aparecerá como `unhealthy`
- Los logs mostrarán `Booting...`
- No responderá a peticiones HTTP

**Verificar progreso:**

```bash
# Ver logs en tiempo real
docker-compose logs -f libretranslate

# Ver estadísticas de red (descarga de modelos)
docker stats --no-stream actea_libretranslate

# Cuando termine de descargar, verás en los logs:
# "Running on http://0.0.0.0:5000"
```

**Verificar que esté funcionando:**

```bash
# Probar endpoint (esperar a que termine de descargar modelos)
curl http://localhost:5000/languages

# Respuesta esperada (lista de idiomas disponibles):
# [{"code":"en","name":"English"}, {"code":"es","name":"Spanish"}, ...]
```

### 4. Configurar Variables de Entorno

Agrega a tu archivo `.env`:

```env
# LibreTranslate API
LIBRETRANSLATE_URL=http://localhost:5000

# En producción con Docker Compose, usar:
# LIBRETRANSLATE_URL=http://libretranslate:5000
```

### 5. Actualizar Modelo User

Agrega los campos necesarios al modelo [User.php](app/Models/User.php):

```bash
# El archivo User.php debe incluir los campos role e is_active
# Ya está actualizado en database/migrations/2026_01_28_000001_add_role_and_active_to_users_table.php
```

---

## 📂 Estructura de Archivos Creados

### Migraciones
- [database/migrations/2026_01_29_000001_add_translation_and_files_to_news_table.php](database/migrations/2026_01_29_000001_add_translation_and_files_to_news_table.php)

### Modelos
- [app/Models/News.php](app/Models/News.php)
- [app/Models/Tag.php](app/Models/Tag.php)

### Servicios
- [app/Services/TranslationService.php](app/Services/TranslationService.php) - Integración con LibreTranslate
- [app/Services/ImageService.php](app/Services/ImageService.php) - Procesamiento de imágenes
- [app/Services/PdfService.php](app/Services/PdfService.php) - Gestión de PDFs

### Recursos Filament
- [app/Filament/Resources/NewsResource.php](app/Filament/Resources/NewsResource.php)
- [app/Filament/Resources/NewsResource/Pages/CreateNews.php](app/Filament/Resources/NewsResource/Pages/CreateNews.php)
- [app/Filament/Resources/NewsResource/Pages/EditNews.php](app/Filament/Resources/NewsResource/Pages/EditNews.php)
- [app/Filament/Resources/NewsResource/Pages/ListNews.php](app/Filament/Resources/NewsResource/Pages/ListNews.php)

### Configuración
- [config/services.php](config/services.php) - Configuración de LibreTranslate

---

## 🎨 Características del Formulario

### Sección 1: Contenido en Español
- **Título** → Genera slug automáticamente
- **Slug** → Solo lectura, generado desde el título
- **Contenido** → Editor enriquecido (RichEditor) con:
  - Negrita, cursiva
  - Enlaces
  - Listas ordenadas y desordenadas
  - Citas (blockquote)
  - ⚠️ **No incluye H2/H3** para evitar conflictos con diseño frontend

### Sección 2: Archivos Adjuntos
- **Imagen Principal** (obligatoria):
  - Formatos: JPG, PNG, WebP, HEIC
  - Tamaño máximo: 5MB
  - Procesamiento automático:
    - Anonimización del nombre
    - Conversión a JPG
    - Redimensionado a 1920x1080px max
    - Optimización 85% calidad

- **PDF Opcional**:
  - Formato: PDF únicamente
  - Tamaño máximo: 10MB
  - Anonimización del nombre
  - **Campo de nombre personalizado** (visible al adjuntar PDF)
    - Ejemplo: "Reglamento 2026", "Folleto Informativo"

### Sección 3: Traducción al Inglés
- **Botón "Generar Traducción"**:
  - Envía título y contenido a LibreTranslate
  - **Preserva formato HTML** (negrita, cursiva, listas, etc.)
  - Limpia entidades HTML problemáticas (&nbsp;)
  - Pobla campos `title_en` y `content_en`
  - Usuario puede editar/corregir la traducción

- **Campos editables:**
  - Título en inglés (texto simple)
  - **Contenido en inglés** (RichEditor con mismos estilos que español)
    - Permite editar manualmente la traducción con formato
    - Mantiene estilos aplicados en la traducción automática

### Sección 4: Información de Publicación
- **Fecha de publicación** (automática, solo lectura)
- **Creado por** (usuario actual, automático)
- **Estado** (controlado por botones de acción)

---

## 🔄 Workflow de Estados

### Estados disponibles:
1. **Borrador** (`borrador`)
   - Noticia guardada pero no visible
   - Puede editarse libremente
   - Puede proponerse para aprobación

2. **Pendiente** (`pendiente`)
   - Noticia enviada para revisión
   - Solo administradores pueden aprobar/rechazar
   - No editable mientras está pendiente

3. **Publicado** (`publicado`)
   - Noticia visible públicamente
   - Solo administradores pueden publicar
   - Se asigna fecha de publicación automáticamente

### Acciones según rol:

**Creadores/Editores:**
- Guardar como Borrador
- Proponer para Aprobación

**Administradores:**
- Todas las anteriores +
- Aprobar y Publicar
- Rechazar (devuelve a borrador)

---

## 🧪 Pruebas de Funcionamiento

### 1. Verificar LibreTranslate

```bash
# Desde la terminal
curl -X POST http://localhost:5000/translate \
  -H "Content-Type: application/json" \
  -d '{"q":"Hola mundo","source":"es","target":"en","format":"text"}'

# Respuesta esperada:
# {"translatedText":"Hello world"}
```

### 2. Probar en Filament

1. Acceder al panel: `http://localhost/admin`
2. Ir a: **Contenido → Noticias → Nueva Noticia**
3. Completar formulario:
   - Título: "Prueba de noticia"
   - Contenido: Texto de ejemplo
   - Subir imagen
4. Hacer clic en **"Generar Traducción"**
5. Verificar que se pueblan los campos en inglés
6. Hacer clic en **"Guardar como Borrador"**

### 3. Verificar archivos guardados

```bash
# Ver imágenes procesadas
ls storage/app/public/news/images/

# Ver PDFs guardados
ls storage/app/public/news/pdfs/

# Archivos deben tener nombres anonimizados: 1738152341_a1b2c3d4e5f6g7h8.jpg
```

---

## ⚙️ Configuración de Producción

### LibreTranslate con Docker Compose en Servidor

En tu servidor de producción, actualiza `.env`:

```env
# Si LibreTranslate está en el mismo docker-compose
LIBRETRANSLATE_URL=http://libretranslate:5000

# Si está en servidor separado
LIBRETRANSLATE_URL=https://translate.tudominio.com
```

### Optimización de Imágenes

Si necesitas cambiar la calidad o tamaño máximo, edita [ImageService.php](app/Services/ImageService.php):

```php
// Línea 35-36
$image->scale(width: 1920, height: 1080); // Cambiar tamaño máximo
$encodedImage = $image->toJpeg(quality: 85); // Cambiar calidad (0-100)
```

---

## 🔒 Seguridad

### Validaciones Implementadas:
- ✅ Tipos MIME estrictos (imágenes y PDF)
- ✅ Tamaños máximos validados (5MB imágenes, 10MB PDF)
- ✅ Anonimización de nombres de archivo
- ✅ Storage protegido con enlace simbólico
- ✅ User ID asignado automáticamente (no manipulable)
- ✅ Autorización por roles (admin vs creator)

### Recomendaciones:
- Configurar CORS en LibreTranslate si está en servidor externo
- Usar HTTPS para LibreTranslate en producción
- Implementar rate limiting en la traducción si es necesario

---

## 🐛 Troubleshooting

### Error: Contenedor "unhealthy" y conexión rechazada

**Causa:** LibreTranslate está descargando modelos de idioma (primera ejecución)

**Síntomas:**
```bash
docker ps
# STATUS: Up X minutes (unhealthy)

curl http://localhost:5000/languages
# Error: La conexión ha terminado de forma inesperada
```

**Solución:**
```bash
# 1. Verificar que está descargando (ver NET I/O aumentando)
docker stats --no-stream actea_libretranslate

# 2. Ver logs para confirmar progreso
docker logs actea_libretranslate --tail 100

# 3. Esperar 5-10 minutos hasta ver en logs:
# "Running on http://0.0.0.0:5000"

# 4. Verificar que esté listo
curl http://localhost:5000/languages
```

**Tiempo estimado:** Primera ejecución 5-10 minutos. Siguientes ejecuciones: instantáneo (modelos ya descargados).

### Error: "Servicio de traducción no disponible" en Filament

**Causa:** LibreTranslate no está accesible o aún no terminó de iniciar

**Solución:**
```bash
# Verificar estado del contenedor
docker ps | grep libretranslate

# Si está "healthy", verificar endpoint
curl http://localhost:5000/languages

# Si no responde, reiniciar contenedor
docker-compose restart libretranslate

# Verificar logs
docker-compose logs -f libretranslate
```

### Error: "The image failed to upload"

**Causa:** Storage link no configurado o permisos incorrectos

**Solución:**
```bash
# Crear enlace simbólico
php artisan storage:link

# Verificar permisos (Linux/Mac)
chmod -R 775 storage/
chown -R www-data:www-data storage/
```

### Error: "Class 'Intervention\Image\ImageManager' not found"

**Causa:** Librería no instalada

**Solución:**
```bash
composer require intervention/image
```

---

## 📊 Próximos Pasos

Una vez funcionando el módulo de Noticias, puedes:

1. **Implementar módulos similares:**
   - Rutas turísticas
   - Puntos de interés
   - Páginas estáticas
   - FAQs

2. **Mejoras adicionales:**
   - Galería de imágenes adicionales
   - Sistema de etiquetas (tags)
   - Búsqueda avanzada
   - Exportación de noticias

3. **Optimizaciones:**
   - Cache de traducciones
   - Procesamiento asíncrono de imágenes (Jobs)
   - CDN para archivos multimedia

---

**Última actualización:** 29 de Enero, 2026
