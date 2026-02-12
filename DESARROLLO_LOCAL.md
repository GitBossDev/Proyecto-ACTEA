# Guía de Desarrollo Local - Proyecto ACTEA

Esta guía proporciona instrucciones para configurar y ejecutar el proyecto ACTEA en entorno de desarrollo local.

---

## 📋 Stack de Desarrollo

- **PHP + MySQL**: Laragon (Apache, PHP 8.2, MySQL)
- **MinIO + LibreTranslate**: Docker (solo servicios externos)
- **Control de versiones**: Git (rama `backend-dev`)

---

## ⚙️ Requisitos Previos

- **Laragon Full 6.0+**: https://laragon.org/download/
- **Docker Desktop for Windows 4.25+**: https://www.docker.com/products/docker-desktop/  
  Necesario para **MinIO** (subida de imágenes, PDFs, GPX de rutas) y **LibreTranslate** (traducción en el panel). Sin Docker no podrás crear rutas con archivos desde el admin.
- **Git for Windows**: https://git-scm.com/download/win

---

## 🚀 Configuración Inicial (Primera Vez)

### 1. Clonar el Repositorio

```bash
cd C:\laragon\www\ProyectoACTEA
git clone <url-repositorio> actea
cd actea
git checkout backend-dev
```

### 2. Iniciar MySQL de Laragon

1. Abrir Laragon
2. Click en **"Start All"** (solo necesitas MySQL corriendo)
3. Crear base de datos en HeidiSQL:
   - Nombre: `actea`
   - Charset: `utf8mb4_unicode_ci`

**O desde terminal:**
```bash
mysql -u root -p -e "CREATE DATABASE actea CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 3. Configurar Variables de Entorno

Tu archivo `.env` debe tener:

```env
APP_NAME=ACTEA
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=actea
DB_USERNAME=root
DB_PASSWORD=Usuario@1

FILESYSTEM_DISK=public

AWS_ACCESS_KEY_ID=actea_admin
AWS_SECRET_ACCESS_KEY=ActeaSecure2026!
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=actea
AWS_ENDPOINT=http://localhost:9000
AWS_USE_PATH_STYLE_ENDPOINT=true

LIBRETRANSLATE_URL=http://localhost:5000
```

### 4. Instalar Dependencias

```bash
composer install
npm install
```

### 5. Generar Application Key

```bash
php artisan key:generate
```

### 6. Ejecutar Migraciones

```bash
php artisan migrate
```

### 7. Crear Usuario Admin

```bash
php artisan tinker
```

Luego ejecuta:
```php
use App\Models\User;
use Illuminate\Support\Facades\Hash;

User::create([
    'name' => 'Admin Actea',
    'email' => 'admin@actea.com',
    'password' => Hash::make('Actea@2026'),
    'role' => 'admin'
]);
```

Presiona `Ctrl+C` para salir de Tinker.

### 8. Crear Enlace de Storage

```bash
php artisan storage:link
```

### 9. Iniciar Contenedores Docker

```bash
docker compose -f docker-compose.dev.yml up -d
```

Verifica que estén corriendo:
```bash
docker compose -f docker-compose.dev.yml ps
```

Deberías ver:
- `actea_minio` - **Up** (puerto 9000/9001)
- `actea_libretranslate` - **Up** (puerto 5000)
- `actea_minio_setup` - **Exited (0)**

### 10. Iniciar Servidor de Desarrollo

```bash
php artisan serve
```

En otra terminal (opcional, para compilar assets):
```bash
npm run dev
```

### 11. Acceder a la Aplicación

- **Laravel Admin**: http://localhost:8000/admin
  - Email: `admin@actea.com`
  - Password: `Actea@2026`
  
- **MinIO Console**: http://localhost:9001
  - Usuario: `actea_admin`
  - Password: `ActeaSecure2026!`

### Mapa de rutas y APP_URL

La página **Mapa de Rutas** (`/rutas`) usa el módulo `resources/js/trails/map.js`: carga marcadores desde `GET /api/routes` y al hacer click en uno obtiene el detalle y la URL del GPX desde `GET /api/routes/{id}/modal`. Para que esas URLs (y las de imágenes) funcionen correctamente (y no fallen por CORS o dominio incorrecto), **`APP_URL` en `.env` debe coincidir con la URL desde la que abres la aplicación** (por ejemplo `http://localhost:8000` si usas `php artisan serve`, o `http://actea.test` si usas un virtual host). Si cambias de uno a otro, actualiza `APP_URL` y reinicia el servidor.

El layout carga **Leaflet** y el plugin **L.GPX** antes del script del mapa; la página de rutas incluye `map.js` vía Vite. No cambies el orden de carga de esos scripts en el layout.

---

## 📝 Flujo de Trabajo Diario

### Al Iniciar

```bash
# 1. Verificar que MySQL esté corriendo en Laragon
# 2. Verificar contenedores Docker
docker compose -f docker-compose.dev.yml ps

# Si están detenidos:
docker compose -f docker-compose.dev.yml up -d

# 3. Actualizar código
git pull origin backend-dev

# 4. Iniciar servidor
php artisan serve

# 5. (Opcional) Compilar assets en otra terminal
npm run dev
```

### Durante Desarrollo

```bash
# Crear nueva funcionalidad
git checkout -b feature/nombre-funcionalidad

# Crear migración
php artisan make:migration create_nueva_tabla

# Ejecutar migración
php artisan migrate

# Crear modelo/controlador/recurso
php artisan make:model NuevoModelo -mc
php artisan make:filament-resource NombreRecurso

# Limpiar caché
php artisan config:clear
php artisan cache:clear

# Ejecutar tests
php artisan test
```

### Al Finalizar

```bash
# 1. Detener npm (Ctrl+C si está corriendo)

# 2. Commit cambios
git add .
git commit -m "feat: descripción de cambios"
git push origin feature/nombre-funcionalidad

# 3. Detener servidor (Ctrl+C)

# 4. (Opcional) Detener Docker
docker compose -f docker-compose.dev.yml stop
```

---

## 🧹 Limpiar Entorno para Pruebas Desde Cero

### Resetear Base de Datos Completamente

```bash
# Opción 1: Borrar y recrear todas las tablas + seeders
php artisan migrate:fresh --seed

# Opción 2: Solo borrar y recrear tablas (sin datos)
php artisan migrate:fresh

# Opción 3: Revertir última migración
php artisan migrate:rollback

# Opción 4: Revertir TODAS las migraciones
php artisan migrate:reset

# Después de resetear, crear usuario admin manualmente:
php artisan tinker
# Luego ejecutar:
# User::create(['name' => 'Admin Actea', 'email' => 'admin@actea.com', 'password' => Hash::make('Actea@2026'), 'role' => 'admin']);
```

### Limpiar MinIO (Archivos Subidos)

```bash
# Opción 1: Eliminar solo los archivos dentro del bucket (mantener bucket vacío)
docker compose -f docker-compose.dev.yml exec minio sh -c "mc alias set myminio http://localhost:9000 actea_admin ActeaSecure2026! && mc rm --recursive --force myminio/actea/"

# Opción 2: Eliminar bucket completo y recrearlo vacío
docker compose -f docker-compose.dev.yml exec minio sh -c "mc alias set myminio http://localhost:9000 actea_admin ActeaSecure2026! && mc rb --force myminio/actea && mc mb myminio/actea && mc anonymous set download myminio/actea"

# Opción 3: Eliminar volumen de MinIO completamente (requiere reinicio)
docker compose -f docker-compose.dev.yml stop minio
docker volume rm actea_minio_data
docker compose -f docker-compose.dev.yml up -d minio
# Esperar 5 segundos y recrear bucket:
docker compose -f docker-compose.dev.yml up minio_setup

# Verificar que el bucket está vacío:
docker compose -f docker-compose.dev.yml exec minio sh -c "mc alias set myminio http://localhost:9000 actea_admin ActeaSecure2026! && mc ls myminio/actea/"
```

### Limpiar Storage Local (storage/app/public)

```bash
# Eliminar todos los archivos subidos localmente
rm -rf storage/app/public/*

# O en Windows PowerShell:
Remove-Item storage\app\public\* -Recurse -Force

# Recrear estructura de directorios si es necesario
mkdir storage\app\public
```

### Limpiar Todos los Cachés de Laravel

```bash
# Limpiar todos los cachés de una vez
php artisan optimize:clear

# O individualmente:
php artisan config:clear    # Configuración
php artisan cache:clear     # Caché de aplicación
php artisan route:clear     # Rutas
php artisan view:clear      # Vistas compiladas
php artisan event:clear     # Eventos
```

### Reset Completo (BD + MinIO + Storage + Cachés)

```bash
# Script completo para empezar desde cero:

# 1. Limpiar base de datos
php artisan migrate:fresh --seed

# 2. Crear usuario admin
php artisan tinker --execute="User::create(['name' => 'Admin Actea', 'email' => 'admin@actea.com', 'password' => Hash::make('Actea@2026'), 'role' => 'admin']);"

# 3. Limpiar MinIO
docker compose -f docker-compose.dev.yml exec minio sh -c "mc alias set myminio http://localhost:9000 actea_admin ActeaSecure2026! && mc rm --recursive --force myminio/actea/"

# 4. Limpiar storage local
Remove-Item storage\app\public\* -Recurse -Force

# 5. Limpiar cachés
php artisan optimize:clear

# 6. Recrear enlace de storage
php artisan storage:link --force

echo "✅ Entorno reseteado completamente"
```

### Verificar Estado Después del Reset

```bash
# Verificar tablas de BD
php artisan migrate:status

# Verificar usuario admin existe
php artisan tinker --execute="User::where('email', 'admin@actea.com')->first();"

# Verificar bucket MinIO
docker compose -f docker-compose.dev.yml exec minio sh -c "mc alias set myminio http://localhost:9000 actea_admin ActeaSecure2026! && mc ls myminio/actea"

# Verificar storage local
ls storage/app/public
```

---

## 🔧 Comandos Útiles

### Artisan

```bash
# Crear recursos Filament
php artisan make:filament-resource ModelName

# Ver rutas
php artisan route:list

# Consola interactiva
php artisan tinker

# Ejecutar tests
php artisan test

# Limpiar cachés
php artisan optimize:clear
php artisan config:clear
php artisan cache:clear
php artisan view:clear

# Ejecutar migraciones
php artisan migrate
php artisan migrate:fresh --seed  # CUIDADO: Borra todo
php artisan migrate:status
```

### Docker (MinIO y LibreTranslate)

```bash
# Ver estado
docker compose -f docker-compose.dev.yml ps

# Ver logs
docker compose -f docker-compose.dev.yml logs minio
docker compose -f docker-compose.dev.yml logs libretranslate

# Reiniciar servicios
docker compose -f docker-compose.dev.yml restart

# Detener servicios
docker compose -f docker-compose.dev.yml stop

# Eliminar todo (volúmenes incluidos)
docker compose -f docker-compose.dev.yml down -v
```

### Base de Datos

```bash
# Acceder a MySQL
mysql -u root -p actea

# Backup de BD
mysqldump -u root -p actea > backup_$(date +%Y%m%d).sql

# Restaurar BD
mysql -u root -p actea < backup_20260202.sql
```

### NPM

```bash
# Instalar dependencias
npm install

# Desarrollo con hot-reload
npm run dev

# Compilar para producción
npm run build
```

---

## 🚀 Despliegue a Producción

### Diferencias Desarrollo vs Producción

| Aspecto | Desarrollo | Producción |
|---------|------------|------------|
| Servidor Web | `php artisan serve` | Nginx (Docker) |
| PHP | Laragon | PHP-FPM (Docker) |
| Base de Datos | MySQL Laragon | MySQL (Docker) |
| Storage | `storage/app/public` | MinIO obligatorio |
| Assets | `npm run dev` | `npm run build` |
| Debug | Habilitado | Deshabilitado |
| HTTPS | No | Sí (Traefik) |
| Docker Compose | `docker-compose.dev.yml` | `docker-compose.yml` |

### Proceso de Deploy

```bash
# 1. Asegurarte de estar en backend-dev
git checkout backend-dev

# 2. Probar localmente
php artisan test
npm run build

# 3. Merge a main
git checkout main
git merge backend-dev

# 4. Push a GitLab (Coolify despliega automáticamente)
git push origin main
```

Coolify ejecuta automáticamente:
- `git pull origin main`
- `docker compose build`
- `docker compose up -d`
- `php artisan migrate --force`
- Cachés de configuración

### Verificar Deployment

```bash
# SSH al servidor
ssh root@94.143.142.74

# Ver logs
docker logs actea_app --tail 100

# Verificar servicios
docker ps | grep actea
docker exec actea_app supervisorctl status
```

### Rollback

```bash
git revert HEAD
git push origin main
# Coolify re-despliega automáticamente
```

---

## 🐛 Troubleshooting

### MinIO no conecta

```bash
# Verificar contenedor
docker compose -f docker-compose.dev.yml ps
docker compose -f docker-compose.dev.yml logs minio

# Reiniciar
docker compose -f docker-compose.dev.yml restart minio

# Probar acceso
curl http://localhost:9000/minio/health/live
```

### MySQL no conecta

```bash
# Verificar que MySQL esté corriendo en Laragon
# O verificar puerto
netstat -ano | findstr :3306

# Verificar conexión
mysql -u root -p actea -e "SELECT 1;"
```

### Assets no compilan

```bash
# Limpiar caché de Vite
rm -rf node_modules/.vite

# Reinstalar
npm install
npm run dev
```

### Migraciones fallan

```bash
# Ver estado
php artisan migrate:status

# Limpiar caché de configuración
php artisan config:clear

# Reintentar
php artisan migrate
```

### Error "Mix manifest not found"

```bash
# Compilar assets
npm run build
```

---

## 📚 URLs y Credenciales

### Desarrollo Local

- **App**: http://localhost:8000
- **Admin**: http://localhost:8000/admin
- **MinIO Console**: http://localhost:9001
- **LibreTranslate**: http://localhost:5000

### Producción

- **App**: https://proyectoactea.com
- **Admin**: https://proyectoactea.com/admin

### Credenciales

**Admin Panel (ambos entornos):**
- Email: `admin@actea.com`
- Password: `Actea@2026`

**MySQL Desarrollo:**
- Usuario: `root`
- Password: `Usuario@1`
- Base de datos: `actea`

**MinIO Desarrollo:**
- Usuario: `actea_admin`
- Password: `ActeaSecure2026!`

---

**Última actualización:** 2 de Febrero, 2026

### Docker: No se puede acceder a localhost:8000

**Verificaciones:**

```bash
# 1. Ver si el puerto está en uso
netstat -ano | findstr :8000

# 2. Ver logs del app
docker compose logs app --tail 100

# 3. Verificar que supervisor esté corriendo nginx y php-fpm
docker compose exec app supervisorctl status

# Debe mostrar:
# nginx         RUNNING
# php-fpm       RUNNING
# laravel-queue RUNNING

# 4. Si alguno está FATAL o STOPPED, reiniciar
docker compose restart app

# 5. Verificar nginx directamente desde dentro del contenedor
docker compose exec app curl -I http://localhost:80
```

### Docker: Estoy en C:\laragon\www pero Docker no funciona

**Problema:** Docker y Laragon no deben mezclarse.

**Solución:** Usar Docker en un directorio completamente separado:

```bash
# 1. Ir a un directorio fuera de Laragon
cd C:\Users\<tu-usuario>\Projects

# 2. Clonar proyecto de nuevo
git clone <url-repositorio> actea-docker
cd actea-docker
git checkout backend-dev

# 3. Configurar .env para Docker
copy .env.example .env
# Editar con DB_HOST=mysql

# 4. Levantar Docker
docker compose up -d
```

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
