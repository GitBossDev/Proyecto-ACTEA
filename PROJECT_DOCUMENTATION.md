# 📚 Documentación del Proyecto ACTEA

**Sistema de Gestión de Contenido para Turismo y Senderismo**  
**Stack Tecnológico:** Laravel 12 + Filament 3 + MySQL + MinIO + LibreTranslate  
**Fecha:** Enero 2026

---

## 📋 Tabla de Contenidos

1. [Visión General del Proyecto](#visión-general-del-proyecto)
2. [Arquitectura del Sistema](#arquitectura-del-sistema)
3. [Gestión de Noticias](#gestión-de-noticias)
4. [Gestión de Usuarios](#gestión-de-usuarios)
5. [API REST de Noticias](#api-rest-de-noticias)
6. [Almacenamiento de Archivos](#almacenamiento-de-archivos)
7. [Sistema de Traducción](#sistema-de-traducción)
8. [Base de Datos](#base-de-datos)
9. [Flujos de Trabajo](#flujos-de-trabajo)

---

## 1. Visión General del Proyecto

### Propósito

ACTEA es un sistema de gestión de contenido diseñado para promover el turismo y senderismo. Permite:

- Publicar y gestionar noticias multiidioma (Español/Inglés)
- Administrar usuarios con roles (Administrador/Editor)
- Almacenar archivos multimedia en la nube local (MinIO)
- Proveer API REST para consumo del frontend
- Traducción automática de contenidos

### Módulos Principales

| Módulo | Estado | Descripción |
|--------|--------|-------------|
| **Noticias** | ✅ Completo | CRUD con imágenes, PDFs, traducción automática |
| **Usuarios** | ✅ Completo | Gestión de usuarios con roles |
| **API REST** | ✅ Completo | Endpoints públicos para frontend |
| **Rutas** | 🚧 Pendiente | Gestión de rutas de senderismo |
| **Puntos de Interés** | 🚧 Pendiente | POIs turísticos |
| **Páginas** | 🚧 Pendiente | Páginas estáticas |

---

## 2. Arquitectura del Sistema

### Patrón MVC en Laravel

```
┌─────────────────────────────────────────────┐
│              FRONTEND (SPA)                  │
│          HTML + Tailwind + JS                │
└─────────────────┬───────────────────────────┘
                  │ HTTP/JSON
                  ▼
┌─────────────────────────────────────────────┐
│           ROUTES (routes/api.php)            │
│      Define endpoints y middlewares          │
└─────────────────┬───────────────────────────┘
                  │
                  ▼
┌─────────────────────────────────────────────┐
│    CONTROLLERS (app/Http/Controllers/Api)    │
│      - NewsController: Lógica de negocio    │
│      - Validación de requests               │
│      - Orquestación de servicios            │
└─────────────────┬───────────────────────────┘
                  │
         ┌────────┴────────┐
         │                 │
         ▼                 ▼
┌──────────────┐   ┌──────────────┐
│   MODELS     │   │   SERVICES   │
│ (app/Models) │   │ (app/Services)│
│              │   │              │
│ - News       │   │ - ImageService│
│ - Resource   │   │ - TranslationService│
│ - User       │   │              │
└──────┬───────┘   └──────────────┘
       │
       ▼
┌─────────────────────────────────────────────┐
│        DATABASE (MySQL: actea)               │
│    - news                                    │
│    - resources                               │
│    - news_resource (pivot)                   │
│    - users                                   │
└─────────────────────────────────────────────┘
```

### Capas del Sistema

#### 1. Rutas (Routes)

**Archivo:** `routes/api.php`

```php
// Listado paginado
Route::get('/news', [NewsController::class, 'index']);

// Detalle por slug
Route::get('/news/{slug}', [NewsController::class, 'show']);

// Últimas N noticias
Route::get('/news/latest/{count}', [NewsController::class, 'latest']);
```

#### 2. Controladores (Controllers)

**Archivo:** `app/Http/Controllers/Api/NewsController.php`

Responsabilidades:
- Recibir requests HTTP
- Validar parámetros
- Consultar modelos
- Retornar JSON responses
- Manejo de errores

```php
public function show(Request $request, string $slug)
{
    // Validación
    $validated = $request->validate([
        'lang' => 'sometimes|string|in:es,en',
    ]);

    // Consulta con eager loading
    $news = News::where('slug', $slug)
        ->published()
        ->with(['user', 'resources'])
        ->first();

    // Manejo de error
    if (!$news) {
        return response()->json([
            'message' => 'Noticia no encontrada'
        ], 404);
    }

    // Retornar resource formateado
    return new NewsDetailResource($news);
}
```

#### 3. Modelos (Models)

**Archivo:** `app/Models/News.php`

Responsabilidades:
- Definir estructura de datos
- Relaciones con otras entidades
- Scopes (filtros reutilizables)
- Accessors y Mutators
- Validación de lógica de negocio

```php
class News extends Model
{
    // Relaciones
    public function resources(): BelongsToMany
    {
        return $this->belongsToMany(Resource::class, 'news_resource')
            ->withPivot('type')
            ->withTimestamps();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopePublished($query)
    {
        return $query->where('status', 'publicado')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    // Accessors
    protected function mainImageUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->mainImage()?->url
        );
    }
}
```

#### 4. Servicios (Services)

**Archivo:** `app/Services/ImageService.php`

Responsabilidades:
- Lógica de negocio compleja
- Procesamiento de archivos
- Integración con servicios externos

```php
class ImageService
{
    public function processAndStore(UploadedFile $file, string $folder): Resource
    {
        // Generar nombre único
        $baseFilename = Str::ulid()->toBase32();
        
        // Procesar imagen optimizada (1920x1080)
        $optimizedImage = $this->imageManager->read($file)
            ->scale(width: 1920, height: 1080);
        
        // Procesar preview (500px)
        $previewImage = $this->imageManager->read($file)
            ->scale(width: 500);
        
        // Guardar en MinIO
        Storage::disk('minio')->put($path, $optimizedImage);
        
        // Crear registro en BD
        return Resource::create([
            'type' => 'image',
            'path' => $path,
            'filename' => $file->getClientOriginalName(),
            'mime_type' => 'image/jpeg',
            'size' => strlen($encodedOptimized),
            'user_id' => auth()->id(),
        ]);
    }
}
```

#### 5. Resources (API Formatters)

**Archivo:** `app/Http/Resources/NewsDetailResource.php`

Responsabilidades:
- Formatear respuestas JSON
- Seleccionar campos a exponer
- Transformar datos

```php
class NewsDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $locale = $request->query('lang', 'es');
        $mainImage = $this->resources->firstWhere('pivot.type', 'main');
        
        return [
            'id' => $this->id,
            'title' => $locale === 'en' && $this->title_en 
                ? $this->title_en 
                : $this->title,
            'content' => $locale === 'en' && $this->content_en 
                ? $this->content_en 
                : $this->content,
            'image' => $mainImage ? [
                'url' => $mainImage->url,
                'preview_url' => $mainImage->preview_url,
            ] : null,
            'published_at' => $this->published_at->toIso8601String(),
            'author' => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ],
        ];
    }
}
```

---

## 3. Gestión de Noticias

### Panel de Administración

**URL:** `http://localhost:8000/admin/news`

### Funcionalidades

#### Crear Noticia

1. **Acceder:** Admin → Noticias → Crear
2. **Completar Formulario:**
   - Título (genera slug automático)
   - Contenido (editor rich text)
   - Imagen principal (optimización automática)
   - Descripción de imagen (SEO)
   - PDF opcional
   - Traducción al inglés (manual o automática)

3. **Estados:**
   - **Borrador:** No visible públicamente
   - **Pendiente:** Esperando aprobación de admin
   - **Publicado:** Visible en API y frontend

#### Proceso de Imágenes

Cuando subes una imagen:

1. **Upload:** Usuario sube imagen (JPG/PNG/WebP/HEIC)
2. **Procesamiento (ImageService):**
   - Convierte a JPG
   - Genera versión optimizada (1920x1080, 85% calidad)
   - Genera preview (500px ancho, 80% calidad)
   - Anonimiza nombre (ULID: `01JH123ABC.jpg`)

3. **Almacenamiento:**
   - MinIO: `news/images/01JH123ABC.jpg` (optimizada)
   - MinIO: `news/images/01JH123ABC_preview.jpg` (thumbnail)
   - BD: Registro en tabla `resources`

4. **Vinculación:**
   - Tabla pivot `news_resource` conecta noticia con imagen
   - Campo `type = 'main'` identifica imagen principal

#### Flujo de Publicación

```
[Crear Noticia] → [Borrador]
       ↓
[Proponer para Aprobación] → [Pendiente]
       ↓
[Admin Aprueba] → [Publicado] → Visible en API
       ↓
[Admin Rechaza] → [Borrador]
```

### Traducción Automática

**Servicio:** LibreTranslate (Docker)

1. Usuario completa contenido en español
2. Click en "Generar Traducción"
3. Sistema envía a LibreTranslate:
   - Título: traducción como texto plano
   - Contenido: traducción manteniendo HTML
4. Usuario puede editar traducción antes de guardar

**Código:**

```php
$translations = $translationService->translateMultiple(
    [
        'title' => $title,
        'content' => $content,
    ],
    [
        'title' => 'text',
        'content' => 'html',
    ]
);
```

### Validaciones

- Título: Requerido, máximo 255 caracteres
- Contenido: Requerido
- Slug: Único, generado automáticamente
- Imagen: Opcional, máximo 5MB, formatos: JPG/PNG/WebP/HEIC
- PDF: Opcional, máximo 10MB

---

## 4. Gestión de Usuarios

### Panel de Administración

**URL:** `http://localhost:8000/admin/users`

**Acceso:** Solo usuarios con rol `admin`

### Roles del Sistema

| Rol | Permisos |
|-----|----------|
| **Admin** | - Gestionar usuarios<br>- Aprobar/rechazar noticias<br>- Publicar directamente<br>- Acceso completo al sistema |
| **Editor** | - Crear noticias (borrador)<br>- Proponer para aprobación<br>- Editar propias noticias<br>- No puede publicar directamente |

### Crear Usuario

**Método 1: Línea de Comandos**

```bash
php artisan user:create \
    --name="Juan Pérez" \
    --email="juan@actea.local" \
    --password="MiPassword123" \
    --role=editor
```

**Método 2: Panel Admin**

1. Admin → Usuarios → Crear
2. Completar:
   - Nombre completo
   - Email (único)
   - Contraseña (mínimo 8 caracteres)
   - Rol (Admin/Editor)
   - Estado (Activo/Inactivo)

### Estados de Usuario

- **Activo:** Puede iniciar sesión
- **Inactivo:** No puede acceder al sistema (soft ban)

### Seguridad

- Contraseñas hasheadas con bcrypt
- Validación de email único
- Protección CSRF en formularios
- Middleware de autenticación en rutas admin

---

## 5. API REST de Noticias

### Visión General

**Base URL:** `http://localhost:8000/api`

La API proporciona acceso público (sin autenticación) a las noticias publicadas para consumo del frontend SPA.

### Endpoints

#### 1. Listado de Noticias

**Request:**

```http
GET /api/news?lang=es&per_page=10&page=1
```

**Parámetros:**

| Parámetro | Tipo | Requerido | Default | Descripción |
|-----------|------|-----------|---------|-------------|
| `lang` | string | No | `es` | Idioma: `es` o `en` |
| `per_page` | integer | No | `10` | Noticias por página (1-50) |
| `page` | integer | No | `1` | Número de página |

**Respuesta:**

```json
{
  "data": [
    {
      "id": 1,
      "title": "Título de la Noticia",
      "slug": "titulo-de-la-noticia",
      "excerpt": "Extracto de 200 caracteres...",
      "image": {
        "url": "http://localhost:9000/actea/news/images/01JH123ABC.jpg",
        "preview_url": "http://localhost:9000/actea/news/images/01JH123ABC_preview.jpg"
      },
      "published_at": "2026-01-30T20:00:00+00:00",
      "author": {
        "id": 1,
        "name": "Admin ACTEA"
      }
    }
  ],
  "links": {
    "first": "http://localhost:8000/api/news?page=1",
    "last": "http://localhost:8000/api/news?page=3",
    "prev": null,
    "next": "http://localhost:8000/api/news?page=2"
  },
  "meta": {
    "current_page": 1,
    "last_page": 3,
    "per_page": 10,
    "total": 25
  }
}
```

#### 2. Detalle de Noticia

**Request:**

```http
GET /api/news/{slug}?lang=es
```

**Respuesta:**

```json
{
  "data": {
    "id": 1,
    "title": "Título Completo",
    "slug": "titulo-completo",
    "content": "<p>Contenido HTML completo...</p>",
    "image": {
      "url": "http://localhost:9000/actea/news/images/01JH123ABC.jpg",
      "preview_url": "http://localhost:9000/actea/news/images/01JH123ABC_preview.jpg",
      "description": "Texto alternativo para SEO"
    },
    "pdf": {
      "url": "http://localhost:9000/actea/news/pdfs/documento.pdf",
      "filename": "Documento Original.pdf",
      "size": "2.45 MB"
    },
    "published_at": "2026-01-30T20:00:00+00:00",
    "author": {
      "id": 1,
      "name": "Admin ACTEA"
    },
    "meta": {
      "created_at": "2026-01-30T19:00:00+00:00",
      "updated_at": "2026-01-30T19:30:00+00:00",
      "available_languages": ["es", "en"]
    }
  }
}
```

#### 3. Últimas Noticias

**Request:**

```http
GET /api/news/latest/5?lang=es
```

**Respuesta:**

```json
{
  "data": [
    {
      "id": 3,
      "title": "Noticia Reciente",
      "slug": "noticia-reciente",
      "excerpt": "Extracto...",
      "image": { ... },
      "published_at": "2026-01-30T22:00:00+00:00",
      "author": { ... }
    }
  ]
}
```

### Códigos de Estado

| Código | Descripción |
|--------|-------------|
| 200 | OK - Solicitud exitosa |
| 404 | Not Found - Noticia no existe |
| 422 | Unprocessable Entity - Parámetros inválidos |
| 500 | Internal Server Error - Error del servidor |

### Ejemplo de Uso (JavaScript)

```javascript
async function getNews(page = 1, lang = 'es') {
  try {
    const response = await fetch(
      `http://localhost:8000/api/news?lang=${lang}&per_page=10&page=${page}`,
      {
        headers: {
          'Accept': 'application/json'
        }
      }
    );

    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }

    const data = await response.json();
    
    // Renderizar noticias
    renderNewsList(data.data);
    renderPagination(data.meta);

  } catch (error) {
    console.error('Error:', error);
    showErrorMessage('No se pudieron cargar las noticias');
  }
}

// Uso
getNews(1, 'es');
```

### Multiidioma

Simplemente agregar `?lang=en` o `?lang=es` a cualquier endpoint:

- Si la noticia tiene traducción al inglés y se solicita `lang=en`, retorna en inglés
- Si no tiene traducción, retorna en español (idioma por defecto)
- El campo `meta.available_languages` indica qué idiomas están disponibles

---

## 6. Almacenamiento de Archivos

### MinIO (S3 Compatible)

**Propósito:** Almacenamiento de objetos distribuido y compatible con Amazon S3

**Ubicación:** Docker container en `localhost:9000`

### Estructura de Archivos

```
actea/                              ← Bucket raíz
  └─ news/
      ├─ images/
      │   ├─ 01JH123ABC.jpg         ← Imagen optimizada (1920x1080)
      │   └─ 01JH123ABC_preview.jpg ← Thumbnail (500px)
      └─ pdfs/
          └─ 01JH456DEF.pdf         ← Documento adjunto
```

### Convenciones de Nombres

- **ULID:** Identificador único ordenado por tiempo (ej: `01JH123ABC`)
- **Formato:** Siempre JPG para imágenes (conversión automática)
- **Preview:** Sufijo `_preview` antes de la extensión

### Configuración

**Archivo:** `config/filesystems.php`

```php
'minio' => [
    'driver' => 's3',
    'key' => env('AWS_ACCESS_KEY_ID'),
    'secret' => env('AWS_SECRET_ACCESS_KEY'),
    'region' => env('AWS_DEFAULT_REGION'),
    'bucket' => env('AWS_BUCKET'),
    'endpoint' => env('AWS_ENDPOINT'),
    'use_path_style_endpoint' => true,
],
```

### URLs de Acceso

Patrón: `{endpoint}/{bucket}/{path}`

Ejemplo:
```
http://localhost:9000/actea/news/images/01JH123ABC.jpg
```

### Seguridad

- Política de bucket: Lectura pública
- Escritura: Solo desde backend con credenciales
- No se exponen credenciales en frontend

---

## 7. Sistema de Traducción

### LibreTranslate

**Propósito:** Traducción automática offline (sin enviar datos a Google/DeepL)

**Idiomas:** Español ↔ Inglés

### Flujo de Traducción

```
[Usuario] → Completa contenido en español
     ↓
[Click "Generar Traducción"]
     ↓
[Frontend] → Envía a backend
     ↓
[TranslationService] → Llama a LibreTranslate
     ↓
[LibreTranslate] → Procesa y retorna traducción
     ↓
[Backend] → Retorna traducción al frontend
     ↓
[Frontend] → Rellena campos en inglés
     ↓
[Usuario] → Revisa/edita traducción
     ↓
[Guardar] → Almacena en BD (title_en, content_en)
```

### Implementación

**Servicio:** `app/Services/TranslationService.php`

```php
public function translateMultiple(array $texts, array $formats): array
{
    $translations = [];
    
    foreach ($texts as $key => $text) {
        $format = $formats[$key] ?? 'text';
        
        $response = Http::post($this->url . '/translate', [
            'q' => $text,
            'source' => 'es',
            'target' => 'en',
            'format' => $format,
        ]);
        
        $translations[$key] = $response->json()['translatedText'];
    }
    
    return $translations;
}
```

### Formatos

- **text:** Traducción de texto plano (títulos)
- **html:** Mantiene etiquetas HTML (contenido)

---

## 8. Base de Datos

### Normalización

El proyecto sigue principios de normalización de bases de datos:

#### Antes (Desnormalizado)

```
news
  ├─ id
  ├─ title
  ├─ content
  ├─ main_image          ← Path directo (❌)
  ├─ main_image_filename ← Redundante (❌)
  ├─ pdf_file            ← Path directo (❌)
  └─ pdf_filename        ← Redundante (❌)
```

#### Después (Normalizado)

```
news                    resources              news_resource (pivot)
  ├─ id                  ├─ id                  ├─ id
  ├─ title               ├─ type                ├─ news_id
  ├─ content             ├─ path                ├─ resource_id
  └─ ...                 ├─ filename            └─ type (main/gallery/pdf)
                         ├─ mime_type
                         ├─ size
                         ├─ description
                         └─ user_id
```

### Ventajas de la Normalización

1. **Sin Redundancia:** Un archivo se almacena una vez
2. **Reutilización:** Mismo archivo puede usarse en múltiples noticias
3. **Metadata Completa:** Tamaño, tipo MIME, descripción, usuario
4. **Auditoría:** Saber quién subió qué archivo y cuándo
5. **Escalabilidad:** Agregar tipos de archivo sin cambiar esquema

### Relaciones Principales

```
users (1) ─── (N) news
users (1) ─── (N) resources

news (N) ←→ (N) resources (via news_resource)
news (N) ←→ (N) tags (via news_tag)

routes (N) ←→ (N) resources (via resource_route)
points_of_interest (N) ←→ (N) resources (via point_of_interest_resource)
```

### Migraciones Importantes

1. **create_news_table.php** - Estructura base de noticias
2. **create_resources_table.php** - Tabla de archivos multimedia
3. **create_news_resource_table.php** - Relación noticias ↔ recursos
4. **normalize_news_files.php** - Eliminación de columnas redundantes

---

## 9. Flujos de Trabajo

### Flujo Completo: Crear y Publicar Noticia

```
1. [Editor] Accede a /admin/news/create

2. [Editor] Completa formulario:
   - Título: "Nueva Ruta de Montaña"
   - Contenido: "Descripción de la ruta..."
   - Sube imagen: montana.jpg

3. [ImageService] Procesa imagen:
   - Genera optimizada: 01JH123.jpg
   - Genera preview: 01JH123_preview.jpg
   - Guarda en MinIO
   - Crea registro en tabla resources

4. [Editor] Agrega descripción de imagen:
   - "Vista panorámica del sendero"
   
5. [Editor] Click "Generar Traducción"

6. [TranslationService]:
   - Traduce título → "New Mountain Route"
   - Traduce contenido → "Route description..."

7. [Editor] Revisa traducción y guarda como Borrador

8. [Editor] Click "Proponer para Aprobación"
   - Estado cambia a: Pendiente

9. [Admin] Revisa noticia en /admin/news

10. [Admin] Click "Aprobar y Publicar"
    - Estado cambia a: Publicado
    - published_at = now()

11. [API] Noticia disponible en:
    - GET /api/news (aparece en listado)
    - GET /api/news/nueva-ruta-de-montana (detalle)

12. [Frontend] Consume API y muestra noticia
```

### Flujo de Consulta API

```
1. [Usuario] Visita página de noticias

2. [Frontend JS]:
   fetch('http://localhost:8000/api/news?lang=es&page=1')

3. [Laravel Router] → routes/api.php
   Route::get('/news', [NewsController::class, 'index'])

4. [NewsController]:
   - Valida parámetros
   - Ejecuta query con eager loading:
     News::published()->with(['user', 'resources'])->paginate(10)

5. [MySQL] Retorna resultados

6. [NewsListResource]:
   - Formatea cada noticia
   - Selecciona idioma apropiado
   - Genera URLs de imágenes

7. [Controller] Retorna JSON

8. [Frontend]:
   - Parsea JSON
   - Renderiza cards de noticias
   - Muestra paginación

9. [Usuario] Click en noticia

10. [Frontend JS]:
    fetch('http://localhost:8000/api/news/nueva-ruta-de-montana?lang=es')

11. Repetir pasos 3-7 con NewsDetailResource

12. [Frontend] Renderiza página de detalle con contenido completo
```

---

## 📊 Resumen de Tecnologías

| Componente | Tecnología | Propósito |
|------------|------------|-----------|
| **Backend** | Laravel 12 | Framework PHP |
| **Admin Panel** | Filament 3 | CRUD automático |
| **Base de Datos** | MySQL 8.0 | Persistencia |
| **Storage** | MinIO | Almacenamiento de archivos |
| **Traducción** | LibreTranslate | Traducción offline |
| **Procesamiento de Imágenes** | Intervention/Image | Optimización |
| **API** | Laravel Resources | Formateo JSON |
| **Autenticación** | Laravel Breeze | Login/Registro |

---

## 🔒 Consideraciones de Seguridad

### Implementadas

✅ Validación de inputs en todos los formularios  
✅ Protección CSRF en formularios web  
✅ Hashing de contraseñas con bcrypt  
✅ Sanitización de contenido HTML  
✅ Validación de tipos de archivo (MIME)  
✅ Límites de tamaño de archivo  
✅ SQL Injection prevention (Eloquent ORM)  
✅ Middleware de autenticación en rutas admin  

### Pendientes (Producción)

⚠️ Rate limiting en API  
⚠️ HTTPS en producción  
⚠️ Configuración de CORS  
⚠️ Logs externos (Sentry)  
⚠️ Backups automáticos  
⚠️ Monitoreo de errores  

---

## 📞 Soporte

**Documentación Técnica:** Ver `SETUP_GUIDE.md`  
**Convenciones de Código:** Ver `CONVENTIONS.md`  
**Repositorio:** [URL del repositorio Git]

---

**Última actualización:** 30 de Enero, 2026  
**Versión:** 1.0.0
