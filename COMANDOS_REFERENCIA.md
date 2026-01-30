# 📋 Comandos Rápidos - Referencia Filament ACTEA

## 🚀 Inicio Rápido

```bash
# Instalación completa
composer install
php artisan key:generate
php artisan migrate
php artisan make:filament-user
php artisan serve

# Acceder: http://localhost:8000/admin
```

---

## 📦 Gestión de Dependencias

```bash
# Instalar/Actualizar Filament
composer update

# Instalar sin dev
composer install --no-dev

# Optimizar autoloader
composer dump-autoload -o
```

---

## 🎨 Crear Recursos

```bash
# Recurso completo (modelo + migración + resource)
php artisan make:filament-resource NombreModelo --generate

# Solo resource (modelo existente)
php artisan make:filament-resource NombreModelo

# Resource simple (sin tabla)
php artisan make:filament-resource NombreModelo --simple

# Con soft deletes
php artisan make:filament-resource NombreModelo --soft-deletes

# Con vista modal
php artisan make:filament-resource NombreModelo --view
```

---

## 📊 Widgets

```bash
# Widget de estadísticas
php artisan make:filament-widget StatsOverview --stats

# Widget de gráfico
php artisan make:filament-widget SalesChart --chart

# Widget de tabla
php artisan make:filament-widget LatestOrders --table

# Widget personalizado
php artisan make:filament-widget CustomWidget

# Widget de recurso específico
php artisan make:filament-widget ProductStats --resource=ProductResource
```

---

## 📄 Páginas

```bash
# Página personalizada
php artisan make:filament-page Settings

# Página en recurso
php artisan make:filament-page CustomPage --resource=ProductResource

# Página de tipo
php artisan make:filament-page Reports --type=custom
```

---

## 🔗 Relaciones

```bash
# RelationManager
php artisan make:filament-relation-manager CategoryResource products name

# Ejemplo completo
php artisan make:filament-relation-manager OrderResource items description
```

---

## 👥 Usuarios

```bash
# Crear usuario admin (interactivo)
php artisan make:filament-user

# Ver usuarios
php artisan filament:user

# Listar todos los usuarios
php artisan tinker
>>> User::all()
```

---

## 🗄️ Base de Datos

```bash
# Crear migración
php artisan make:migration create_products_table

# Ejecutar migraciones
php artisan migrate

# Ejecutar migraciones en producción
php artisan migrate --force

# Rollback
php artisan migrate:rollback

# Refrescar BD (¡CUIDADO! Borra todo)
php artisan migrate:fresh

# Refrescar con seeders
php artisan migrate:fresh --seed

# Ver estado de migraciones
php artisan migrate:status

# Seeders
php artisan make:seeder ProductSeeder
php artisan db:seed
php artisan db:seed --class=ProductSeeder
```

---

## 🧹 Limpieza de Caché

```bash
# Limpiar todo
php artisan optimize:clear

# Individual
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan event:clear

# Cachear para producción
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
php artisan icons:cache
```

---

## 🔍 Información y Debug

```bash
# Ver rutas
php artisan route:list

# Ver rutas de Filament
php artisan route:list --path=admin

# Ver rutas de API
php artisan route:list --path=api

# Ver configuración
php artisan config:show filament

# Ver logs en tiempo real
php artisan pail

# Modo mantenimiento
php artisan down
php artisan up

# Ver información de Laravel
php artisan about

# Abrir Tinker (REPL)
php artisan tinker
```

---

## 🔧 Filament Específico

```bash
# Actualizar Filament
php artisan filament:upgrade

# Publicar assets
php artisan filament:assets

# Publicar configuración
php artisan vendor:publish --tag=filament-config

# Publicar vistas
php artisan vendor:publish --tag=filament-views

# Publicar traducciones
php artisan vendor:publish --tag=filament-translations

# Optimizar Filament
php artisan filament:optimize

# Instalar nuevo panel
php artisan filament:install --panels
```

---

## 🌐 Servidor

```bash
# Servidor de desarrollo
php artisan serve

# Puerto específico
php artisan serve --port=8080

# Host específico
php artisan serve --host=0.0.0.0

# Con queue y vite
composer dev
```

---

## 📮 Colas (Queues)

```bash
# Crear Job
php artisan make:job ProcessOrder

# Worker de cola
php artisan queue:work

# Con timeout
php artisan queue:work --timeout=60

# Procesar un solo job
php artisan queue:work --once

# Ver trabajos fallidos
php artisan queue:failed

# Reintentar trabajos fallidos
php artisan queue:retry all

# Limpiar trabajos fallidos
php artisan queue:flush

# Reiniciar workers
php artisan queue:restart
```

---

## 🔒 Seguridad y Producción

```bash
# Generar clave de aplicación
php artisan key:generate

# Crear enlace simbólico de storage
php artisan storage:link

# Optimizar para producción
composer install --no-dev --optimize-autoloader
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan icons:cache

# O usar el script
composer setup:production
```

---

## 📝 Testing

```bash
# Crear test
php artisan make:test ProductTest

# Ejecutar tests
php artisan test

# Test específico
php artisan test --filter=ProductTest

# Con cobertura
php artisan test --coverage

# Test en paralelo
php artisan test --parallel
```

---

## 🎨 Assets Frontend

```bash
# Instalar npm
npm install

# Desarrollo
npm run dev

# Build producción
npm run build

# Watch
npm run watch
```

---

## 🚀 Scripts de Composer (Personalizados)

```bash
# Instalación inicial
composer setup

# Desarrollo con todos los servicios
composer dev

# Tests
composer test

# Despliegue de prueba
composer deploy:test

# Despliegue a producción
composer setup:production

# Rollback
composer deploy:rollback
```

---

## 📦 Comandos Útiles Combinados

### Iniciar proyecto nuevo

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan make:filament-user
php artisan serve
```

### Crear CRUD completo

```bash
php artisan make:filament-resource Product --generate
php artisan migrate
```

### Limpiar y cachear (producción)

```bash
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
composer dump-autoload -o
```

### Resetear proyecto (desarrollo)

```bash
php artisan migrate:fresh --seed
php artisan optimize:clear
```

---

## 🔍 Búsqueda Rápida

### ¿Necesitas...?

| Acción | Comando |
|--------|---------|
| Crear CRUD | `make:filament-resource NombreModelo --generate` |
| Crear widget | `make:filament-widget NombreWidget --stats` |
| Crear usuario | `make:filament-user` |
| Limpiar caché | `optimize:clear` |
| Ver rutas | `route:list --path=admin` |
| Migrar BD | `migrate` |
| Servidor dev | `serve` |
| Assets | `npm run dev` |
| Tests | `test` |
| Producción | `setup:production` |

---

## 💡 Tips

### Alias útiles para terminal

Agregar a tu perfil de PowerShell o Bash:

```powershell
# PowerShell (~\Documents\PowerShell\Profile.ps1)
function art { php artisan $args }
function artisan { php artisan $args }
function tinker { php artisan tinker }
function serve { php artisan serve }
function migrate { php artisan migrate }
function mfs { php artisan migrate:fresh --seed }
```

Uso:
```bash
art make:filament-resource Product --generate
serve
migrate
mfs
```

---

## 🆘 Solución Rápida de Problemas

```bash
# Error general - Limpiar todo
php artisan optimize:clear
composer dump-autoload

# Error 404 en /admin
php artisan route:clear
php artisan route:cache

# Assets no cargan
php artisan filament:assets
npm run build

# Error de permisos
# Windows:
icacls storage /grant Users:F /t
icacls bootstrap/cache /grant Users:F /t

# Error de base de datos
php artisan migrate:fresh
php artisan db:seed

# Filament no funciona
php artisan filament:upgrade
php artisan optimize:clear
```

---

**Guarda este archivo como referencia rápida!** 📌

**Última actualización:** 27 de Enero, 2026
