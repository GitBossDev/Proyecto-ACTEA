# Guía de Desarrollo Local - Proyecto ACTEA

Esta guía proporciona instrucciones detalladas para configurar y ejecutar el proyecto ACTEA en un entorno de desarrollo local usando **Laragon** y **Docker Desktop**.

---

## Requisitos Previos

### Software Necesario

- **Laragon Full** (incluye Apache, PHP 8.2+, MySQL, Node.js)
  - Descargar: https://laragon.org/download/
  - Versión recomendada: Laragon Full 6.0+

- **Docker Desktop para Windows**
  - Descargar: https://www.docker.com/products/docker-desktop/
  - Versión recomendada: 4.25+
  - Habilitar WSL 2 backend

- **Git for Windows**
  - Descargar: https://git-scm.com/download/win
  - Para clonar el repositorio

- **Composer** (incluido en Laragon)
- **Node.js y npm** (incluido en Laragon)

---

## Opción 1: Desarrollo con Laragon (Sin Docker)

Esta opción es **ideal para desarrollo rápido** sin contenedores.

### 1. Clonar el Repositorio

```bash
cd C:\laragon\www\ProyectoACTEA
git clone <url-repositorio> actea
cd actea
git checkout backend-dev
```

### 2. Configurar Variables de Entorno

Copiar el archivo `.env.example` y configurarlo:

```bash
cp .env.example .env
```

Editar `.env` con los siguientes valores para desarrollo local:

```env
APP_NAME=ACTEA
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_TIMEZONE=Europe/Madrid
APP_URL=http://actea.test

# Base de datos local (Laragon MySQL)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=actea_dev
DB_USERNAME=root
DB_PASSWORD=

# Filesystem (usar local en desarrollo)
FILESYSTEM_DISK=public

# MinIO (opcional, se puede omitir en desarrollo)
AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=actea
AWS_ENDPOINT=
AWS_USE_PATH_STYLE_ENDPOINT=false

# LibreTranslate (opcional)
LIBRETRANSLATE_URL=http://localhost:5000

# Logs
LOG_CHANNEL=stack
LOG_LEVEL=debug
```

### 3. Instalar Dependencias

```bash
# Dependencias PHP
composer install

# Dependencias JavaScript
npm install
```

### 4. Generar App Key

```bash
php artisan key:generate
```

### 5. Crear Base de Datos

**Opción A: Desde HeidiSQL (incluido en Laragon)**
1. Abrir HeidiSQL
2. Conectar a `localhost` (usuario: `root`, sin contraseña)
3. Click derecho → "Create new" → "Database"
4. Nombre: `actea_dev`
5. Charset: `utf8mb4_unicode_ci`

**Opción B: Desde terminal**
```bash
# Abrir terminal de Laragon
mysql -u root -e "CREATE DATABASE actea_dev CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 6. Ejecutar Migraciones y Seeders

```bash
# Ejecutar migraciones
php artisan migrate

# Ejecutar seeders (crea usuario admin)
php artisan db:seed
```

**Credenciales del usuario admin:**
- Email: `admin@actea.com`
- Password: `Actea@2026`

### 7. Crear Enlace Simbólico de Storage

```bash
php artisan storage:link
```

### 8. Publicar Assets de Filament

```bash
php artisan filament:upgrade
```

### 9. Compilar Assets

**Para desarrollo (con hot-reload):**
```bash
npm run dev
```

**Para producción:**
```bash
npm run build
```

### 10. Iniciar Servidor de Desarrollo

**Opción A: Usar servidor de Laragon (Apache)**
1. Abrir Laragon
2. Click en "Start All"
3. Acceder a: `http://actea.test`

**Opción B: Usar servidor de Artisan**
```bash
php artisan serve
```
Acceder a: `http://localhost:8000`

### 11. Acceder a la Aplicación

- **Frontend:** `http://actea.test` (o `http://localhost:8000`)
- **Admin Panel:** `http://actea.test/admin`
- **API:** `http://actea.test/api/news`

---

## Opción 2: Desarrollo con Docker (Entorno similar a producción)

Esta opción replica el entorno de producción exactamente.

### 1. Clonar el Repositorio

```bash
cd C:\Users\<tu-usuario>\Projects
git clone <url-repositorio> actea
cd actea
git checkout backend-dev
```

### 2. Configurar Variables de Entorno

Copiar `.env.example` y configurar para Docker:

```bash
cp .env.example .env
```

Editar `.env`:

```env
APP_NAME=ACTEA
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000

# Base de datos Docker
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=actea
DB_USERNAME=actea_user
DB_PASSWORD=actea_password

# MySQL (usado por docker-compose)
MYSQL_DATABASE=actea
MYSQL_USER=actea_user
MYSQL_PASSWORD=actea_password
MYSQL_ROOT_PASSWORD=root_password

# MinIO (Docker)
AWS_ACCESS_KEY_ID=actea_admin
AWS_SECRET_ACCESS_KEY=ActeaSecure2026!
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=actea
AWS_ENDPOINT=http://minio:9000
AWS_USE_PATH_STYLE_ENDPOINT=true

# LibreTranslate (opcional)
LIBRETRANSLATE_URL=http://libretranslate:5000

# Logs
LOG_CHANNEL=stderr
LOG_LEVEL=debug
```

### 3. Iniciar Docker Desktop

1. Abrir Docker Desktop
2. Esperar a que inicie completamente (icono verde en la barra de tareas)

### 4. Construir y Levantar Contenedores

```bash
# Construir imágenes (primera vez o después de cambios en Dockerfile)
docker compose build

# Levantar todos los servicios
docker compose up -d

# Ver logs en tiempo real (opcional)
docker compose logs -f app
```

### 5. Generar App Key

```bash
docker compose exec app php artisan key:generate
```

### 6. Ejecutar Migraciones (dentro del contenedor)

```bash
# Las migraciones se ejecutan automáticamente al iniciar
# Pero puedes forzarlas manualmente:
docker compose exec app php artisan migrate:fresh --seed
```

### 7. Acceder a la Aplicación

- **Frontend:** `http://localhost:8000`
- **Admin Panel:** `http://localhost:8000/admin`
- **MinIO Console:** `http://localhost:9001` (usuario: `actea_admin`, password: `ActeaSecure2026!`)
- **API:** `http://localhost:8000/api/news`

### 8. Comandos Útiles Docker

```bash
# Ver contenedores corriendo
docker compose ps

# Ver logs de un servicio específico
docker compose logs app
docker compose logs mysql
docker compose logs minio

# Ejecutar comandos dentro del contenedor app
docker compose exec app php artisan migrate
docker compose exec app php artisan tinker
docker compose exec app composer install

# Reiniciar un servicio
docker compose restart app

# Detener todos los servicios
docker compose stop

# Detener y eliminar contenedores (mantiene volúmenes)
docker compose down

# Detener y eliminar TODO (incluyendo volúmenes - CUIDADO)
docker compose down -v

# Reconstruir contenedor después de cambios
docker compose up -d --build app
```

### 9. Acceder a la Base de Datos MySQL

**Opción A: Desde HeidiSQL**
- Host: `localhost`
- Puerto: `3306` (mapeo del contenedor)
- Usuario: `actea_user`
- Password: `actea_password`
- Base de datos: `actea`

**Opción B: Desde terminal**
```bash
docker compose exec mysql mysql -u actea_user -pactea_password actea
```

### 10. Estructura de Volúmenes Docker

Los datos persisten en volúmenes Docker:

```
actea_db_data       → Base de datos MySQL
actea_minio_data    → Archivos de MinIO
actea_storage_data  → Laravel storage/app
actea_logs_data     → Laravel storage/logs
```

**Ver volúmenes:**
```bash
docker volume ls | grep actea
```

**Eliminar volúmenes (CUIDADO - borra todos los datos):**
```bash
docker compose down -v
```

---

## Desarrollo del Backend

### Estructura del Proyecto

```
actea/
├── app/
│   ├── Filament/          # Recursos de Filament (Admin Panel)
│   │   └── Resources/
│   │       ├── NewsResource.php
│   │       ├── UserResource.php
│   │       └── ...
│   ├── Http/
│   │   └── Controllers/
│   │       └── Api/       # Controladores API REST
│   ├── Models/            # Modelos Eloquent
│   ├── Services/          # Servicios (ImageService, PdfService, etc.)
│   └── Providers/
├── config/                # Archivos de configuración
├── database/
│   ├── migrations/        # Migraciones de BD
│   └── seeders/           # Seeders
├── routes/
│   ├── api.php           # Rutas API
│   └── web.php           # Rutas web
└── docker/               # Configuración Docker
    ├── Dockerfile
    ├── entrypoint.sh
    └── nginx/
```

### Comandos Frecuentes de Desarrollo

#### Artisan (Laravel)

```bash
# Crear migración
php artisan make:migration create_example_table

# Crear modelo con migración y factory
php artisan make:model Example -mf

# Crear controlador API
php artisan make:controller Api/ExampleController --api

# Crear Resource (Filament)
php artisan make:filament-resource Example

# Limpiar caché
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Ver rutas
php artisan route:list

# Entrar a Tinker (REPL)
php artisan tinker

# Ejecutar migraciones
php artisan migrate
php artisan migrate:fresh --seed  # Resetear BD
php artisan migrate:rollback      # Revertir última migración
```

#### Composer (PHP)

```bash
# Instalar dependencias
composer install

# Actualizar dependencias
composer update

# Agregar paquete
composer require vendor/package

# Autoload (después de crear clases nuevas)
composer dump-autoload
```

#### NPM (JavaScript)

```bash
# Instalar dependencias
npm install

# Desarrollo con hot-reload
npm run dev

# Build para producción
npm run build

# Linter
npm run lint
```

### Testing

```bash
# Ejecutar todos los tests
php artisan test

# Ejecutar tests específicos
php artisan test --filter=ExampleTest

# Ejecutar con coverage
php artisan test --coverage
```

---

## Solución de Problemas Comunes

### Error: "Target class [App\...] does not exist"

**Solución:**
```bash
composer dump-autoload
php artisan config:clear
```

### Error: "SQLSTATE[HY000] [2002] Connection refused"

**Laragon:**
- Verificar que MySQL esté corriendo en Laragon
- Verificar `DB_HOST=127.0.0.1` en `.env`

**Docker:**
- Verificar que el contenedor MySQL esté corriendo: `docker compose ps`
- Verificar `DB_HOST=mysql` en `.env`

### Error: "The stream or file could not be opened"

**Solución:**
```bash
# Dar permisos a storage y bootstrap/cache
chmod -R 775 storage bootstrap/cache

# En Windows (PowerShell como Admin):
icacls storage /grant Users:F /t
icacls bootstrap/cache /grant Users:F /t
```

### Error en Uploads de Archivos (Livewire)

**Verificar:**
1. Directorio `storage/app/livewire-tmp` existe y tiene permisos 777
2. PHP tiene suficiente `upload_max_filesize` y `post_max_size`
3. Storage link está creado: `php artisan storage:link`

### MinIO no conecta (Docker)

```bash
# Verificar que MinIO esté corriendo
docker compose ps minio

# Ver logs de MinIO
docker compose logs minio

# Recrear el bucket
docker compose exec minio mc mb /data/actea --ignore-existing
docker compose exec minio mc anonymous set download /data/actea
```

### Assets de Vite no cargan

```bash
# Detener npm run dev
# Limpiar cache de Vite
rm -rf node_modules/.vite

# Reinstalar y recompilar
npm install
npm run build
```

---

## Flujo de Trabajo Recomendado

### 1. Iniciar Sesión de Desarrollo

**Opción Laragon:**
```bash
# 1. Iniciar Laragon (Start All)
# 2. Abrir terminal en proyecto
cd C:\laragon\www\ProyectoACTEA\actea
git checkout backend-dev
git pull origin backend-dev

# 3. Instalar dependencias (si hay cambios)
composer install
npm install

# 4. Iniciar compilador de assets
npm run dev

# 5. Abrir navegador
start http://actea.test/admin
```

**Opción Docker:**
```bash
# 1. Iniciar Docker Desktop
# 2. Abrir terminal en proyecto
cd C:\Users\<usuario>\Projects\actea
git checkout backend-dev
git pull origin backend-dev

# 3. Levantar contenedores
docker compose up -d

# 4. Ver logs (opcional)
docker compose logs -f app

# 5. Abrir navegador
start http://localhost:8000/admin
```

### 2. Desarrollar Nueva Funcionalidad

```bash
# 1. Crear rama desde backend-dev
git checkout -b feature/nueva-funcionalidad

# 2. Crear migración si es necesario
php artisan make:migration create_examples_table

# 3. Ejecutar migración
php artisan migrate

# 4. Crear modelo/controlador
php artisan make:model Example -mc

# 5. Desarrollar código...

# 6. Probar cambios
php artisan test

# 7. Commit y push
git add .
git commit -m "feat: agregar nueva funcionalidad"
git push origin feature/nueva-funcionalidad
```

### 3. Finalizar Sesión

**Laragon:**
- Detener `npm run dev` (Ctrl+C)
- Opcionalmente: Stop All en Laragon

**Docker:**
```bash
docker compose stop
```

---

## Base de Datos - Estructura Actual

### Tablas Principales

- **users** - Usuarios del sistema (admins)
- **news** - Noticias con soporte multiidioma
- **resources** - Archivos (imágenes, PDFs, GPX)
- **pages** - Páginas estáticas
- **routes** - Rutas turísticas
- **points_of_interest** - Puntos de interés
- **news_resource** - Pivot: noticias ↔ recursos
- **page_resource** - Pivot: páginas ↔ recursos
- **resource_route** - Pivot: rutas ↔ recursos

### Relaciones Importantes

```php
// News tiene muchos recursos
$news->resources()->attach($resourceId, ['type' => 'main_image']);

// Resource pertenece a muchas noticias
$resource->news;

// Usuario creó noticias
$user->news;
```

---

## Acceso al Admin Panel

### Credenciales por Defecto

Después de ejecutar `php artisan db:seed`:

- **Email:** `admin@actea.com`
- **Password:** `Actea@2026`

### Crear Usuario Manualmente

```bash
php artisan tinker
```

```php
$user = new App\Models\User();
$user->name = 'Admin';
$user->email = 'admin@example.com';
$user->password = Hash::make('password');
$user->role = 'admin';
$user->save();
```

---

## Recursos Adicionales

### Documentación Oficial

- **Laravel 12:** https://laravel.com/docs/12.x
- **Filament 3:** https://filamentphp.com/docs/3.x
- **Livewire 3:** https://livewire.laravel.com/docs/
- **Tailwind CSS:** https://tailwindcss.com/docs

### Archivos de Convenciones

Ver archivo `.vscode/CONVENTIONS.md` para:
- Nomenclatura (inglés en código, español en comentarios)
- Arquitectura Laravel (MVC)
- Validaciones y manejo de errores
- Estándares de Filament
- Testing

### Endpoints API Disponibles

```
GET  /api/news              → Lista de noticias (paginada)
GET  /api/news/{slug}       → Detalle de noticia
GET  /api/news/latest       → Últimas 5 noticias
```

Parámetros query:
- `lang=es|en` - Idioma (default: es)
- `per_page=10` - Items por página (max: 50)
- `page=1` - Número de página

---

## Contacto y Soporte

Para dudas sobre el desarrollo:

1. Revisar este documento
2. Revisar `.vscode/CONVENTIONS.md`
3. Consultar documentación oficial de Laravel/Filament
4. Revisar logs: `storage/logs/laravel.log`

---

**Última actualización:** 2 de Febrero, 2026
