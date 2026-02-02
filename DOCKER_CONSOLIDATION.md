# 🔧 Consolidación de Docker Compose - Resumen de Cambios

**Fecha:** 31 de Enero, 2026  
**Rama:** main (post-merge con DesarrolloBackEnd y DesarrolloFrontEnd)

---

## 📋 Cambios Realizados

### 1. Consolidación de docker-compose

**Archivos afectados:**
- ✅ `docker-compose.yml` - **Actualizado** (versión consolidada)
- ❌ `docker-compose.yaml` - **Eliminado** (versión obsoleta de main)

**Estrategia aplicada:** Priorizar configuración de backend con compatibilidad para ambas convenciones.

---

## 🔄 Diferencias Integradas

### docker-compose.yaml (Main - Eliminado)

```yaml
# Características:
- Usaba serversideup/php:8.2-fpm-nginx (imagen todo-en-uno)
- Solo tenía: web + db
- Red: appnet
- Variables: MYSQL_DATABASE, MYSQL_USER, MYSQL_PASSWORD
```

### docker-compose.yml (Backend - Base consolidada)

```yaml
# Características:
- Usa Dockerfile personalizado (multi-stage build)
- Servicios completos: app + db + minio + libretranslate
- Red: actea_network (priorizada)
- Variables: DB_DATABASE, DB_USERNAME, DB_PASSWORD + AWS_* + LIBRETRANSLATE_URL
```

---

## ✨ Mejoras Implementadas

### 1. Compatibilidad de Variables de Entorno

**Problema:** Dos convenciones diferentes para variables de base de datos.

**Solución:** Soporte para ambas convenciones usando fallbacks.

```yaml
# Antes (main):
DB_DATABASE: ${MYSQL_DATABASE}

# Antes (backend):
DB_DATABASE: "${DB_DATABASE:-actea}"

# Después (consolidado):
DB_DATABASE: "${DB_DATABASE:-${MYSQL_DATABASE:-actea}}"
```

**Resultado:** Funciona con:
- `DB_DATABASE` (convención Laravel)
- `MYSQL_DATABASE` (convención Docker estándar)
- Valor por defecto: `actea`

### 2. Variables Configurables con Fallbacks

Todas las variables ahora tienen valores por defecto:

```yaml
# Base de datos
MYSQL_DATABASE: "${MYSQL_DATABASE:-${DB_DATABASE:-actea}}"
MYSQL_USER: "${MYSQL_USER:-${DB_USERNAME:-actea_user}}"
MYSQL_PASSWORD: "${MYSQL_PASSWORD:-${DB_PASSWORD:-actea_password}}"
MYSQL_ROOT_PASSWORD: "${MYSQL_ROOT_PASSWORD:-root_password}"

# MinIO
AWS_ACCESS_KEY_ID: "${AWS_ACCESS_KEY_ID:-actea_admin}"
AWS_SECRET_ACCESS_KEY: "${AWS_SECRET_ACCESS_KEY:-ActeaSecure2026!}"
AWS_DEFAULT_REGION: "${AWS_DEFAULT_REGION:-us-east-1}"
AWS_BUCKET: "${AWS_BUCKET:-actea}"
AWS_ENDPOINT: "${AWS_ENDPOINT:-http://minio:9000}"

# LibreTranslate
LIBRETRANSLATE_URL: "${LIBRETRANSLATE_URL:-http://libretranslate:5000}"

# Puertos
APP_PORT: ${APP_PORT:-8000}
MINIO_API_PORT: ${MINIO_API_PORT:-9000}
MINIO_CONSOLE_PORT: ${MINIO_CONSOLE_PORT:-9001}

# Opciones
AUTO_MIGRATE: ${AUTO_MIGRATE:-true}
PHP_DISPLAY_ERRORS_DETAILS: ${PHP_DISPLAY_ERRORS_DETAILS:-0}
```

### 3. Volumen para Desarrollo

Agregado volumen para montar código fuente (útil en desarrollo):

```yaml
volumes:
  # Montar código fuente para desarrollo (comentar en producción)
  - ./:/var/www/html
  # Persistir storage entre reinicios
  - storage_data:/var/www/html/storage/app
  - logs_data:/var/www/html/storage/logs
```

### 4. Red Unificada

**Decisión:** Mantener `actea_network` del backend (más descriptivo que `appnet`).

Todos los servicios usan la misma red:
- ✅ app
- ✅ db
- ✅ minio
- ✅ minio_setup
- ✅ libretranslate

---

## 📄 Actualización de .env.example

### Cambios Realizados

1. **APP_NAME:** `Laravel` → `ACTEA`
2. **APP_LOCALE:** `en` → `es`
3. **APP_FAKER_LOCALE:** `en_US` → `es_ES`
4. **DB_CONNECTION:** `sqlite` → `mysql`
5. **FILESYSTEM_DISK:** `local` → `minio`

### Secciones Agregadas

#### Base de Datos - Dual Configuration

```dotenv
# Base de Datos - Desarrollo Local (Laragon/XAMPP)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=actea
DB_USERNAME=root
DB_PASSWORD=

# Base de Datos - Docker (descomentar si usas Docker)
# DB_HOST=db
# DB_DATABASE=actea
# DB_USERNAME=actea_user
# DB_PASSWORD=actea_password

# Base de Datos - Variables alternativas (compatibilidad Docker)
# MYSQL_DATABASE=actea
# MYSQL_USER=actea_user
# MYSQL_PASSWORD=actea_password
# MYSQL_ROOT_PASSWORD=root_password
```

#### MinIO Configuration

```dotenv
# MinIO (S3 Compatible) - Desarrollo Local
AWS_ACCESS_KEY_ID=actea_admin
AWS_SECRET_ACCESS_KEY=ActeaSecure2026!
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=actea
AWS_ENDPOINT=http://localhost:9000
AWS_USE_PATH_STYLE_ENDPOINT=true
AWS_URL=http://localhost:9000/actea

# MinIO - Docker (descomentar si usas Docker)
# AWS_ENDPOINT=http://minio:9000
# AWS_URL=http://localhost:9000/actea
```

#### LibreTranslate Configuration

```dotenv
# LibreTranslate - Desarrollo Local
LIBRETRANSLATE_URL=http://localhost:5000

# LibreTranslate - Docker (descomentar si usas Docker)
# LIBRETRANSLATE_URL=http://libretranslate:5000
```

#### Docker Configuration

```dotenv
# Docker - Configuración adicional
APP_PORT=8000
MINIO_API_PORT=9000
MINIO_CONSOLE_PORT=9001
AUTO_MIGRATE=false
PHP_DISPLAY_ERRORS_DETAILS=1
```

---

## 🎯 Modo de Uso

### Opción 1: Desarrollo Local (Laragon/XAMPP)

```bash
# 1. Copiar .env.example
cp .env.example .env

# 2. Usar configuración por defecto (ya configurada para local)
# DB_HOST=127.0.0.1
# AWS_ENDPOINT=http://localhost:9000
# LIBRETRANSLATE_URL=http://localhost:5000

# 3. Iniciar solo servicios auxiliares con Docker
docker-compose up -d minio libretranslate

# 4. Iniciar Laravel localmente
php artisan serve
```

### Opción 2: Todo en Docker

```bash
# 1. Copiar .env.example
cp .env.example .env

# 2. Descomentar líneas de Docker en .env:
# DB_HOST=db
# AWS_ENDPOINT=http://minio:9000
# LIBRETRANSLATE_URL=http://libretranslate:5000

# 3. Iniciar todos los servicios
docker-compose up -d

# 4. Acceder a:
# App: http://localhost:8000
# Admin: http://localhost:8000/admin
# MinIO Console: http://localhost:9001
```

### Opción 3: Producción (Coolify)

```bash
# 1. Variables se configuran en panel de Coolify
# 2. Valores por defecto ya están en docker-compose.yml
# 3. Coolify detecta y despliega automáticamente
```

---

## 🔍 Verificación

### Verificar configuración actual

```bash
# Ver servicios definidos
docker-compose config --services

# Resultado esperado:
# app
# db
# libretranslate
# minio
# minio_setup

# Ver configuración completa (con variables expandidas)
docker-compose config
```

### Probar despliegue

```bash
# Construir imágenes
docker-compose build

# Iniciar servicios
docker-compose up -d

# Ver logs
docker-compose logs -f

# Verificar estado
docker-compose ps
```

---

## ✅ Checklist de Verificación

- [x] docker-compose.yaml eliminado
- [x] docker-compose.yml consolidado y actualizado
- [x] Red actea_network aplicada a todos los servicios
- [x] Variables con fallbacks configuradas
- [x] Compatibilidad DB_* y MYSQL_* implementada
- [x] Compatibilidad AWS_* implementada
- [x] .env.example actualizado con todas las variables
- [x] Documentación clara de desarrollo local vs Docker
- [x] Valores por defecto seguros establecidos
- [x] README.md y PROJECT_DOCUMENTATION.md restaurados

---

## 📝 Próximos Pasos

1. **Commit de cambios:**
   ```bash
   git add -A
   git commit -m "fix: consolidar docker-compose con compatibilidad dual local/docker"
   ```

2. **Push a repositorio:**
   ```bash
   git push origin main
   ```

3. **Probar localmente:**
   ```bash
   docker-compose up -d
   curl http://localhost:8000/api/news
   ```

4. **Verificar en Coolify** (después del push):
   - Coolify detectará los cambios
   - Redesplegar si es necesario
   - Verificar que todos los servicios inicien correctamente

---

## 🆘 Troubleshooting

### Error: Variable no definida

**Síntoma:**
```
WARNING: The MYSQL_DATABASE variable is not set. Defaulting to a blank string.
```

**Solución:**
```bash
# Opción 1: Definir en .env
echo "MYSQL_DATABASE=actea" >> .env

# Opción 2: Usar valores por defecto (ya configurados)
# No hacer nada, docker-compose usa fallbacks
```

### Error: Puerto ya en uso

**Síntoma:**
```
Error: bind: address already in use
```

**Solución:**
```bash
# Ver qué está usando el puerto
netstat -ano | findstr :8000

# Opción 1: Cambiar puerto en .env
echo "APP_PORT=8001" >> .env

# Opción 2: Detener servicio conflictivo
# (detener Laragon/XAMPP si está corriendo)
```

---

**Última actualización:** 31 de Enero, 2026
