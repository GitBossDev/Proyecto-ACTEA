# Documentación Backend - Proyecto ACTEA

## 📚 Documentación Complementaria

- **[Próximos Pasos](PROXIMOS_PASOS.md)** - Guía rápida de inicio después de la instalación
- **[Instalación de Filament](INSTALL_FILAMENT.md)** - Guía detallada de instalación de Filament
- **[Estructura de Filament](ESTRUCTURA_FILAMENT.md)** - Descripción de archivos y directorios creados
- **[Ejemplos Prácticos](EJEMPLOS_FILAMENT.md)** - Ejemplos de código y casos de uso

---

## Índice
1. [Información General](#información-general)
2. [Configuración del Proyecto](#configuración-del-proyecto)
3. [Filament - Panel de Administración](#filament---panel-de-administración)
4. [Scripts de Despliegue](#scripts-de-despliegue)
5. [Estructura del Proyecto](#estructura-del-proyecto)
6. [Guía de Desarrollo](#guía-de-desarrollo)

---

## Información General

**Proyecto:** ACTEA Backend  
**Framework:** Laravel 12.x  
**PHP Version:** 8.2+  
**Panel Admin:** Filament 3.2  
**Fecha de Actualización:** 27 de Enero, 2026

---

## Configuración del Proyecto

### Requisitos Previos
- PHP >= 8.2
- Composer
- MySQL/PostgreSQL/SQLite
- Node.js y npm (para assets)

### Instalación Inicial

```bash
# Clonar el repositorio
git clone [URL_DEL_REPOSITORIO]
cd actea

# Instalar dependencias de PHP
composer install

# Copiar archivo de configuración
cp .env.example .env

# Configurar la base de datos en .env
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=actea
# DB_USERNAME=root
# DB_PASSWORD=

# Generar clave de aplicación
php artisan key:generate

# Ejecutar migraciones
php artisan migrate

# Crear enlace simbólico para almacenamiento
php artisan storage:link
```

### Instalación Rápida con Script

```bash
composer setup
```

---

## Filament - Panel de Administración

### Instalación de Filament

Filament ya está incluido en el `composer.json`. Para instalar:

```bash
# Instalar dependencias
composer update

# Instalar Filament
php artisan filament:install --panels

# Publicar archivos de configuración (opcional)
php artisan vendor:publish --tag=filament-config
```

### Configuración Inicial

1. **Crear Usuario Administrador:**

```bash
php artisan make:filament-user
```

Te pedirá:
- Nombre
- Email
- Contraseña

2. **Acceder al Panel:**

```
URL: http://tu-dominio.com/admin
```

### Crear Recursos (CRUD)

Para crear un nuevo recurso administrable:

```bash
# Crear un recurso completo (Modelo + Migración + Resource)
php artisan make:filament-resource NombreModelo --generate

# Solo crear el recurso Filament para un modelo existente
php artisan make:filament-resource NombreModelo

# Crear un recurso con vista simple (sin tabla)
php artisan make:filament-resource NombreModelo --simple

# Crear un recurso con vista modal
php artisan make:filament-resource NombreModelo --view
```

### Ejemplo: Crear un Recurso de Productos

```bash
php artisan make:filament-resource Product --generate
```

Esto creará:
- `app/Models/Product.php`
- `database/migrations/xxxx_create_products_table.php`
- `app/Filament/Resources/ProductResource.php`
- `app/Filament/Resources/ProductResource/Pages/`

### Personalizar Recursos Filament

Editar el archivo `app/Filament/Resources/TuRecurso.php`:

```php
use Filament\Forms;
use Filament\Tables;

public static function form(Form $form): Form
{
    return $form
        ->schema([
            Forms\Components\TextInput::make('name')
                ->required()
                ->maxLength(255),
            Forms\Components\Textarea::make('description')
                ->rows(3),
            Forms\Components\TextInput::make('price')
                ->numeric()
                ->prefix('$'),
            Forms\Components\Toggle::make('is_active')
                ->default(true),
        ]);
}

public static function table(Table $table): Table
{
    return $table
        ->columns([
            Tables\Columns\TextColumn::make('name')
                ->searchable()
                ->sortable(),
            Tables\Columns\TextColumn::make('price')
                ->money('usd')
                ->sortable(),
            Tables\Columns\IconColumn::make('is_active')
                ->boolean(),
        ])
        ->filters([
            Tables\Filters\TernaryFilter::make('is_active')
                ->label('Estado'),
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
```

### Widgets y Dashboard

Crear widgets personalizados:

```bash
# Widget de estadísticas
php artisan make:filament-widget StatsOverview --stats

# Widget de gráfico
php artisan make:filament-widget SalesChart --chart

# Widget de tabla
php artisan make:filament-widget LatestOrders --table
```

Registrar widgets en el Dashboard:
```php
// app/Filament/Pages/Dashboard.php
protected function getHeaderWidgets(): array
{
    return [
        StatsOverview::class,
        SalesChart::class,
    ];
}
```

### Páginas Personalizadas

Crear páginas adicionales:

```bash
php artisan make:filament-page Settings
```

### Roles y Permisos

Para implementar roles con Filament Shield:

```bash
composer require bezhansalleh/filament-shield

php artisan vendor:publish --tag=filament-shield-config

php artisan shield:install
```

---

## Scripts de Despliegue

### Scripts Disponibles

#### 1. **Setup Inicial** (`composer setup`)
Ejecuta la configuración inicial del proyecto:
- Instala dependencias de Composer
- Copia `.env.example` a `.env` si no existe
- Genera la clave de aplicación
- Ejecuta migraciones
- Instala dependencias de npm
- Compila assets

```bash
composer setup
```

#### 2. **Despliegue de Prueba** (`composer deploy:test`)
Preparación segura para entornos de prueba:
- Instala dependencias sin interacción
- Ejecuta migraciones sin preguntar
- Cachea configuración, rutas y vistas
- Crea enlace simbólico de storage

```bash
composer deploy:test
```

#### 3. **Despliegue a Producción** (`composer setup:production`)
Optimización para producción:
- Instala solo dependencias necesarias (sin dev)
- Optimiza autoloader
- Cachea configuración, rutas y vistas
- Cachea iconos de Filament

```bash
composer setup:production
```

#### 4. **Rollback de Despliegue** (`composer deploy:rollback`)
Limpia cachés en caso de problemas:
- Limpia caché de configuración
- Limpia caché de rutas
- Limpia caché de vistas
- Limpia caché general

```bash
composer deploy:rollback
```

#### 5. **Desarrollo Local** (`composer dev`)
Inicia todos los servicios necesarios para desarrollo:
- Servidor PHP
- Cola de trabajos
- Logs en tiempo real
- Vite para hot reload

```bash
composer dev
```

#### 6. **Tests** (`composer test`)
Ejecuta la suite de tests:
```bash
composer test
```

### Flujo de Despliegue Recomendado

**Entorno de Prueba:**
```bash
git pull origin main
composer deploy:test
# Verificar que todo funciona correctamente
```

**Entorno de Producción:**
```bash
git pull origin main
composer setup:production
php artisan migrate --force
php artisan queue:restart
```

**En caso de problemas:**
```bash
composer deploy:rollback
```

---

## Estructura del Proyecto

```
actea/
├── app/
│   ├── Console/              # Comandos personalizados
│   ├── Filament/            # Recursos de Filament
│   │   ├── Resources/       # Recursos CRUD
│   │   ├── Pages/          # Páginas personalizadas
│   │   └── Widgets/        # Widgets del dashboard
│   ├── Http/
│   │   ├── Controllers/    # Controladores
│   │   └── Middleware/     # Middleware
│   ├── Models/             # Modelos Eloquent
│   └── Providers/          # Service Providers
├── config/                 # Archivos de configuración
├── database/
│   ├── factories/         # Factories para testing
│   ├── migrations/        # Migraciones de BD
│   └── seeders/          # Seeders
├── public/               # Archivos públicos
├── resources/
│   ├── css/             # Estilos
│   ├── js/              # JavaScript
│   └── views/           # Vistas Blade
├── routes/
│   ├── api.php          # Rutas API
│   ├── console.php      # Rutas de consola
│   └── web.php          # Rutas web
├── storage/             # Archivos generados
├── tests/              # Tests automatizados
├── .env                # Variables de entorno
├── composer.json       # Dependencias PHP
└── artisan            # CLI de Laravel
```

---

## Guía de Desarrollo

### Convenciones de Código

1. **Nombres de Modelos:** Singular, PascalCase (`Product`, `OrderItem`)
2. **Nombres de Tablas:** Plural, snake_case (`products`, `order_items`)
3. **Nombres de Controladores:** PascalCase + Controller (`ProductController`)
4. **Nombres de Métodos:** camelCase (`getActiveProducts`)
5. **Nombres de Variables:** camelCase (`$activeUsers`)

### Crear Nuevas Funcionalidades

#### 1. Crear un Modelo con Migración

```bash
php artisan make:model NombreModelo -m
```

#### 2. Crear un Controlador

```bash
php artisan make:controller NombreController --resource
```

#### 3. Crear un Recurso Filament

```bash
php artisan make:filament-resource NombreModelo
```

#### 4. Crear Middleware

```bash
php artisan make:middleware NombreMiddleware
```

#### 5. Crear Seeder

```bash
php artisan make:seeder NombreSeeder
```

### Testing

```bash
# Ejecutar todos los tests
php artisan test

# Ejecutar tests específicos
php artisan test --filter=NombreTest

# Ejecutar tests con cobertura
php artisan test --coverage
```

### Comandos Útiles de Artisan

```bash
# Limpiar cachés
php artisan optimize:clear

# Crear enlace simbólico de storage
php artisan storage:link

# Ver rutas
php artisan route:list

# Ver rutas de Filament
php artisan route:list | grep admin

# Crear backup de BD (requiere paquete adicional)
php artisan backup:run

# Limpiar archivos viejos
php artisan cache:clear
php artisan view:clear
php artisan config:clear
```

### Mantenimiento de Base de Datos

```bash
# Crear nueva migración
php artisan make:migration nombre_descriptivo

# Ejecutar migraciones
php artisan migrate

# Rollback última migración
php artisan migrate:rollback

# Refrescar BD (CUIDADO: Elimina todos los datos)
php artisan migrate:fresh

# Refrescar BD con seeders
php artisan migrate:fresh --seed
```

### Optimización

```bash
# Cachear configuración
php artisan config:cache

# Cachear rutas
php artisan route:cache

# Cachear vistas
php artisan view:cache

# Optimizar autoloader
composer dump-autoload -o
```

---

## Recursos y Documentación

- **Laravel:** https://laravel.com/docs
- **Filament:** https://filamentphp.com/docs
- **Filament Components:** https://filamentphp.com/docs/3.x/forms/fields
- **Filament Tables:** https://filamentphp.com/docs/3.x/tables/columns

---

## Changelog

### [1.0.0] - 2026-01-27
- Implementación inicial de Filament 3.2
- Configuración de scripts de despliegue seguros
- Estructura base del proyecto Laravel 12
- Documentación inicial del backend

---

## Notas Importantes

1. **Seguridad:**
   - Nunca subir el archivo `.env` a git
   - Cambiar `APP_KEY` en cada entorno
   - Usar contraseñas fuertes para usuarios admin
   - Mantener dependencias actualizadas

2. **Performance:**
   - Usar cachés en producción
   - Optimizar queries N+1
   - Usar eager loading cuando sea necesario
   - Implementar Redis para caché y sesiones

3. **Respaldos:**
   - Realizar respaldos regulares de la base de datos
   - Versionar cambios importantes
   - Documentar cambios en este archivo

---

**Última actualización:** 27 de Enero, 2026
