# 🔧 Guía Completa del Backend - Proyecto ACTEA

**Stack:** Laravel 12 + Filament 3 + MySQL + MinIO  
**Patrón:** MVC + Service Layer  
**Fecha:** Febrero 2026

---

## 📋 Tabla de Contenidos

1. [Visión General del Backend](#visión-general-del-backend)
2. [Estructura de Carpetas](#estructura-de-carpetas)
3. [Entendiendo MVC en Laravel](#entendiendo-mvc-en-laravel)
4. [Filament CMS - Panel de Administración](#filament-cms---panel-de-administración)
5. [Flujo de Datos Completo](#flujo-de-datos-completo)
6. [Guía de Edición por Necesidad](#guía-de-edición-por-necesidad)
7. [Servicios y Helpers](#servicios-y-helpers)
8. [Base de Datos y Migraciones](#base-de-datos-y-migraciones)
9. [API REST - Puntos de Entrada](#api-rest---puntos-de-entrada)
10. [Ejemplos Prácticos](#ejemplos-prácticos)

---

## 1. Visión General del Backend

### ¿Qué es el Backend en este Proyecto?

El backend de ACTEA es la **capa del servidor** que:
- Gestiona la lógica de negocio
- Interactúa con la base de datos MySQL
- Procesa archivos (imágenes, PDFs, GPX)
- Proporciona APIs REST para el frontend
- Administra el panel CMS con Filament

### Arquitectura General

```
┌─────────────────────────────────────────────────────────────┐
│                     FRONTEND (Usuario Final)                 │
│                     HTML + JavaScript + Tailwind             │
└────────────────────────────┬────────────────────────────────┘
                             │
                             │ HTTP/JSON
                             ▼
┌─────────────────────────────────────────────────────────────┐
│                      ROUTES (Enrutador)                      │
│                      routes/api.php                          │
│                      routes/web.php                          │
└────────────────────────────┬────────────────────────────────┘
                             │
                             ▼
┌─────────────────────────────────────────────────────────────┐
│                    CONTROLLERS (Controlador)                 │
│               app/Http/Controllers/Api/                      │
│   - Recibe la petición HTTP                                  │
│   - Valida los datos                                         │
│   - Llama a Models y Services                                │
│   - Devuelve la respuesta                                    │
└──────────────┬─────────────────────────┬────────────────────┘
               │                         │
               ▼                         ▼
    ┌──────────────────┐     ┌──────────────────────┐
    │     MODELS       │     │      SERVICES        │
    │  app/Models/     │     │   app/Services/      │
    │                  │     │                      │
    │  - News          │     │  - ImageService      │
    │  - Route         │     │  - PdfService        │
    │  - User          │     │  - TranslationService│
    │  - Faq           │     │  - MinioService      │
    │                  │     │  - GpxService        │
    │  Eloquent ORM    │     │  Lógica Compleja     │
    └────────┬─────────┘     └──────────────────────┘
             │
             ▼
    ┌──────────────────────────────────────┐
    │       DATABASE (MySQL)               │
    │   - news                             │
    │   - routes                           │
    │   - users                            │
    │   - resources (archivos)             │
    │   - faqs                             │
    └──────────────────────────────────────┘
```

### Panel CMS (Filament)

```
┌─────────────────────────────────────────────────────────────┐
│              PANEL ADMIN (Filament)                          │
│              app/Filament/Resources/                         │
│                                                              │
│   Usuario Admin → Formulario Filament → Model → Database   │
│                                                              │
│   - NewsResource     → formularios, tablas, acciones        │
│   - RouteResource    → gestión de rutas de senderismo       │
│   - UserResource     → gestión de usuarios                  │
│   - FaqResource      → preguntas frecuentes                 │
└─────────────────────────────────────────────────────────────┘
```

---

## 2. Estructura de Carpetas

### Carpetas Principales del Backend

```
actea/
│
├── app/                              # CÓDIGO PRINCIPAL DE LA APLICACIÓN
│   ├── Console/                      # Comandos de consola (artisan)
│   │   └── Commands/                 # Comandos personalizados
│   │
│   ├── Filament/                     # 🎨 PANEL DE ADMINISTRACIÓN
│   │   ├── Pages/                    # Páginas personalizadas del panel
│   │   └── Resources/                # Recursos CRUD del CMS
│   │       ├── NewsResource.php      # Gestión de noticias
│   │       ├── RouteResource.php     # Gestión de rutas
│   │       ├── UserResource.php      # Gestión de usuarios
│   │       ├── FaqResource.php       # Gestión de FAQs
│   │       └── */Pages/              # Páginas por recurso
│   │           ├── CreateNews.php    # Formulario crear
│   │           ├── EditNews.php      # Formulario editar
│   │           └── ListNews.php      # Tabla listado
│   │
│   ├── Helpers/                      # Clases auxiliares
│   │   └── DebugLogger.php           # Sistema de logs personalizado
│   │
│   ├── Http/                         # 🌐 CAPA HTTP
│   │   ├── Controllers/              # Controladores
│   │   │   ├── Api/                  # Controladores de API REST
│   │   │   │   ├── NewsController.php
│   │   │   │   └── FaqController.php
│   │   │   ├── Controller.php        # Controlador base
│   │   │   └── DebugUploadController.php
│   │   │
│   │   ├── Middleware/               # Middlewares (filtros HTTP)
│   │   │   ├── TrustProxies.php
│   │   │   └── LogLivewireRequests.php
│   │   │
│   │   └── Resources/                # 📦 API Resources (transformadores JSON)
│   │       ├── NewsListResource.php  # Transforma News para listado
│   │       ├── NewsDetailResource.php # Transforma News para detalle
│   │       └── FaqResource.php       # Transforma FAQ
│   │
│   ├── Models/                       # 🗃️ MODELOS (Eloquent ORM)
│   │   ├── News.php                  # Modelo de noticias
│   │   ├── Route.php                 # Modelo de rutas
│   │   ├── User.php                  # Modelo de usuarios
│   │   ├── Faq.php                   # Modelo de FAQs
│   │   ├── Resource.php              # Modelo de archivos (imágenes, PDFs)
│   │   └── Tag.php                   # Modelo de etiquetas
│   │
│   ├── Providers/                    # Service Providers
│   │   ├── AppServiceProvider.php    # Configuración general
│   │   └── Filament/                 # Providers de Filament
│   │
│   └── Services/                     # 🛠️ SERVICIOS (Lógica de negocio)
│       ├── ImageService.php          # Procesamiento de imágenes
│       ├── PdfService.php            # Procesamiento de PDFs
│       ├── GpxService.php            # Procesamiento de archivos GPX
│       ├── MinioService.php          # Almacenamiento en MinIO
│       └── TranslationService.php    # Traducción automática
│
├── bootstrap/                        # Inicialización de Laravel
│   ├── app.php                       # Bootstrap principal
│   └── providers.php                 # Registro de providers
│
├── config/                           # ⚙️ ARCHIVOS DE CONFIGURACIÓN
│   ├── app.php                       # Configuración general
│   ├── database.php                  # Conexión a base de datos
│   ├── filesystems.php               # Discos de almacenamiento (MinIO)
│   ├── auth.php                      # Autenticación
│   ├── services.php                  # APIs externas (LibreTranslate)
│   └── ...
│
├── database/                         # 🗄️ BASE DE DATOS
│   ├── migrations/                   # Migraciones (estructura de tablas)
│   │   ├── 2026_01_28_000009_create_news_table.php
│   │   ├── 2026_01_28_000007_create_routes_table.php
│   │   └── ...
│   ├── seeders/                      # Seeders (datos iniciales)
│   │   └── DatabaseSeeder.php
│   └── factories/                    # Factories (datos de prueba)
│       └── UserFactory.php
│
├── routes/                           # 🛤️ RUTAS (URLs)
│   ├── api.php                       # Rutas de la API REST (/api/*)
│   ├── web.php                       # Rutas web (para vistas)
│   └── console.php                   # Rutas de comandos artisan
│
└── storage/                          # Almacenamiento local
    ├── app/                          # Archivos de la aplicación
    ├── logs/                         # Logs de Laravel
    └── framework/                    # Cache, sesiones, vistas
```

---

## 3. Entendiendo MVC en Laravel

### ¿Qué es MVC?

MVC es un patrón de diseño que separa la aplicación en tres capas:

- **M**odel (Modelo): Datos y lógica de base de datos
- **V**iew (Vista): Presentación (HTML)
- **C**ontroller (Controlador): Lógica de coordinación

### Flujo MVC en Laravel

```
1. USUARIO hace una petición
   ↓
2. ROUTE (routes/api.php) recibe la petición y la dirige
   ↓
3. CONTROLLER (app/Http/Controllers/Api/NewsController.php)
   - Recibe la petición
   - Valida los datos
   - Llama al Model
   ↓
4. MODEL (app/Models/News.php)
   - Interactúa con la base de datos
   - Ejecuta consultas (Eloquent)
   - Devuelve datos al Controller
   ↓
5. CONTROLLER procesa los datos y los transforma
   ↓
6. API RESOURCE (app/Http/Resources/NewsListResource.php)
   - Transforma los datos a JSON
   ↓
7. Se devuelve la respuesta al usuario
```

### Componentes Adicionales en Laravel

```
MVC + SERVICES + RESOURCES

┌──────────────┐
│   ROUTE      │  routes/api.php
└──────┬───────┘
       │
       ▼
┌──────────────┐
│ CONTROLLER   │  app/Http/Controllers/Api/NewsController.php
│              │  - Recibe petición
│              │  - Valida datos
│              │  - Coordina lógica
└──────┬───────┘
       │
       ├─────────────┐
       │             │
       ▼             ▼
┌──────────┐   ┌──────────┐
│  MODEL   │   │ SERVICE  │
│          │   │          │
│ News.php │   │ ImageService.php
│          │   │ TranslationService.php
│          │   │
│ Eloquent │   │ Lógica compleja
│ ORM      │   │ que no va en Model
└────┬─────┘   └──────────┘
     │
     ▼
┌──────────┐
│ DATABASE │
│ MySQL    │
└──────────┘
```

---

## 4. Filament CMS - Panel de Administración

### ¿Qué es Filament?

Filament es un **framework para construir paneles de administración** en Laravel. Proporciona:
- Formularios automáticos
- Tablas con filtros y búsquedas
- Autenticación
- Roles y permisos
- Componentes UI listos

### Estructura de un Recurso Filament

Cada recurso en Filament gestiona un modelo y tiene:

```
app/Filament/Resources/
│
└── NewsResource.php              # Archivo principal del recurso
    │
    ├── form()                    # Define el FORMULARIO de creación/edición
    │   ├── Section::make()       # Secciones del formulario
    │   ├── TextInput::make()     # Campos de texto
    │   ├── RichEditor::make()    # Editor de texto enriquecido
    │   ├── FileUpload::make()    # Subida de archivos
    │   └── DateTimePicker::make() # Selector de fecha/hora
    │
    ├── table()                   # Define la TABLA de listado
    │   ├── TextColumn::make()    # Columnas de texto
    │   ├── ImageColumn::make()   # Columnas de imagen
    │   ├── BadgeColumn::make()   # Columnas con badges
    │   ├── filters()             # Filtros de búsqueda
    │   └── actions()             # Acciones (editar, eliminar)
    │
    └── Pages/                    # Páginas específicas del recurso
        ├── CreateNews.php        # Página de creación
        ├── EditNews.php          # Página de edición
        └── ListNews.php          # Página de listado
```

### Ejemplo: NewsResource.php

```php
// app/Filament/Resources/NewsResource.php

class NewsResource extends Resource
{
    // Modelo asociado
    protected static ?string $model = News::class;
    
    // Icono en el menú
    protected static ?string $navigationIcon = 'heroicon-o-newspaper';
    
    // Grupo en el menú lateral
    protected static ?string $navigationGroup = 'Contenido';

    public static function form(Form $form): Form
    {
        return $form->schema([
            // Define los CAMPOS del formulario
            Section::make('Contenido en Español')
                ->schema([
                    TextInput::make('title')
                        ->label('Título')
                        ->required(),
                    
                    RichEditor::make('content')
                        ->label('Contenido')
                        ->required(),
                ]),
            
            Section::make('Archivos')
                ->schema([
                    FileUpload::make('main_image')
                        ->label('Imagen Principal')
                        ->image(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                // Define las COLUMNAS de la tabla
                TextColumn::make('title')->label('Título'),
                TextColumn::make('status')->badge(),
                TextColumn::make('published_at')->date(),
            ])
            ->filters([
                // Filtros de búsqueda
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
```

### Flujo de Trabajo con Filament

```
ADMIN entra al panel (/admin)
    ↓
Navega a "Noticias"
    ↓
Hace clic en "Nueva Noticia"
    ↓
Filament renderiza el formulario definido en NewsResource::form()
    ↓
Admin llena el formulario y hace clic en "Guardar"
    ↓
Filament automáticamente:
    1. Valida los datos
    2. Ejecuta News::create($data)
    3. Guarda en la base de datos
    4. Redirige al listado
```

---

## 5. Flujo de Datos Completo

### Ejemplo 1: API REST - Listar Noticias

```
1. Usuario Frontend hace: GET /api/news?lang=es&per_page=10

2. routes/api.php recibe la petición
   Route::get('/news', [NewsController::class, 'index'])

3. NewsController::index() se ejecuta
   - Valida parámetros (lang, per_page)
   - Llama al Model: News::published()->recent()->paginate()

4. Model News ejecuta la consulta Eloquent
   SELECT * FROM news 
   WHERE status = 'publicado' 
   AND published_at <= NOW() 
   ORDER BY published_at DESC
   LIMIT 10

5. Controller recibe los resultados

6. Controller transforma con Resource
   NewsListResource::collection($news)

7. NewsListResource transforma cada noticia:
   {
     "id": 1,
     "title": "Título de la noticia",
     "slug": "titulo-de-la-noticia",
     "excerpt": "Extracto del contenido...",
     "image_preview": "https://minio/preview.jpg",
     "published_at": "2026-01-28"
   }

8. Se devuelve JSON al frontend
```

### Ejemplo 2: Panel Admin - Crear Noticia

```
1. Admin entra a /admin/news/create

2. Filament carga NewsResource.php

3. Filament ejecuta NewsResource::form()
   - Renderiza el formulario con los campos definidos

4. Admin llena el formulario:
   - title: "Nueva Noticia"
   - content: "Contenido de la noticia"
   - main_image: sube una imagen

5. Admin hace clic en "Guardar"

6. Filament recibe los datos y ejecuta:
   
   a) Validación automática (según las reglas del form)
   
   b) Si hay FileUpload, ejecuta el callback configurado:
      - ImageService::processAndStore($file)
        • Redimensiona la imagen
        • Genera preview
        • Sube a MinIO
        • Crea registro en tabla 'resources'
   
   c) Crea el registro de noticia:
      News::create([
          'title' => 'Nueva Noticia',
          'content' => 'Contenido...',
          'user_id' => auth()->id(),
          'status' => 'borrador',
      ])
   
   d) Si hay traducción automática configurada:
      - TranslationService::translate($content, 'es', 'en')
   
   e) Asocia la imagen con la noticia (tabla pivot news_resource)

7. Redirige a la tabla de noticias con mensaje de éxito
```

### Ejemplo 3: Servicio de Imágenes

```
1. FileUpload de Filament ejecuta callback

2. ImageService::processAndStore($file, 'news/images')
   
   a) Valida que sea una imagen
   
   b) Genera nombre anónimo: uuid + .jpg
   
   c) Procesa la imagen con Intervention Image
      - Lee la imagen original
      - Convierte a JPG
      - Redimensiona a máx 1920x1080 (versión web)
      - Optimiza calidad al 85%
   
   d) Genera versión preview
      - Redimensiona a 500px de ancho
      - Optimiza calidad al 75%
   
   e) Sube ambas versiones a MinIO
      - Imagen principal: news/images/{uuid}.jpg
      - Preview: news/images/preview-{uuid}.jpg
   
   f) Crea registro en tabla 'resources'
      INSERT INTO resources (
          filename, original_filename, mime_type,
          size, path, preview_path, type, user_id
      )
   
   g) Devuelve el modelo Resource creado

3. Filament asocia el resource_id con la noticia en tabla pivot
```

---

## 6. Guía de Edición por Necesidad

### ¿Qué archivo editar según lo que quiero hacer?

#### 📰 Quiero modificar cómo se muestran las noticias en la API

**Archivos a editar:**
- `app/Http/Controllers/Api/NewsController.php` - Lógica de consulta
- `app/Http/Resources/NewsListResource.php` - Formato de respuesta (listado)
- `app/Http/Resources/NewsDetailResource.php` - Formato de respuesta (detalle)
- `app/Models/News.php` - Si necesitas cambiar relaciones o scopes

**Ejemplo:** Quiero agregar el nombre del autor en la respuesta

```php
// app/Http/Resources/NewsListResource.php

public function toArray(Request $request): array
{
    return [
        'id' => $this->id,
        'title' => $this->title,
        'author_name' => $this->user->name,  // ← AGREGAR ESTO
        // ... resto de campos
    ];
}

// También asegurarse de cargar la relación en el Controller
// app/Http/Controllers/Api/NewsController.php

$news = News::published()
    ->with('user')  // ← AGREGAR ESTO (Eager Loading)
    ->recent()
    ->paginate($perPage);
```

---

#### 🎨 Quiero modificar el formulario de noticias en el panel admin

**Archivo a editar:**
- `app/Filament/Resources/NewsResource.php` - Método `form()`

**Ejemplo:** Quiero agregar un campo de "Subtítulo"

```php
// 1. Primero crear migración para agregar el campo a la BD
// php artisan make:migration add_subtitle_to_news_table

// 2. En NewsResource.php, agregar el campo al formulario

public static function form(Form $form): Form
{
    return $form->schema([
        Section::make('Contenido')
            ->schema([
                TextInput::make('title')
                    ->label('Título')
                    ->required(),
                
                // ← AGREGAR CAMPO NUEVO
                TextInput::make('subtitle')
                    ->label('Subtítulo')
                    ->maxLength(255),
                
                RichEditor::make('content')
                    ->label('Contenido')
                    ->required(),
            ]),
    ]);
}
```

---

#### 📊 Quiero modificar la tabla de listado en el panel admin

**Archivo a editar:**
- `app/Filament/Resources/NewsResource.php` - Método `table()`

**Ejemplo:** Quiero agregar una columna de "Autor"

```php
public static function table(Table $table): Table
{
    return $table
        ->columns([
            TextColumn::make('title')->label('Título'),
            
            // ← AGREGAR COLUMNA NUEVA
            TextColumn::make('user.name')
                ->label('Autor')
                ->searchable(),
            
            BadgeColumn::make('status')->label('Estado'),
            TextColumn::make('published_at')->date(),
        ]);
}
```

---

#### 🗄️ Quiero agregar una nueva tabla a la base de datos

**Archivos a crear/editar:**

1. **Crear migración:**
```bash
php artisan make:migration create_categories_table
```

2. **Editar la migración:**
```php
// database/migrations/2026_02_04_xxxxx_create_categories_table.php

public function up(): void
{
    Schema::create('categories', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('slug')->unique();
        $table->timestamps();
    });
}
```

3. **Crear modelo:**
```bash
php artisan make:model Category
```

4. **Editar modelo:**
```php
// app/Models/Category.php

class Category extends Model
{
    protected $fillable = ['name', 'slug'];
    
    // Relación con noticias (si aplica)
    public function news()
    {
        return $this->hasMany(News::class);
    }
}
```

5. **Ejecutar migración:**
```bash
php artisan migrate
```

---

#### 🔄 Quiero agregar una relación entre modelos

**Ejemplo:** Relacionar News con Categories (muchos a uno)

1. **Crear migración para agregar columna:**
```bash
php artisan make:migration add_category_id_to_news_table
```

```php
// database/migrations/xxx_add_category_id_to_news_table.php

public function up(): void
{
    Schema::table('news', function (Blueprint $table) {
        $table->foreignId('category_id')
            ->nullable()
            ->constrained()
            ->nullOnDelete();
    });
}
```

2. **Agregar relación en Model News:**
```php
// app/Models/News.php

public function category()
{
    return $this->belongsTo(Category::class);
}
```

3. **Agregar relación inversa en Model Category:**
```php
// app/Models/Category.php

public function news()
{
    return $this->hasMany(News::class);
}
```

4. **Usar en consultas:**
```php
// Cargar noticia con su categoría
$news = News::with('category')->find(1);
echo $news->category->name;

// Obtener todas las noticias de una categoría
$category = Category::find(1);
$categoryNews = $category->news;
```

---

#### 🛠️ Quiero agregar un nuevo servicio

**Ejemplo:** Crear un servicio para enviar emails

1. **Crear archivo de servicio:**
```php
// app/Services/EmailService.php

<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Mail;

class EmailService
{
    /**
     * Enviar email de bienvenida
     */
    public function sendWelcomeEmail(string $email, string $name): bool
    {
        try {
            Mail::to($email)->send(new WelcomeMail($name));
            return true;
        } catch (\Exception $e) {
            \Log::error('Error enviando email: ' . $e->getMessage());
            return false;
        }
    }
}
```

2. **Usar el servicio en un Controller:**
```php
// app/Http/Controllers/UserController.php

use App\Services\EmailService;

class UserController extends Controller
{
    protected EmailService $emailService;
    
    public function __construct(EmailService $emailService)
    {
        $this->emailService = $emailService;
    }
    
    public function store(Request $request)
    {
        $user = User::create($request->validated());
        
        // Usar el servicio
        $this->emailService->sendWelcomeEmail(
            $user->email,
            $user->name
        );
        
        return response()->json($user, 201);
    }
}
```

---

#### 🛤️ Quiero agregar una nueva ruta de API

**Archivo a editar:**
- `routes/api.php`

**Ejemplo:** Agregar endpoint para obtener categorías

```php
// routes/api.php

// Rutas de Categorías
Route::prefix('categories')->name('categories.')->group(function () {
    
    // GET /api/categories
    Route::get('/', [CategoryController::class, 'index'])->name('index');
    
    // GET /api/categories/{id}
    Route::get('/{id}', [CategoryController::class, 'show'])->name('show');
});
```

---

#### 📋 Quiero crear un nuevo recurso CRUD en Filament

**Pasos completos:**

1. **Crear recurso de Filament:**
```bash
php artisan make:filament-resource Category --generate
```

Esto crea automáticamente:
- `app/Filament/Resources/CategoryResource.php`
- `app/Filament/Resources/CategoryResource/Pages/CreateCategory.php`
- `app/Filament/Resources/CategoryResource/Pages/EditCategory.php`
- `app/Filament/Resources/CategoryResource/Pages/ListCategories.php`

2. **Editar el recurso generado:**
```php
// app/Filament/Resources/CategoryResource.php

public static function form(Form $form): Form
{
    return $form->schema([
        TextInput::make('name')
            ->label('Nombre')
            ->required(),
        
        TextInput::make('slug')
            ->label('Slug')
            ->required(),
    ]);
}

public static function table(Table $table): Table
{
    return $table
        ->columns([
            TextColumn::make('name')->label('Nombre'),
            TextColumn::make('slug')->label('Slug'),
            TextColumn::make('news_count')
                ->counts('news')
                ->label('Nº Noticias'),
        ]);
}
```

---

#### 🔒 Quiero agregar validación personalizada

**Opción 1: En el Controller**
```php
// app/Http/Controllers/Api/NewsController.php

public function store(Request $request)
{
    $validated = $request->validate([
        'title' => 'required|string|max:255',
        'content' => 'required|string',
        'category_id' => 'required|exists:categories,id',
    ]);
    
    // Validación personalizada
    if (News::where('title', $validated['title'])->exists()) {
        return response()->json([
            'error' => 'Ya existe una noticia con ese título'
        ], 422);
    }
    
    $news = News::create($validated);
    return response()->json($news, 201);
}
```

**Opción 2: Con Form Request (más limpio)**
```bash
php artisan make:request StoreNewsRequest
```

```php
// app/Http/Requests/StoreNewsRequest.php

class StoreNewsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255|unique:news,title',
            'content' => 'required|string',
            'category_id' => 'required|exists:categories,id',
        ];
    }
    
    public function messages(): array
    {
        return [
            'title.required' => 'El título es obligatorio',
            'title.unique' => 'Ya existe una noticia con ese título',
        ];
    }
}

// Usar en el Controller
public function store(StoreNewsRequest $request)
{
    // Los datos ya vienen validados
    $news = News::create($request->validated());
    return response()->json($news, 201);
}
```

---

#### 🎯 Quiero agregar un Scope al Model

Los **Scopes** son consultas reutilizables que se definen en el modelo.

**Ejemplo:** Scope para obtener solo noticias destacadas

```php
// app/Models/News.php

class News extends Model
{
    // Scope para noticias publicadas (ya existe)
    public function scopePublished($query)
    {
        return $query->where('status', 'publicado')
            ->where('published_at', '<=', now());
    }
    
    // ← AGREGAR NUEVO SCOPE
    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }
    
    // Scope para noticias de los últimos N días
    public function scopeRecent($query, int $days = 30)
    {
        return $query->where('published_at', '>=', now()->subDays($days));
    }
}

// Usar los scopes en consultas
$featuredNews = News::published()->featured()->get();
$recentNews = News::published()->recent(7)->get();  // Últimos 7 días
$featuredAndRecent = News::published()->featured()->recent(14)->get();
```

---

## 7. Servicios y Helpers

### ¿Qué son los Servicios?

Los **Servicios** son clases que encapsulan **lógica de negocio compleja** que no debería estar en los Controllers ni en los Models.

### Servicios Actuales en el Proyecto

#### ImageService.php

**Propósito:** Procesar y optimizar imágenes

**Métodos principales:**
```php
processAndStore(UploadedFile $file, string $folder, ?int $userId): Resource
```

**Uso:**
```php
use App\Services\ImageService;

$imageService = app(ImageService::class);
$resource = $imageService->processAndStore($uploadedFile, 'news/images', auth()->id());

echo $resource->url;  // URL de la imagen principal
echo $resource->preview_url;  // URL del preview
```

---

#### PdfService.php

**Propósito:** Gestionar archivos PDF

**Métodos principales:**
```php
store(UploadedFile $file, string $folder, ?int $userId): Resource
```

**Uso:**
```php
use App\Services\PdfService;

$pdfService = app(PdfService::class);
$resource = $pdfService->store($pdfFile, 'news/pdfs', auth()->id());
```

---

#### TranslationService.php

**Propósito:** Traducción automática con LibreTranslate

**Métodos principales:**
```php
translate(string $text, string $sourceLang, string $targetLang): ?string
translateNews(News $news): bool
```

**Uso:**
```php
use App\Services\TranslationService;

$translationService = app(TranslationService::class);

// Traducir texto simple
$translated = $translationService->translate('Hola mundo', 'es', 'en');
// Resultado: "Hello world"

// Traducir noticia completa (título + contenido)
$translationService->translateNews($news);
// Actualiza automáticamente title_en y content_en
```

---

#### MinioService.php

**Propósito:** Interactuar con MinIO (almacenamiento S3-compatible)

**Métodos principales:**
```php
uploadFile(string $path, $content, array $metadata = []): bool
getFileUrl(string $path): string
deleteFile(string $path): bool
```

**Uso:**
```php
use App\Services\MinioService;

$minioService = app(MinioService::class);

// Subir archivo
$minioService->uploadFile('news/images/foto.jpg', $fileContent, [
    'ContentType' => 'image/jpeg',
]);

// Obtener URL
$url = $minioService->getFileUrl('news/images/foto.jpg');

// Eliminar archivo
$minioService->deleteFile('news/images/foto.jpg');
```

---

#### GpxService.php

**Propósito:** Procesar archivos GPX (rutas GPS)

**Métodos principales:**
```php
parseGpx(UploadedFile $file): array
storeGpx(UploadedFile $file, string $folder, ?int $userId): Resource
```

**Uso:**
```php
use App\Services\GpxService;

$gpxService = app(GpxService::class);

// Parsear datos del GPX
$gpxData = $gpxService->parseGpx($uploadedGpx);
/*
Devuelve:
[
    'name' => 'Ruta El Teide',
    'distance_km' => 12.5,
    'elevation_gain' => 850,
    'elevation_loss' => 320,
    'coordinates' => [[lat, lon], [lat, lon], ...],
    'bounds' => ['min_lat' => ..., 'max_lat' => ..., ...],
]
*/

// Guardar GPX
$resource = $gpxService->storeGpx($uploadedGpx, 'routes/gpx', auth()->id());
```

---

### Helpers

#### DebugLogger.php

**Propósito:** Sistema de logging estructurado para debugging

**Métodos principales:**
```php
DebugLogger::image(string $message, array $context = [])
DebugLogger::pdf(string $message, array $context = [])
DebugLogger::minio(string $message, array $context = [])
```

**Uso:**
```php
use App\Helpers\DebugLogger;

DebugLogger::image('Procesando imagen', [
    'filename' => $file->getClientOriginalName(),
    'size_mb' => round($file->getSize() / 1024 / 1024, 2),
]);
```

---

## 8. Base de Datos y Migraciones

### Estructura de Tablas Principales

#### Tabla: `news`
```sql
CREATE TABLE news (
    id BIGINT PRIMARY KEY,
    title VARCHAR(255),           -- Título en español
    title_en VARCHAR(255),         -- Título en inglés
    slug VARCHAR(255) UNIQUE,      -- URL amigable
    content LONGTEXT,              -- Contenido en español
    content_en LONGTEXT,           -- Contenido en inglés
    published_at TIMESTAMP,        -- Fecha de publicación
    status ENUM('borrador', 'pendiente', 'publicado'),
    user_id BIGINT,                -- FK a users
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP           -- Soft delete
);
```

#### Tabla: `resources`
```sql
CREATE TABLE resources (
    id BIGINT PRIMARY KEY,
    filename VARCHAR(255),         -- Nombre anonimizado
    original_filename VARCHAR(255),-- Nombre original
    mime_type VARCHAR(100),        -- image/jpeg, application/pdf
    size BIGINT,                   -- Tamaño en bytes
    path TEXT,                     -- Ruta en MinIO
    preview_path TEXT,             -- Ruta del preview (solo imágenes)
    type ENUM('image', 'pdf', 'gpx'),
    user_id BIGINT,                -- Usuario que subió
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

#### Tabla: `news_resource` (pivot)
```sql
CREATE TABLE news_resource (
    id BIGINT PRIMARY KEY,
    news_id BIGINT,                -- FK a news
    resource_id BIGINT,            -- FK a resources
    resource_type ENUM('image', 'pdf'), -- Tipo de recurso
    is_main_image BOOLEAN,         -- Si es la imagen principal
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

#### Tabla: `users`
```sql
CREATE TABLE users (
    id BIGINT PRIMARY KEY,
    name VARCHAR(255),
    email VARCHAR(255) UNIQUE,
    password VARCHAR(255),
    role ENUM('admin', 'creator'),
    is_active BOOLEAN DEFAULT true,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

#### Tabla: `routes`
```sql
CREATE TABLE routes (
    id BIGINT PRIMARY KEY,
    title VARCHAR(255),
    title_en VARCHAR(255),
    slug VARCHAR(255) UNIQUE,
    description LONGTEXT,
    description_en LONGTEXT,
    distance_km DECIMAL(8,2),
    elevation_gain INT,
    elevation_loss INT,
    duration_minutes INT,          -- Duración en minutos
    difficulty ENUM('facil', 'moderado', 'dificil', 'muy_dificil'),
    start_latitude DECIMAL(10, 8),
    start_longitude DECIMAL(11, 8),
    status ENUM('borrador', 'publicado'),
    user_id BIGINT,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP
);
```

#### Tabla: `faqs`
```sql
CREATE TABLE faqs (
    id BIGINT PRIMARY KEY,
    question TEXT,                 -- Pregunta en español
    question_en TEXT,              -- Pregunta en inglés
    answer LONGTEXT,               -- Respuesta en español
    answer_en LONGTEXT,            -- Respuesta en inglés
    category VARCHAR(100),         -- general, rutas, seguridad, etc.
    order INT DEFAULT 0,           -- Orden de visualización
    is_active BOOLEAN DEFAULT true,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

---

### ¿Cómo trabajar con Migraciones?

#### Crear una nueva migración
```bash
php artisan make:migration create_categories_table
php artisan make:migration add_subtitle_to_news_table
```

#### Ejecutar migraciones
```bash
php artisan migrate                 # Ejecutar todas las pendientes
php artisan migrate:rollback        # Deshacer la última migración
php artisan migrate:fresh           # Borrar todo y recrear (¡cuidado!)
php artisan migrate:fresh --seed    # Recrear + seeders
```

#### Estructura de una migración
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
            
            // Índices
            $table->index('slug');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
```

---

### Eloquent ORM - Consultas Comunes

#### Consultas básicas
```php
// Obtener todos los registros
$news = News::all();

// Obtener un registro por ID
$news = News::find(1);

// Buscar por columna
$news = News::where('slug', 'mi-noticia')->first();

// Buscar o fallar (lanza excepción si no existe)
$news = News::findOrFail(1);
$news = News::where('slug', 'mi-noticia')->firstOrFail();
```

#### Consultas con condiciones
```php
// Múltiples condiciones
$news = News::where('status', 'publicado')
    ->where('published_at', '<=', now())
    ->get();

// OR
$news = News::where('status', 'publicado')
    ->orWhere('status', 'pendiente')
    ->get();

// WHERE IN
$news = News::whereIn('status', ['publicado', 'pendiente'])->get();

// LIKE
$news = News::where('title', 'LIKE', '%turismo%')->get();

// NULL
$news = News::whereNull('published_at')->get();
$news = News::whereNotNull('published_at')->get();
```

#### Ordenar y limitar
```php
// Ordenar
$news = News::orderBy('published_at', 'desc')->get();
$news = News::latest('published_at')->get();  // Atajo para orderBy('col', 'desc')
$news = News::oldest('published_at')->get();  // Atajo para orderBy('col', 'asc')

// Limitar
$news = News::take(5)->get();  // Primeros 5
$news = News::skip(10)->take(5)->get();  // Del 11 al 15

// Paginación
$news = News::paginate(10);  // 10 por página
$news = News::simplePaginate(10);  // Sin conteo total
```

#### Crear, actualizar y eliminar
```php
// Crear
$news = News::create([
    'title' => 'Nueva noticia',
    'content' => 'Contenido...',
    'user_id' => 1,
]);

// Actualizar
$news = News::find(1);
$news->update([
    'title' => 'Título actualizado',
]);

// Eliminar
$news = News::find(1);
$news->delete();  // Soft delete (si está configurado)
$news->forceDelete();  // Eliminar permanentemente

// Eliminar por condición
News::where('status', 'borrador')->delete();
```

#### Relaciones
```php
// Cargar relación (Eager Loading) - EVITA N+1
$news = News::with('user')->get();
$news = News::with(['user', 'resources'])->get();

// Cargar relación solo si no está cargada
$news->loadMissing('user');

// Contar relaciones sin cargarlas
$news = News::withCount('resources')->get();
echo $news[0]->resources_count;

// Filtrar por relación
$news = News::whereHas('user', function($query) {
    $query->where('name', 'Juan');
})->get();
```

---

## 9. API REST - Puntos de Entrada

### Endpoints Disponibles

#### Noticias

```
GET /api/news
Descripción: Listado paginado de noticias
Parámetros:
  - lang: es|en (default: es)
  - per_page: int (default: 10, max: 50)
  - page: int (default: 1)
Respuesta:
{
  "data": [
    {
      "id": 1,
      "title": "Título de la noticia",
      "slug": "titulo-de-la-noticia",
      "excerpt": "Extracto del contenido...",
      "image_preview": "https://minio/preview.jpg",
      "published_at": "2026-01-28"
    }
  ],
  "meta": {
    "total": 25,
    "per_page": 10,
    "current_page": 1,
    "last_page": 3
  }
}
```

```
GET /api/news/latest/{count}
Descripción: Últimas N noticias (sin paginación)
Parámetros:
  - count: int (default: 5, max: 20)
  - lang: es|en (default: es)
Respuesta:
{
  "data": [ /* array de noticias */ ],
  "count": 5
}
```

```
GET /api/news/{slug}
Descripción: Detalle completo de una noticia
Parámetros:
  - lang: es|en (default: es)
Respuesta:
{
  "id": 1,
  "title": "Título completo",
  "content": "Contenido HTML completo...",
  "image": "https://minio/imagen-principal.jpg",
  "image_preview": "https://minio/preview.jpg",
  "pdf_url": "https://minio/documento.pdf",  // Si tiene PDF
  "author": {
    "name": "Juan Pérez"
  },
  "published_at": "2026-01-28T10:30:00Z"
}
```

#### FAQs

```
GET /api/faqs
Descripción: Listado de FAQs agrupadas por categoría
Parámetros:
  - lang: es|en (default: es)
  - category: string (opcional) - filtrar por categoría
Respuesta:
{
  "data": {
    "general": [
      {
        "id": 1,
        "question": "¿Qué es ACTEA?",
        "answer": "ACTEA es...",
        "category": "general"
      }
    ],
    "rutas": [ /* ... */ ]
  }
}
```

```
GET /api/faqs/categories
Descripción: Lista de categorías con conteo de FAQs
Respuesta:
{
  "data": [
    {
      "name": "general",
      "count": 5
    },
    {
      "name": "rutas",
      "count": 8
    }
  ]
}
```

---

## 10. Ejemplos Prácticos

### Ejemplo 1: Crear un nuevo módulo completo (Categorías)

**Objetivo:** Crear un sistema de categorías para las noticias con:
- Modelo
- Migración
- Relación con News
- Recurso de Filament
- API endpoint

#### Paso 1: Crear Migración y Modelo

```bash
php artisan make:model Category -m
```

#### Paso 2: Editar Migración

```php
// database/migrations/xxx_create_categories_table.php

public function up(): void
{
    Schema::create('categories', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('name_en');
        $table->string('slug')->unique();
        $table->text('description')->nullable();
        $table->text('description_en')->nullable();
        $table->integer('order')->default(0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
        
        $table->index('slug');
        $table->index('is_active');
    });
}
```

#### Paso 3: Editar Modelo

```php
// app/Models/Category.php

<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = [
        'name',
        'name_en',
        'slug',
        'description',
        'description_en',
        'order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Relación con noticias
     */
    public function news(): HasMany
    {
        return $this->hasMany(News::class);
    }

    /**
     * Scope para categorías activas
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
```

#### Paso 4: Agregar Relación en News

```php
// app/Models/News.php

// Agregar a $fillable
protected $fillable = [
    // ... existentes
    'category_id',  // ← AGREGAR
];

// Agregar relación
public function category()
{
    return $this->belongsTo(Category::class);
}
```

#### Paso 5: Migración para agregar category_id a news

```bash
php artisan make:migration add_category_id_to_news_table
```

```php
// database/migrations/xxx_add_category_id_to_news_table.php

public function up(): void
{
    Schema::table('news', function (Blueprint $table) {
        $table->foreignId('category_id')
            ->nullable()
            ->after('user_id')
            ->constrained()
            ->nullOnDelete();
            
        $table->index('category_id');
    });
}

public function down(): void
{
    Schema::table('news', function (Blueprint $table) {
        $table->dropForeign(['category_id']);
        $table->dropColumn('category_id');
    });
}
```

#### Paso 6: Ejecutar Migraciones

```bash
php artisan migrate
```

#### Paso 7: Crear Recurso de Filament

```bash
php artisan make:filament-resource Category --generate
```

#### Paso 8: Editar CategoryResource

```php
// app/Filament/Resources/CategoryResource.php

<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\CategoryResource\Pages;
use App\Models\Category;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;
    protected static ?string $navigationIcon = 'heroicon-o-tag';
    protected static ?string $navigationGroup = 'Contenido';
    protected static ?string $navigationLabel = 'Categorías';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Información en Español')
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->label('Nombre')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Forms\Set $set, ?string $state) {
                            $set('slug', \Illuminate\Support\Str::slug($state));
                        }),
                    
                    Forms\Components\Textarea::make('description')
                        ->label('Descripción')
                        ->rows(3),
                ])
                ->columns(1),

            Forms\Components\Section::make('Información en Inglés')
                ->schema([
                    Forms\Components\TextInput::make('name_en')
                        ->label('Nombre (EN)')
                        ->maxLength(255),
                    
                    Forms\Components\Textarea::make('description_en')
                        ->label('Descripción (EN)')
                        ->rows(3),
                ])
                ->columns(1)
                ->collapsed(),

            Forms\Components\Section::make('Configuración')
                ->schema([
                    Forms\Components\TextInput::make('slug')
                        ->label('Slug')
                        ->disabled()
                        ->dehydrated()
                        ->required(),
                    
                    Forms\Components\TextInput::make('order')
                        ->label('Orden')
                        ->numeric()
                        ->default(0),
                    
                    Forms\Components\Toggle::make('is_active')
                        ->label('Activa')
                        ->default(true),
                ])
                ->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable(),
                
                Tables\Columns\TextColumn::make('news_count')
                    ->label('Nº Noticias')
                    ->counts('news')
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('order')
                    ->label('Orden')
                    ->sortable(),
                
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Activa')
                    ->boolean(),
                
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Creada')
                    ->dateTime('d/m/Y')
                    ->sortable(),
            ])
            ->defaultSort('order', 'asc')
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Activa')
                    ->boolean(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCategories::route('/'),
            'create' => Pages\CreateCategory::route('/create'),
            'edit' => Pages\EditCategory::route('/{record}/edit'),
        ];
    }
}
```

#### Paso 9: Actualizar NewsResource

```php
// app/Filament/Resources/NewsResource.php

// Agregar en el formulario, en la sección correspondiente:

Forms\Components\Select::make('category_id')
    ->label('Categoría')
    ->relationship('category', 'name')
    ->searchable()
    ->preload()
    ->createOptionForm([
        Forms\Components\TextInput::make('name')
            ->label('Nombre')
            ->required(),
    ]),

// Agregar en la tabla:

Tables\Columns\TextColumn::make('category.name')
    ->label('Categoría')
    ->searchable()
    ->sortable(),
```

#### Paso 10: Crear Controller de API

```bash
php artisan make:controller Api/CategoryController
```

```php
// app/Http/Controllers/Api/CategoryController.php

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /**
     * Lista de categorías activas
     */
    public function index(Request $request): JsonResponse
    {
        $locale = $request->query('lang', 'es');
        
        $categories = Category::active()
            ->withCount('news')
            ->orderBy('order')
            ->get()
            ->map(function ($category) use ($locale) {
                return [
                    'id' => $category->id,
                    'name' => $locale === 'en' && $category->name_en 
                        ? $category->name_en 
                        : $category->name,
                    'slug' => $category->slug,
                    'description' => $locale === 'en' && $category->description_en 
                        ? $category->description_en 
                        : $category->description,
                    'news_count' => $category->news_count,
                ];
            });

        return response()->json([
            'data' => $categories,
        ]);
    }

    /**
     * Noticias de una categoría
     */
    public function news(Request $request, string $slug): JsonResponse
    {
        $locale = $request->query('lang', 'es');
        
        $category = Category::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $news = $category->news()
            ->published()
            ->recent()
            ->with('user')
            ->paginate(10);

        return response()->json([
            'category' => [
                'name' => $locale === 'en' && $category->name_en 
                    ? $category->name_en 
                    : $category->name,
                'slug' => $category->slug,
            ],
            'news' => $news,
        ]);
    }
}
```

#### Paso 11: Agregar Rutas de API

```php
// routes/api.php

// Rutas de Categorías
Route::prefix('categories')->name('categories.')->group(function () {
    Route::get('/', [CategoryController::class, 'index'])->name('index');
    Route::get('/{slug}/news', [CategoryController::class, 'news'])->name('news');
});
```

#### Paso 12: Actualizar NewsListResource

```php
// app/Http/Resources/NewsListResource.php

public function toArray(Request $request): array
{
    $locale = $request->query('lang', 'es');
    
    return [
        'id' => $this->id,
        'title' => $locale === 'en' && $this->title_en 
            ? $this->title_en 
            : $this->title,
        'slug' => $this->slug,
        'excerpt' => $this->getExcerpt($locale),
        
        // ← AGREGAR CATEGORÍA
        'category' => $this->category ? [
            'id' => $this->category->id,
            'name' => $locale === 'en' && $this->category->name_en 
                ? $this->category->name_en 
                : $this->category->name,
            'slug' => $this->category->slug,
        ] : null,
        
        'image_preview' => $this->mainImage()?->preview_url,
        'published_at' => $this->published_at?->format('Y-m-d'),
    ];
}
```

#### Paso 13: Probar

```bash
# Acceder al panel admin
http://localhost/admin/categories

# Crear una categoría
# Editar una noticia y asignarle la categoría

# Probar API
GET http://localhost/api/categories?lang=es
GET http://localhost/api/categories/turismo-activo/news?lang=es
GET http://localhost/api/news?lang=es  # Ahora incluye categoría
```

---

### Ejemplo 2: Agregar un campo a News

**Objetivo:** Agregar un campo "subtitle" (subtítulo) a las noticias

#### Paso 1: Crear Migración

```bash
php artisan make:migration add_subtitle_to_news_table
```

#### Paso 2: Editar Migración

```php
// database/migrations/xxx_add_subtitle_to_news_table.php

public function up(): void
{
    Schema::table('news', function (Blueprint $table) {
        $table->string('subtitle')->nullable()->after('title');
        $table->string('subtitle_en')->nullable()->after('title_en');
    });
}

public function down(): void
{
    Schema::table('news', function (Blueprint $table) {
        $table->dropColumn(['subtitle', 'subtitle_en']);
    });
}
```

#### Paso 3: Ejecutar Migración

```bash
php artisan migrate
```

#### Paso 4: Actualizar Modelo

```php
// app/Models/News.php

protected $fillable = [
    'title',
    'subtitle',      // ← AGREGAR
    'slug',
    'content',
    'title_en',
    'subtitle_en',   // ← AGREGAR
    'content_en',
    // ... resto
];
```

#### Paso 5: Actualizar NewsResource (Filament)

```php
// app/Filament/Resources/NewsResource.php

// En el formulario, en la sección de español:

Forms\Components\TextInput::make('title')
    ->label('Título')
    ->required()
    ->maxLength(255),

// ← AGREGAR DESPUÉS DEL TÍTULO
Forms\Components\TextInput::make('subtitle')
    ->label('Subtítulo')
    ->maxLength(255)
    ->helperText('Texto breve que aparece debajo del título'),

// En la sección de inglés:

Forms\Components\TextInput::make('title_en')
    ->label('Título (EN)')
    ->maxLength(255),

// ← AGREGAR
Forms\Components\TextInput::make('subtitle_en')
    ->label('Subtítulo (EN)')
    ->maxLength(255),
```

#### Paso 6: Actualizar API Resources

```php
// app/Http/Resources/NewsListResource.php

public function toArray(Request $request): array
{
    $locale = $request->query('lang', 'es');
    
    return [
        'id' => $this->id,
        'title' => $locale === 'en' && $this->title_en 
            ? $this->title_en 
            : $this->title,
        
        // ← AGREGAR SUBTÍTULO
        'subtitle' => $locale === 'en' && $this->subtitle_en 
            ? $this->subtitle_en 
            : $this->subtitle,
        
        'slug' => $this->slug,
        // ... resto
    ];
}

// Lo mismo en NewsDetailResource.php
```

#### Paso 7: Probar

```bash
# Acceder al admin
http://localhost/admin/news/create

# Llenar el campo "Subtítulo"
# Guardar

# Verificar en la API
GET http://localhost/api/news
GET http://localhost/api/news/{slug}
```

---

## 📚 Resumen Final

### Flujo de Trabajo Típico

```
1. PLANIFICAR
   ¿Qué necesito hacer?
   - Nuevo módulo → Modelo + Migración + Resource + Controller
   - Nuevo campo → Migración + actualizar Model, Resource, API
   - Nueva funcionalidad → Service + agregar al Controller

2. BASE DE DATOS
   - Crear/editar migración
   - php artisan migrate
   - Actualizar modelo ($fillable, relaciones, casts)

3. PANEL ADMIN (si aplica)
   - Crear/editar FilamentResource
   - Configurar form() para formularios
   - Configurar table() para listados

4. API (si aplica)
   - Crear/editar Controller en Api/
   - Crear/editar Resource en Http/Resources/
   - Agregar rutas en routes/api.php

5. PROBAR
   - Probar en panel admin
   - Probar endpoints de API
   - Verificar logs si hay errores
```

### Archivos Clave por Acción

| Quiero... | Archivos a editar |
|-----------|-------------------|
| Agregar campo a una tabla | Migración + Model ($fillable) + FilamentResource (form) + APIResource |
| Crear nuevo módulo CRUD | Model + Migración + FilamentResource + APIController + routes/api.php |
| Modificar cómo se muestran datos en API | Http/Resources/* + Controller |
| Modificar formulario del panel admin | Filament/Resources/*Resource.php (method form) |
| Modificar tabla del panel admin | Filament/Resources/*Resource.php (method table) |
| Agregar lógica compleja | Services/* |
| Cambiar consultas a BD | Models/* (scopes, relaciones) |
| Agregar endpoint de API | routes/api.php + Http/Controllers/Api/* |

### Comandos Más Usados

```bash
# Migraciones
php artisan make:migration nombre_migracion
php artisan migrate
php artisan migrate:rollback

# Modelos
php artisan make:model NombreModelo
php artisan make:model NombreModelo -m  # Con migración

# Controladores
php artisan make:controller Api/NombreController

# Recursos de Filament
php artisan make:filament-resource NombreModelo --generate

# Caché y optimización
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Tinker (consola interactiva)
php artisan tinker
>>> News::count()
>>> User::find(1)
```

---

**Este documento está vivo y debe actualizarse conforme el proyecto evoluciona.**

**Última actualización:** 4 de Febrero, 2026
