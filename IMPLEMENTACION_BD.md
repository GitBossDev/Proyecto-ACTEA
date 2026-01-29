# Plan de Implementación - Base de Datos ACTEA
## Migración desde SQL a Laravel

**Fecha:** 28 de Enero, 2026  
**Base de Datos:** actea  
**Proyecto:** Turismo Alto Campo

---

## 📋 Resumen del Plan

Este documento detalla todos los pasos necesarios para implementar el esquema de base de datos validado en Laravel usando migraciones, modelos Eloquent y seeders.

### Estructura a Implementar:
- ✅ **11 Tablas principales** (users, resources, routes, points_of_interest, news, pages, faqs, route_types, activities, seasons, tags)
- ✅ **10 Tablas pivot** (relaciones muchos a muchos)
- ✅ **Cambio reciente:** Columnas `elevation_positive` y `elevation_negative` en tabla `routes`

---

## 🎯 Paso 1: Verificar Configuración de Base de Datos

### 1.1 Verificar archivo `.env`

Tu archivo `.env` ya está configurado:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=actea
DB_USERNAME=adminactea
DB_PASSWORD=Usuario@1
```

### 1.2 Crear la base de datos (si no existe)

**Opción A - Desde MySQL CLI:**
```bash
mysql -u adminactea -p
```
```sql
CREATE DATABASE IF NOT EXISTS actea CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;
```

**Opción B - Desde phpMyAdmin/Laragon:**
1. Abrir phpMyAdmin
2. Crear nueva base de datos: `actea`
3. Cotejamiento: `utf8mb4_unicode_ci`

### 1.3 Verificar conexión Laravel

```bash
php artisan config:clear
php artisan migrate:status
```

Si hay error de conexión, verificar credenciales en `.env`.

---

## 🏗️ Paso 2: Crear Migraciones en Orden de Dependencias

Las migraciones deben crearse en un orden específico para respetar las relaciones de claves foráneas.

### 2.1 Modificar Tabla Users (ya existe)

Laravel ya tiene una migración de `users`, pero debemos agregar campos adicionales.

**Comando:**
```bash
php artisan make:migration add_role_and_active_to_users_table --table=users
```

**Archivo:** `database/migrations/YYYY_MM_DD_XXXXXX_add_role_and_active_to_users_table.php`

**Contenido:**
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'creator'])
                ->default('creator')
                ->after('password');
            $table->boolean('is_active')
                ->default(true)
                ->after('role');
            
            // Índices
            $table->index('role');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropIndex(['is_active']);
            $table->dropColumn(['role', 'is_active']);
        });
    }
};
```

---

### 2.2 Tablas de Catálogo (sin dependencias)

#### A. Tabla `route_types`

**Comando:**
```bash
php artisan make:migration create_route_types_table
```

**Contenido:**
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('route_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique()->comment('circular, linear');
            $table->string('label', 100)->comment('Etiqueta en español');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('route_types');
    }
};
```

#### B. Tabla `activities`

**Comando:**
```bash
php artisan make:migration create_activities_table
```

**Contenido:**
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique()->comment('hiking, biking');
            $table->string('label', 100)->comment('Etiqueta en español');
            $table->string('icon', 100)->nullable()->comment('Nombre del icono');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
```

#### C. Tabla `seasons`

**Comando:**
```bash
php artisan make:migration create_seasons_table
```

**Contenido:**
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seasons', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique()->comment('spring, summer, autumn, winter');
            $table->string('label', 100)->comment('Etiqueta en español');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seasons');
    }
};
```

#### D. Tabla `tags`

**Comando:**
```bash
php artisan make:migration create_tags_table
```

**Contenido:**
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 100)->unique();
            $table->timestamps();
            
            $table->index('slug');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tags');
    }
};
```

---

### 2.3 Tabla `resources` (depende de users)

**Comando:**
```bash
php artisan make:migration create_resources_table
```

**Contenido:**
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resources', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['image', 'video', 'audio', 'gpx', 'pdf']);
            $table->string('path', 500)->comment('Ruta en storage');
            $table->string('filename', 255);
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('size')->nullable()->comment('Tamaño en bytes');
            $table->text('description')->nullable();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();
            
            // Índices
            $table->index('type');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resources');
    }
};
```

---

### 2.4 Tablas de Contenido Principal

#### A. Tabla `routes` (⭐ con cambio reciente)

**Comando:**
```bash
php artisan make:migration create_routes_table
```

**Contenido:**
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('routes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->string('slug', 255)->unique();
            $table->longText('description');
            $table->decimal('distance_km', 5, 2)->comment('Distancia en kilómetros');
            $table->decimal('duration_hours', 3, 1)->comment('Duración en horas');
            $table->enum('difficulty', ['fácil', 'media', 'difícil']);
            $table->unsignedInteger('elevation_positive')->comment('Desnivel positivo en metros');
            $table->unsignedInteger('elevation_negative')->comment('Desnivel negativo en metros');
            $table->unsignedInteger('max_altitude')->comment('Altitud máxima en metros');
            $table->unsignedInteger('min_altitude')->comment('Altitud mínima en metros');
            $table->enum('status', ['borrador', 'pendiente', 'publicado'])->default('borrador');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();
            
            // Índices
            $table->index('slug');
            $table->index('status');
            $table->index('difficulty');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('routes');
    }
};
```

#### B. Tabla `points_of_interest`

**Comando:**
```bash
php artisan make:migration create_points_of_interest_table
```

**Contenido:**
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('points_of_interest', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->string('slug', 255)->unique();
            $table->longText('description');
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->enum('status', ['borrador', 'pendiente', 'publicado'])->default('borrador');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();
            
            // Índices
            $table->index('slug');
            $table->index('status');
            $table->index(['latitude', 'longitude']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('points_of_interest');
    }
};
```

#### C. Tabla `news`

**Comando:**
```bash
php artisan make:migration create_news_table
```

**Contenido:**
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->string('slug', 255)->unique();
            $table->longText('content');
            $table->timestamp('published_at')->nullable();
            $table->enum('status', ['borrador', 'pendiente', 'publicado'])->default('borrador');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();
            
            // Índices
            $table->index('slug');
            $table->index('status');
            $table->index('published_at');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news');
    }
};
```

#### D. Tabla `pages`

**Comando:**
```bash
php artisan make:migration create_pages_table
```

**Contenido:**
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->enum('type', [
                'quienes_somos',
                'servicios_locales',
                'otras_actividades',
                'contacto',
                'privacidad',
                'legal'
            ])->unique();
            $table->string('title', 255);
            $table->string('slug', 255)->unique();
            $table->longText('content');
            $table->enum('status', ['borrador', 'pendiente', 'publicado'])->default('borrador');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();
            
            // Índices
            $table->index('type');
            $table->index('slug');
            $table->index('status');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
```

#### E. Tabla `faqs`

**Comando:**
```bash
php artisan make:migration create_faqs_table
```

**Contenido:**
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question', 500);
            $table->text('answer');
            $table->string('category', 100);
            $table->unsignedInteger('category_order')->default(0);
            $table->unsignedInteger('question_order')->default(0);
            $table->enum('status', ['borrador', 'pendiente', 'publicado'])->default('borrador');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();
            
            // Índices
            $table->index(['category', 'category_order']);
            $table->index('status');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
    }
};
```

---

### 2.5 Tablas Pivot (Relaciones Muchos a Muchos)

#### A. `resource_route`

**Comando:**
```bash
php artisan make:migration create_resource_route_table
```

**Contenido:**
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resource_route', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resource_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['hero', 'thumbnail', 'gpx', 'pdf', 'gallery']);
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();
            
            // Índices
            $table->index('route_id');
            $table->index('resource_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resource_route');
    }
};
```

#### B. `news_resource`

**Comando:**
```bash
php artisan make:migration create_news_resource_table
```

**Contenido:**
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_resource', function (Blueprint $table) {
            $table->id();
            $table->foreignId('news_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resource_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['main', 'thumbnail', 'attachment']);
            $table->timestamps();
            
            // Índices
            $table->index('news_id');
            $table->index('resource_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_resource');
    }
};
```

#### C. `point_of_interest_resource`

**Comando:**
```bash
php artisan make:migration create_point_of_interest_resource_table
```

**Contenido:**
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('point_of_interest_resource', function (Blueprint $table) {
            $table->id();
            $table->foreignId('point_of_interest_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resource_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('order')->default(0);
            $table->timestamps();
            
            // Índices
            $table->index('point_of_interest_id', 'poi_resource_poi_id_index');
            $table->index('resource_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('point_of_interest_resource');
    }
};
```

#### D. `page_resource`

**Comando:**
```bash
php artisan make:migration create_page_resource_table
```

**Contenido:**
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_resource', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained()->cascadeOnDelete();
            $table->foreignId('resource_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            
            // Índices
            $table->index('page_id');
            $table->index('resource_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_resource');
    }
};
```

#### E. `point_of_interest_route`

**Comando:**
```bash
php artisan make:migration create_point_of_interest_route_table
```

**Contenido:**
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('point_of_interest_route', function (Blueprint $table) {
            $table->foreignId('route_id')->constrained()->cascadeOnDelete();
            $table->foreignId('point_of_interest_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('order')->comment('Orden en la secuencia de la ruta');
            $table->timestamps();
            
            // Clave primaria compuesta
            $table->primary(['route_id', 'point_of_interest_id'], 'poi_route_primary');
            
            // Índices
            $table->index('route_id');
            $table->index('point_of_interest_id', 'poi_route_poi_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('point_of_interest_route');
    }
};
```

#### F. `news_tag`

**Comando:**
```bash
php artisan make:migration create_news_tag_table
```

**Contenido:**
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_tag', function (Blueprint $table) {
            $table->foreignId('news_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            
            // Clave primaria compuesta
            $table->primary(['news_id', 'tag_id']);
            
            // Índices
            $table->index('news_id');
            $table->index('tag_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_tag');
    }
};
```

#### G. `route_route_type`

**Comando:**
```bash
php artisan make:migration create_route_route_type_table
```

**Contenido:**
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('route_route_type', function (Blueprint $table) {
            $table->foreignId('route_id')->constrained()->cascadeOnDelete();
            $table->foreignId('route_type_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            
            // Clave primaria compuesta
            $table->primary(['route_id', 'route_type_id'], 'route_type_primary');
            
            // Índices
            $table->index('route_id');
            $table->index('route_type_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('route_route_type');
    }
};
```

#### H. `activity_route`

**Comando:**
```bash
php artisan make:migration create_activity_route_table
```

**Contenido:**
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_route', function (Blueprint $table) {
            $table->foreignId('route_id')->constrained()->cascadeOnDelete();
            $table->foreignId('activity_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            
            // Clave primaria compuesta
            $table->primary(['route_id', 'activity_id']);
            
            // Índices
            $table->index('route_id');
            $table->index('activity_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_route');
    }
};
```

#### I. `route_season`

**Comando:**
```bash
php artisan make:migration create_route_season_table
```

**Contenido:**
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('route_season', function (Blueprint $table) {
            $table->foreignId('route_id')->constrained()->cascadeOnDelete();
            $table->foreignId('season_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            
            // Clave primaria compuesta
            $table->primary(['route_id', 'season_id']);
            
            // Índices
            $table->index('route_id');
            $table->index('season_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('route_season');
    }
};
```

---

## ⚡ Paso 3: Ejecutar Todas las Migraciones

Una vez creadas todas las migraciones, ejecutar:

```bash
# Limpiar caché de configuración
php artisan config:clear

# Ver estado de migraciones
php artisan migrate:status

# Ejecutar migraciones
php artisan migrate

# Si hay algún error y necesitas empezar de nuevo
php artisan migrate:fresh
```

---

## 📦 Paso 4: Crear Seeders

Los seeders poblarán la base de datos con datos iniciales.

### 4.1 Seeder de Catálogos

**Comando:**
```bash
php artisan make:seeder CatalogSeeder
```

**Contenido:**
```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        // Route Types
        DB::table('route_types')->insert([
            ['name' => 'circular', 'label' => 'Circular', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'linear', 'label' => 'Linear', 'created_at' => now(), 'updated_at' => now()],
        ]);

        // Activities
        DB::table('activities')->insert([
            ['name' => 'hiking', 'label' => 'Senderismo', 'icon' => 'heroicon-o-map', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'biking', 'label' => 'Bicicleta', 'icon' => 'heroicon-o-truck', 'created_at' => now(), 'updated_at' => now()],
        ]);

        // Seasons
        DB::table('seasons')->insert([
            ['name' => 'spring', 'label' => 'Primavera', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'summer', 'label' => 'Verano', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'autumn', 'label' => 'Otoño', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'winter', 'label' => 'Invierno', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
```

### 4.2 Seeder de Usuarios

**Comando:**
```bash
php artisan make:seeder UserSeeder
```

**Contenido:**
```php
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Usuario Administrador
        User::create([
            'name' => 'Administrador',
            'email' => 'admin@actea.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        // Usuario Editor
        User::create([
            'name' => 'Editor de Prueba',
            'email' => 'editor@actea.com',
            'password' => Hash::make('password'),
            'role' => 'creator',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }
}
```

### 4.3 Actualizar DatabaseSeeder

**Archivo:** `database/seeders/DatabaseSeeder.php`

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CatalogSeeder::class,
            UserSeeder::class,
        ]);
    }
}
```

### 4.4 Ejecutar Seeders

```bash
# Ejecutar todos los seeders
php artisan db:seed

# O ejecutar uno específico
php artisan db:seed --class=CatalogSeeder

# O migrar y poblar en un comando
php artisan migrate:fresh --seed
```

---

## 🏛️ Paso 5: Crear Modelos Eloquent

Continuará en la siguiente página...

---

**Última actualización:** 28 de Enero, 2026
