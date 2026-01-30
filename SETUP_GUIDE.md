# 🚀 Guía de Instalación y Configuración - ACTEA

**Proyecto:** Sistema de Gestión de Noticias ACTEA  
**Stack:** Laravel 12 + Filament 3 + MinIO + LibreTranslate  
**Fecha:** Enero 2026

---

## 📋 Tabla de Contenidos

1. [Requisitos del Sistema](#requisitos-del-sistema)
2. [Instalación de Entorno Local](#instalación-de-entorno-local)
3. [Configuración del Proyecto](#configuración-del-proyecto)
4. [Servicios Docker](#servicios-docker)
5. [Base de Datos](#base-de-datos)
6. [Comandos Artisan Personalizados](#comandos-artisan-personalizados)
7. [Comandos de Referencia Rápida](#comandos-de-referencia-rápida)
8. [Solución de Problemas](#solución-de-problemas)

---

## 1. Requisitos del Sistema

### Software Necesario

| Software | Versión Mínima | Propósito |
|----------|----------------|-----------|
| PHP | 8.2+ | Backend |
| Composer | 2.x | Gestor de dependencias PHP |
| Node.js | 18+ | Frontend assets |
| MySQL | 8.0+ | Base de datos |
| Docker Desktop | Latest | MinIO y LibreTranslate |
| Git | Latest | Control de versiones |

### Extensiones PHP Requeridas

```
- BCMath
- Ctype
- Fileinfo
- JSON
- Mbstring
- OpenSSL
- PDO
- Tokenizer
- XML
- GD (para procesamiento de imágenes)
```

---

## 2. Instalación de Entorno Local

### Opción A: Laragon (Windows - Recomendado)

**Paso 1: Descargar e Instalar Laragon**

1. Descargar desde: https://laragon.org/download/
2. Instalar en `C:\laragon`
3. Iniciar Laragon y verificar que Apache y MySQL estén corriendo

**Paso 2: Configurar PHP 8.2**

1. Descargar PHP 8.2 desde: https://windows.php.net/download/
2. Extraer en `C:\laragon\bin\php\php-8.2.x`
3. En Laragon: Menu → PHP → Version → php-8.2.x
4. Reiniciar servicios

**Paso 3: Verificar Extensiones**

Editar `C:\laragon\bin\php\php-8.2.x\php.ini`:

```ini
extension=gd
extension=intl
extension=mbstring
extension=pdo_mysql
extension=fileinfo
```

**Paso 4: Configurar MySQL**

- Usuario: `root`
- Password: (vacío por defecto)
- Puerto: `3306`

### Opción B: XAMPP (Windows/Mac/Linux)

**Instalación:**

1. Descargar desde: https://www.apachefriends.org/
2. Instalar en ubicación deseada
3. Iniciar Apache y MySQL
4. Configurar PHP 8.2 similar a Laragon

### Opción C: Docker (Cualquier OS)

**Usar Laravel Sail:**

```bash
# En el directorio del proyecto
./vendor/bin/sail up -d
```

---

## 3. Configuración del Proyecto

### Paso 1: Clonar el Repositorio

```bash
cd c:\laragon\www\ProyectoACTEA
git clone [URL_DEL_REPOSITORIO] actea
cd actea
```

### Paso 2: Instalar Dependencias

```bash
# Dependencias PHP
composer install

# Dependencias Node.js
npm install
```

### Paso 3: Configurar Variables de Entorno

```bash
# Copiar archivo de ejemplo
cp .env.example .env

# Generar clave de aplicación
php artisan key:generate
```

**Editar `.env`:**

```env
# Aplicación
APP_NAME="ACTEA"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

# Base de Datos
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=actea
DB_USERNAME=adminactea
DB_PASSWORD=Usuario@1

# MinIO (Storage)
AWS_ACCESS_KEY_ID=actea_admin
AWS_SECRET_ACCESS_KEY=ActeaSecure2026!
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=actea
AWS_ENDPOINT=http://localhost:9000
AWS_USE_PATH_STYLE_ENDPOINT=true

# LibreTranslate
LIBRETRANSLATE_URL=http://localhost:5000
LIBRETRANSLATE_API_KEY=null
```

### Paso 4: Crear Base de Datos

**Método 1: MySQL CLI**

```bash
mysql -u root -p
```

```sql
CREATE DATABASE actea CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'adminactea'@'localhost' IDENTIFIED BY 'Usuario@1';
GRANT ALL PRIVILEGES ON actea.* TO 'adminactea'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

**Método 2: phpMyAdmin**

1. Abrir: http://localhost/phpmyadmin
2. Nueva base de datos: `actea`
3. Cotejamiento: `utf8mb4_unicode_ci`

### Paso 5: Ejecutar Migraciones

```bash
# Ejecutar todas las migraciones
php artisan migrate

# O si necesitas reiniciar (¡CUIDADO! Borra todos los datos)
php artisan migrate:fresh
```

### Paso 6: Crear Enlace de Storage

```bash
php artisan storage:link
```

---

## 4. Servicios Docker

### MinIO (Almacenamiento de Archivos)

**Configuración con Docker Compose:**

Crear `docker-compose.yml` en la raíz del proyecto:

```yaml
version: '3.8'

services:
  minio:
    image: minio/minio:latest
    container_name: actea_minio
    ports:
      - "9000:9000"  # API
      - "9001:9001"  # Console
    environment:
      MINIO_ROOT_USER: actea_admin
      MINIO_ROOT_PASSWORD: ActeaSecure2026!
    volumes:
      - minio_data:/data
    command: server /data --console-address ":9001"
    restart: unless-stopped

  libretranslate:
    image: libretranslate/libretranslate:latest
    container_name: actea_translate
    ports:
      - "5000:5000"
    environment:
      LT_LOAD_ONLY: "es,en"
    restart: unless-stopped

volumes:
  minio_data:
    driver: local
```

**Iniciar Servicios:**

```bash
# Iniciar todos los servicios
docker-compose up -d

# Ver logs
docker-compose logs -f

# Detener servicios
docker-compose down
```

**Verificar MinIO:**

1. Consola: http://localhost:9001
2. Login: `actea_admin` / `ActeaSecure2026!`
3. Crear bucket: `actea`

**Configurar Bucket MinIO:**

```bash
php artisan minio:setup
```

**Verificar LibreTranslate:**

```bash
curl http://localhost:5000/languages
```

### Comandos Docker Útiles

```bash
# Ver contenedores corriendo
docker ps

# Reiniciar un servicio
docker-compose restart minio

# Ver logs de un servicio
docker-compose logs -f libretranslate

# Eliminar todo y empezar de cero
docker-compose down -v
docker-compose up -d
```

---

## 5. Base de Datos

### Estructura de Tablas Principales

```
users (usuarios del sistema)
news (noticias)
resources (archivos: imágenes, PDFs, GPX)
news_resource (pivot: noticias ↔ recursos)
pages (páginas estáticas)
faqs (preguntas frecuentes)
routes (rutas de senderismo)
points_of_interest (puntos de interés)
tags (etiquetas para categorizar)
```

### Comandos de Migración

```bash
# Ejecutar migraciones pendientes
php artisan migrate

# Ver estado de migraciones
php artisan migrate:status

# Rollback última migración
php artisan migrate:rollback

# Rollback todas las migraciones
php artisan migrate:reset

# Refrescar BD (¡ELIMINA TODOS LOS DATOS!)
php artisan migrate:fresh

# Refrescar con seeders
php artisan migrate:fresh --seed
```

### Backup y Restore

**Backup:**

```bash
# Usando mysqldump
mysqldump -u adminactea -p actea > backup_actea_$(date +%Y%m%d).sql
```

**Restore:**

```bash
mysql -u adminactea -p actea < backup_actea_20260130.sql
```

---

## 6. Comandos Artisan Personalizados

### Crear Usuario Administrador

```bash
# Modo interactivo
php artisan user:create

# Con parámetros
php artisan user:create \
    --name="Admin ACTEA" \
    --email="admin@actea.local" \
    --password="Usuario@123" \
    --role=admin
```

**Opciones:**
- `--name`: Nombre completo
- `--email`: Email (único)
- `--password`: Mínimo 8 caracteres
- `--role`: `admin` o `editor`

### Configurar Bucket MinIO

```bash
php artisan minio:setup
```

Este comando:
- Verifica conexión a MinIO
- Crea bucket si no existe
- Aplica política de lectura pública

---

## 7. Comandos de Referencia Rápida

### Servidor de Desarrollo

```bash
# Iniciar servidor Laravel
php artisan serve

# Con puerto específico
php artisan serve --port=8080

# Con host específico
php artisan serve --host=0.0.0.0
```

### Assets Frontend

```bash
# Desarrollo (watch mode)
npm run dev

# Build para producción
npm run build
```

### Limpieza de Caché

```bash
# Limpiar todo el caché
php artisan optimize:clear

# O individual
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

### Ver Rutas

```bash
# Todas las rutas
php artisan route:list

# Solo rutas web
php artisan route:list --path=web

# Solo rutas de API
php artisan route:list --path=api

# Solo rutas de admin
php artisan route:list --path=admin
```

### Filament

```bash
# Crear recurso completo
php artisan make:filament-resource NombreModelo --generate

# Publicar assets de Filament
php artisan filament:assets

# Optimizar Filament
php artisan filament:optimize
```

### Base de Datos

```bash
# Abrir Tinker (REPL)
php artisan tinker

# Ejemplos en Tinker:
>>> User::all()
>>> News::published()->count()
>>> DB::table('news')->count()
```

### Git

```bash
# Ver estado
git status

# Ver ramas
git branch

# Cambiar de rama
git checkout nombre-rama

# Crear nueva rama
git checkout -b nueva-rama

# Hacer commit
git add .
git commit -m "feat: descripción del cambio"

# Push a remoto
git push origin nombre-rama
```

---

## 8. Solución de Problemas

### Error: "Class not found"

```bash
composer dump-autoload
php artisan optimize:clear
```

### Error: "Permission denied" (storage/logs)

**Windows (Laragon):**

```powershell
icacls storage /grant Users:F /t
icacls bootstrap/cache /grant Users:F /t
```

**Linux/Mac:**

```bash
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

### Error: "SQLSTATE[HY000] [2002] Connection refused"

1. Verificar que MySQL esté corriendo
2. Verificar credenciales en `.env`
3. Probar conexión:

```bash
mysql -u adminactea -p actea
```

### Error: MinIO no conecta

1. Verificar Docker:

```bash
docker ps
```

2. Reiniciar contenedor:

```bash
docker-compose restart minio
```

3. Verificar URL en `.env`:

```env
AWS_ENDPOINT=http://localhost:9000
```

### Error: "Vite manifest not found"

```bash
npm install
npm run build
```

### Error: Imágenes no cargan en admin

1. Verificar MinIO esté corriendo
2. Ejecutar:

```bash
php artisan minio:setup
```

3. Verificar bucket en http://localhost:9001

### Rutas de API no funcionan

Verificar que `routes/api.php` esté registrado en `bootstrap/app.php`:

```php
->withRouting(
    web: __DIR__.'/../routes/web.php',
    api: __DIR__.'/../routes/api.php', // ← Debe estar presente
    commands: __DIR__.'/../routes/console.php',
)
```

---

## 🚀 Inicio Rápido (Resumen)

**Para desarrollo diario:**

```bash
# 1. Iniciar Docker
docker-compose up -d

# 2. Iniciar servidor Laravel
php artisan serve

# 3. (Opcional) Watch assets
npm run dev

# 4. Acceder:
# - Admin: http://localhost:8000/admin
# - API: http://localhost:8000/api/news
# - MinIO Console: http://localhost:9001
```

**Detener todo:**

```bash
# Ctrl+C en terminal de Laravel
docker-compose down
```

---

## 📦 Comandos de Producción

```bash
# Instalar dependencias sin dev
composer install --no-dev --optimize-autoloader

# Optimizar Laravel
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Build frontend
npm run build
```

---

## 🔒 Seguridad

### Credenciales por Defecto

**Cambiar en producción:**

```env
# MinIO
AWS_ACCESS_KEY_ID=nuevo_usuario_seguro
AWS_SECRET_ACCESS_KEY=password_muy_largo_y_complejo

# Base de Datos
DB_USERNAME=nuevo_usuario
DB_PASSWORD=password_complejo

# Usuario Admin
# Crear con password seguro después del deploy
```

### Checklist Pre-Producción

- [ ] Cambiar `APP_ENV=production`
- [ ] `APP_DEBUG=false`
- [ ] Cambiar todas las contraseñas por defecto
- [ ] Configurar HTTPS
- [ ] Configurar CORS apropiadamente
- [ ] Ejecutar `php artisan config:cache`
- [ ] Configurar backups automáticos
- [ ] Configurar logs externos (Sentry, etc.)

---

## 📞 Soporte y Contacto

- **Documentación Completa:** Ver `PROJECT_DOCUMENTATION.md`
- **Convenciones de Código:** Ver `CONVENTIONS.md`
- **Issues:** Reportar en el repositorio de Git

---

**Última actualización:** 30 de Enero, 2026  
**Versión:** 1.0.0
