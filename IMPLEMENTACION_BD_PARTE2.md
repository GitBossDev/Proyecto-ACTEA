# Plan de Implementación - Parte 2: Modelos Eloquent
## Creación de Modelos con Relaciones

**Continuación de:** [IMPLEMENTACION_BD.md](IMPLEMENTACION_BD.md)

---

## 🏛️ Paso 5: Crear Modelos Eloquent con Relaciones

### 5.1 Modelo User (ya existe, modificar)

**Archivo:** `app/Models/User.php`

```php
<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    // Relaciones
    
    /**
     * Recursos creados por este usuario
     */
    public function resources(): HasMany
    {
        return $this->hasMany(Resource::class);
    }

    /**
     * Rutas creadas por este usuario
     */
    public function routes(): HasMany
    {
        return $this->hasMany(Route::class);
    }

    /**
     * Puntos de interés creados por este usuario
     */
    public function pointsOfInterest(): HasMany
    {
        return $this->hasMany(PointOfInterest::class);
    }

    /**
     * Noticias creadas por este usuario
     */
    public function news(): HasMany
    {
        return $this->hasMany(News::class);
    }

    /**
     * Páginas creadas por este usuario
     */
    public function pages(): HasMany
    {
        return $this->hasMany(Page::class);
    }

    /**
     * FAQs creadas por este usuario
     */
    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class);
    }

    // Scopes
    
    /**
     * Filtrar usuarios activos
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Filtrar por rol
     */
    public function scopeByRole($query, string $role)
    {
        return $query->where('role', $role);
    }

    // Métodos auxiliares
    
    /**
     * Verificar si el usuario es administrador
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Verificar si el usuario es creador
     */
    public function isCreator(): bool
    {
        return $this->role === 'creator';
    }
}
```

---

### 5.2 Modelos de Catálogo

#### A. RouteType

**Comando:**
```bash
php artisan make:model RouteType
```

**Archivo:** `app/Models/RouteType.php`

```php
<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class RouteType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'label',
    ];

    /**
     * Rutas con este tipo
     */
    public function routes(): BelongsToMany
    {
        return $this->belongsToMany(Route::class, 'route_route_type')
            ->withTimestamps();
    }
}
```

#### B. Activity

**Comando:**
```bash
php artisan make:model Activity
```

**Archivo:** `app/Models/Activity.php`

```php
<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Activity extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'label',
        'icon',
    ];

    /**
     * Rutas con esta actividad
     */
    public function routes(): BelongsToMany
    {
        return $this->belongsToMany(Route::class, 'activity_route')
            ->withTimestamps();
    }
}
```

#### C. Season

**Comando:**
```bash
php artisan make:model Season
```

**Archivo:** `app/Models/Season.php`

```php
<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Season extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'label',
    ];

    /**
     * Rutas en esta temporada
     */
    public function routes(): BelongsToMany
    {
        return $this->belongsToMany(Route::class, 'route_season')
            ->withTimestamps();
    }
}
```

#### D. Tag

**Comando:**
```bash
php artisan make:model Tag
```

**Archivo:** `app/Models/Tag.php`

```php
<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Tag extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
    ];

    /**
     * Generar slug automáticamente al crear
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($tag) {
            if (empty($tag->slug)) {
                $tag->slug = Str::slug($tag->name);
            }
        });
    }

    /**
     * Noticias con esta etiqueta
     */
    public function news(): BelongsToMany
    {
        return $this->belongsToMany(News::class, 'news_tag')
            ->withTimestamps();
    }
}
```

---

### 5.3 Modelo Resource

**Comando:**
```bash
php artisan make:model Resource
```

**Archivo:** `app/Models/Resource.php`

```php
<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Resource extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'type',
        'path',
        'filename',
        'mime_type',
        'size',
        'description',
        'user_id',
    ];

    protected $casts = [
        'size' => 'integer',
    ];

    /**
     * Usuario creador del recurso
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Rutas que usan este recurso
     */
    public function routes(): BelongsToMany
    {
        return $this->belongsToMany(Route::class, 'resource_route')
            ->withPivot('type', 'order')
            ->withTimestamps();
    }

    /**
     * Noticias que usan este recurso
     */
    public function news(): BelongsToMany
    {
        return $this->belongsToMany(News::class, 'news_resource')
            ->withPivot('type')
            ->withTimestamps();
    }

    /**
     * Puntos de interés que usan este recurso
     */
    public function pointsOfInterest(): BelongsToMany
    {
        return $this->belongsToMany(PointOfInterest::class, 'point_of_interest_resource')
            ->withPivot('order')
            ->withTimestamps();
    }

    /**
     * Páginas que usan este recurso
     */
    public function pages(): BelongsToMany
    {
        return $this->belongsToMany(Page::class, 'page_resource')
            ->withTimestamps();
    }

    // Scopes

    /**
     * Filtrar por tipo de recurso
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Solo imágenes
     */
    public function scopeImages($query)
    {
        return $query->where('type', 'image');
    }

    /**
     * Solo videos
     */
    public function scopeVideos($query)
    {
        return $query->where('type', 'video');
    }

    // Métodos auxiliares

    /**
     * Obtener URL completa del recurso
     */
    public function getUrlAttribute(): string
    {
        return asset('storage/' . $this->path);
    }

    /**
     * Verificar si es una imagen
     */
    public function isImage(): bool
    {
        return $this->type === 'image';
    }

    /**
     * Verificar si es un video
     */
    public function isVideo(): bool
    {
        return $this->type === 'video';
    }

    /**
     * Obtener tamaño formateado
     */
    public function getFormattedSizeAttribute(): string
    {
        if (!$this->size) {
            return 'N/A';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $size = $this->size;
        $unit = 0;

        while ($size >= 1024 && $unit < count($units) - 1) {
            $size /= 1024;
            $unit++;
        }

        return round($size, 2) . ' ' . $units[$unit];
    }
}
```

---

### 5.4 Modelo Route

**Comando:**
```bash
php artisan make:model Route
```

**Archivo:** `app/Models/Route.php`

```php
<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Route extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'distance_km',
        'duration_hours',
        'difficulty',
        'elevation_positive',
        'elevation_negative',
        'max_altitude',
        'min_altitude',
        'status',
        'user_id',
    ];

    protected $casts = [
        'distance_km' => 'decimal:2',
        'duration_hours' => 'decimal:1',
        'elevation_positive' => 'integer',
        'elevation_negative' => 'integer',
        'max_altitude' => 'integer',
        'min_altitude' => 'integer',
    ];

    /**
     * Generar slug automáticamente
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($route) {
            if (empty($route->slug)) {
                $route->slug = Str::slug($route->name);
            }
        });

        static::updating(function ($route) {
            if ($route->isDirty('name') && empty($route->slug)) {
                $route->slug = Str::slug($route->name);
            }
        });
    }

    /**
     * Usuario creador
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Recursos de la ruta
     */
    public function resources(): BelongsToMany
    {
        return $this->belongsToMany(Resource::class, 'resource_route')
            ->withPivot('type', 'order')
            ->orderByPivot('order')
            ->withTimestamps();
    }

    /**
     * Puntos de interés de la ruta
     */
    public function pointsOfInterest(): BelongsToMany
    {
        return $this->belongsToMany(PointOfInterest::class, 'point_of_interest_route')
            ->withPivot('order')
            ->orderByPivot('order')
            ->withTimestamps();
    }

    /**
     * Tipos de ruta
     */
    public function routeTypes(): BelongsToMany
    {
        return $this->belongsToMany(RouteType::class, 'route_route_type')
            ->withTimestamps();
    }

    /**
     * Actividades
     */
    public function activities(): BelongsToMany
    {
        return $this->belongsToMany(Activity::class, 'activity_route')
            ->withTimestamps();
    }

    /**
     * Temporadas
     */
    public function seasons(): BelongsToMany
    {
        return $this->belongsToMany(Season::class, 'route_season')
            ->withTimestamps();
    }

    // Scopes

    /**
     * Rutas publicadas
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'publicado');
    }

    /**
     * Rutas pendientes
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pendiente');
    }

    /**
     * Rutas borrador
     */
    public function scopeDraft($query)
    {
        return $query->where('status', 'borrador');
    }

    /**
     * Filtrar por dificultad
     */
    public function scopeByDifficulty($query, string $difficulty)
    {
        return $query->where('difficulty', $difficulty);
    }

    // Métodos auxiliares

    /**
     * Obtener desnivel total
     */
    public function getTotalElevationAttribute(): int
    {
        return $this->elevation_positive + $this->elevation_negative;
    }

    /**
     * Obtener imagen principal (hero)
     */
    public function getHeroImageAttribute()
    {
        return $this->resources()
            ->wherePivot('type', 'hero')
            ->first();
    }

    /**
     * Obtener archivo GPX
     */
    public function getGpxFileAttribute()
    {
        return $this->resources()
            ->wherePivot('type', 'gpx')
            ->first();
    }
}
```

---

### 5.5 Modelo PointOfInterest

**Comando:**
```bash
php artisan make:model PointOfInterest
```

**Archivo:** `app/Models/PointOfInterest.php`

```php
<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PointOfInterest extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'latitude',
        'longitude',
        'status',
        'user_id',
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
    ];

    /**
     * Generar slug automáticamente
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($poi) {
            if (empty($poi->slug)) {
                $poi->slug = Str::slug($poi->name);
            }
        });
    }

    /**
     * Usuario creador
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Recursos del punto de interés
     */
    public function resources(): BelongsToMany
    {
        return $this->belongsToMany(Resource::class, 'point_of_interest_resource')
            ->withPivot('order')
            ->orderByPivot('order')
            ->withTimestamps();
    }

    /**
     * Rutas que incluyen este punto
     */
    public function routes(): BelongsToMany
    {
        return $this->belongsToMany(Route::class, 'point_of_interest_route')
            ->withPivot('order')
            ->withTimestamps();
    }

    // Scopes

    /**
     * Publicados
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'publicado');
    }

    /**
     * Cerca de una ubicación
     */
    public function scopeNearby($query, float $latitude, float $longitude, float $radius = 10)
    {
        // Búsqueda aproximada usando cálculo simple
        // Para producción, considerar usar paquete como grimzy/laravel-mysql-spatial
        return $query->selectRaw("
            *,
            (6371 * acos(
                cos(radians(?)) * 
                cos(radians(latitude)) * 
                cos(radians(longitude) - radians(?)) + 
                sin(radians(?)) * 
                sin(radians(latitude))
            )) AS distance
        ", [$latitude, $longitude, $latitude])
        ->having('distance', '<', $radius)
        ->orderBy('distance');
    }

    // Métodos auxiliares

    /**
     * Obtener coordenadas como array
     */
    public function getCoordinatesAttribute(): array
    {
        return [
            'lat' => (float) $this->latitude,
            'lng' => (float) $this->longitude,
        ];
    }

    /**
     * Obtener link de Google Maps
     */
    public function getGoogleMapsLinkAttribute(): string
    {
        return "https://www.google.com/maps?q={$this->latitude},{$this->longitude}";
    }
}
```

---

### 5.6 Modelo News

**Comando:**
```bash
php artisan make:model News
```

**Archivo:** `app/Models/News.php`

```php
<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class News extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'content',
        'published_at',
        'status',
        'user_id',
    ];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    /**
     * Generar slug automáticamente
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($news) {
            if (empty($news->slug)) {
                $news->slug = Str::slug($news->title);
            }
        });
    }

    /**
     * Usuario creador
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Recursos de la noticia
     */
    public function resources(): BelongsToMany
    {
        return $this->belongsToMany(Resource::class, 'news_resource')
            ->withPivot('type')
            ->withTimestamps();
    }

    /**
     * Etiquetas de la noticia
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'news_tag')
            ->withTimestamps();
    }

    // Scopes

    /**
     * Noticias publicadas
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'publicado')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * Ordenar por más recientes
     */
    public function scopeRecent($query)
    {
        return $query->orderBy('published_at', 'desc');
    }

    // Métodos auxiliares

    /**
     * Obtener imagen principal
     */
    public function getMainImageAttribute()
    {
        return $this->resources()
            ->wherePivot('type', 'main')
            ->first();
    }

    /**
     * Verificar si está publicada
     */
    public function isPublished(): bool
    {
        return $this->status === 'publicado' 
            && $this->published_at !== null 
            && $this->published_at->isPast();
    }
}
```

---

### 5.7 Modelo Page

**Comando:**
```bash
php artisan make:model Page
```

**Archivo:** `app/Models/Page.php`

```php
<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Page extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'type',
        'title',
        'slug',
        'content',
        'status',
        'user_id',
    ];

    /**
     * Generar slug automáticamente
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($page) {
            if (empty($page->slug)) {
                $page->slug = Str::slug($page->title);
            }
        });
    }

    /**
     * Usuario creador
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Recursos de la página
     */
    public function resources(): BelongsToMany
    {
        return $this->belongsToMany(Resource::class, 'page_resource')
            ->withTimestamps();
    }

    // Scopes

    /**
     * Páginas publicadas
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'publicado');
    }

    /**
     * Filtrar por tipo
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }
}
```

---

### 5.8 Modelo Faq

**Comando:**
```bash
php artisan make:model Faq
```

**Archivo:** `app/Models/Faq.php`

```php
<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Faq extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'question',
        'answer',
        'category',
        'category_order',
        'question_order',
        'status',
        'user_id',
    ];

    protected $casts = [
        'category_order' => 'integer',
        'question_order' => 'integer',
    ];

    /**
     * Usuario creador
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Scopes

    /**
     * FAQs publicadas
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'publicado');
    }

    /**
     * Filtrar por categoría
     */
    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Ordenar correctamente
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('category_order')
            ->orderBy('question_order');
    }
}
```

---

## ✅ Paso 6: Comandos de Implementación Completa

### Script Completo de Implementación

```bash
# 1. Limpiar caché
php artisan config:clear
php artisan cache:clear

# 2. Crear todas las migraciones (seguir el orden del documento)
# Modificar users
php artisan make:migration add_role_and_active_to_users_table --table=users

# Catálogos
php artisan make:migration create_route_types_table
php artisan make:migration create_activities_table
php artisan make:migration create_seasons_table
php artisan make:migration create_tags_table

# Resources
php artisan make:migration create_resources_table

# Contenido principal
php artisan make:migration create_routes_table
php artisan make:migration create_points_of_interest_table
php artisan make:migration create_news_table
php artisan make:migration create_pages_table
php artisan make:migration create_faqs_table

# Tablas pivot
php artisan make:migration create_resource_route_table
php artisan make:migration create_news_resource_table
php artisan make:migration create_point_of_interest_resource_table
php artisan make:migration create_page_resource_table
php artisan make:migration create_point_of_interest_route_table
php artisan make:migration create_news_tag_table
php artisan make:migration create_route_route_type_table
php artisan make:migration create_activity_route_table
php artisan make:migration create_route_season_table

# 3. Ejecutar migraciones
php artisan migrate

# 4. Crear seeders
php artisan make:seeder CatalogSeeder
php artisan make:seeder UserSeeder

# 5. Ejecutar seeders
php artisan db:seed

# 6. Crear modelos (sin migraciones, ya las creamos)
php artisan make:model RouteType
php artisan make:model Activity
php artisan make:model Season
php artisan make:model Tag
php artisan make:model Resource
php artisan make:model Route
php artisan make:model PointOfInterest
php artisan make:model News
php artisan make:model Page
php artisan make:model Faq

# 7. Verificar todo
php artisan migrate:status
php artisan tinker
# En tinker:
# User::count()
# Route::count()
# exit
```

---

## 📝 Resumen de Archivos a Crear/Modificar

### Migraciones (20 archivos):
1. `add_role_and_active_to_users_table.php`
2. `create_route_types_table.php`
3. `create_activities_table.php`
4. `create_seasons_table.php`
5. `create_tags_table.php`
6. `create_resources_table.php`
7. `create_routes_table.php` ⭐ (con elevation_positive/negative)
8. `create_points_of_interest_table.php`
9. `create_news_table.php`
10. `create_pages_table.php`
11. `create_faqs_table.php`
12-20. Tablas pivot (9 archivos)

### Seeders (3 archivos):
1. `CatalogSeeder.php`
2. `UserSeeder.php`
3. `DatabaseSeeder.php` (modificar)

### Modelos (11 archivos):
1. `User.php` (modificar)
2. `RouteType.php`
3. `Activity.php`
4. `Season.php`
5. `Tag.php`
6. `Resource.php`
7. `Route.php`
8. `PointOfInterest.php`
9. `News.php`
10. `Page.php`
11. `Faq.php`

**Total:** 34 archivos a crear/modificar

---

## 🎯 Próximo Paso

Una vez completada la implementación de la base de datos y modelos, el siguiente paso será:

**Crear Recursos de Filament** para cada modelo, lo cual permitirá administrar el contenido desde el panel de administración.

Documentación: [IMPLEMENTACION_FILAMENT.md](IMPLEMENTACION_FILAMENT.md) (próximo documento)

---

**Última actualización:** 28 de Enero, 2026
