# 🚀 Guía de Despliegue en Coolify

Esta guía explica cómo desplegar el proyecto ACTEA en Coolify.

---

## 📋 Prerequisitos

- Cuenta en Coolify con servidor configurado
- Repositorio Git vinculado a Coolify
- Dominio configurado (opcional)

---

## 🏗️ Arquitectura del Despliegue

```
┌──────────────────────────────────────────┐
│          COOLIFY SERVER                  │
│                                          │
│  ┌────────────────────────────────────┐  │
│  │  Container: actea_app              │  │
│  │  - Laravel 12 + Filament           │  │
│  │  - PHP 8.2 + Nginx                 │  │
│  │  - Puerto: 8000 → 80               │  │
│  └────────────────────────────────────┘  │
│               ↓                          │
│  ┌────────────────────────────────────┐  │
│  │  Container: actea_db (MySQL 8.0)   │  │
│  │  - Base de datos persistente       │  │
│  └────────────────────────────────────┘  │
│               ↓                          │
│  ┌────────────────────────────────────┐  │
│  │  Container: actea_minio            │  │
│  │  - Almacenamiento S3-compatible    │  │
│  │  - Puerto: 9000 (API), 9001 (UI)   │  │
│  └────────────────────────────────────┘  │
│               ↓                          │
│  ┌────────────────────────────────────┐  │
│  │  Container: actea_libretranslate   │  │
│  │  - Traducción es ↔ en              │  │
│  │  - Puerto: 5000                    │  │
│  └────────────────────────────────────┘  │
└──────────────────────────────────────────┘
```

---

## 📦 Archivos de Configuración Creados

✅ **Dockerfile** - Construye la imagen de Laravel con:
- Multi-stage build (optimizado para producción)
- Composer install automático
- NPM build automático
- PHP 8.2-FPM + Nginx
- Supervisor para gestionar procesos

✅ **.dockerignore** - Optimiza el build excluyendo archivos innecesarios

✅ **docker-compose.yml** - Define todos los servicios:
- Laravel app
- MySQL 8.0
- MinIO
- LibreTranslate

✅ **docker/entrypoint.sh** - Script de inicialización:
- Espera a que MySQL esté disponible
- Ejecuta migraciones automáticamente (si AUTO_MIGRATE=true)
- Cachea configuración
- Crea storage link

✅ **docker/nginx/** - Configuración de Nginx optimizada

✅ **docker/supervisor/** - Gestiona PHP-FPM, Nginx y Queue Workers

✅ **.env.coolify.example** - Variables de entorno para producción

---

## 🔧 Pasos de Configuración en Coolify

### 1. Crear Nuevo Proyecto en Coolify

1. Accede a tu panel de Coolify
2. Click en **"New Resource"** → **"Docker Compose"**
3. Selecciona tu repositorio Git
4. Rama: `main` (o la rama que vayas a usar)

### 2. Configurar Variables de Entorno

En la sección **"Environment Variables"** de Coolify, agrega:

```bash
# ==========================================
# APLICACIÓN
# ==========================================
APP_NAME=ACTEA
APP_ENV=production
APP_KEY=base64:TU_CLAVE_GENERADA_AQUI
APP_DEBUG=false
APP_URL=https://tudominio.com

# ==========================================
# BASE DE DATOS (Coolify puede auto-generar)
# ==========================================
DB_DATABASE=actea
DB_USERNAME=actea_user
DB_PASSWORD=TU_PASSWORD_SEGURO_AQUI
DB_ROOT_PASSWORD=ROOT_PASSWORD_SEGURO_AQUI

# ==========================================
# DESPLIEGUE
# ==========================================
AUTO_MIGRATE=true
APP_PORT=8000
```

### 3. Generar APP_KEY

**Localmente (antes de pushear):**

```bash
php artisan key:generate
```

Copia el valor de `APP_KEY` desde tu `.env` local y pégalo en Coolify.

**O remotamente (después del primer despliegue):**

```bash
# Acceder al container
docker exec -it actea_app sh

# Generar key
php artisan key:generate --show

# Copiar el valor y agregarlo en variables de entorno de Coolify
```

### 4. Configurar Dominio (Opcional)

Si tienes un dominio personalizado:

1. En Coolify: **"Domains"** → Agregar tu dominio
2. Coolify configurará automáticamente SSL con Let's Encrypt
3. Actualizar `APP_URL` en variables de entorno

### 5. Configurar Puertos Expuestos

Coolify debería detectar automáticamente el puerto 8000 del `docker-compose.yml`.

Si necesitas exponer MinIO Console:
- Puerto 9001 para interfaz web de MinIO

### 6. Configurar Health Checks

Coolify puede monitorear la salud de tu aplicación:

- **Path:** `/api/news` (endpoint público)
- **Expected Status:** 200
- **Interval:** 30s

---

## 🚀 Proceso de Despliegue

### Despliegue Automático

Una vez configurado, Coolify desplegará automáticamente cuando:

1. Haces `git push` a la rama configurada
2. Click manual en **"Deploy"** desde el panel

### Proceso de Build

1. **Coolify clona el repositorio**
2. **Docker build:**
   - Stage 1: Instala dependencias de Composer
   - Stage 2: Compila assets con npm run build
   - Stage 3: Crea imagen final con PHP + Nginx
3. **Docker Compose up:**
   - Inicia MySQL
   - Inicia MinIO + LibreTranslate
   - Inicia aplicación Laravel
4. **Entrypoint script:**
   - Espera a MySQL
   - Ejecuta migraciones (si AUTO_MIGRATE=true)
   - Cachea configuración
   - Inicia servicios

### Tiempo Estimado de Build

- **Primera vez:** 5-10 minutos
- **Siguientes (con cache):** 2-4 minutos

---

## 🔍 Verificación Post-Despliegue

### 1. Verificar Servicios Activos

Desde Coolify, revisa que todos los containers estén "Running":

- ✅ actea_app
- ✅ actea_db
- ✅ actea_minio
- ✅ actea_libretranslate

### 2. Probar Endpoints

```bash
# Health check general
curl https://tudominio.com/api/news

# Debería retornar JSON con noticias
```

### 3. Acceder al Panel Admin

```
https://tudominio.com/admin
```

### 4. Crear Usuario Admin

Si es la primera vez:

```bash
# Acceder al container
docker exec -it actea_app sh

# Crear usuario
php artisan user:create \
  --name="Admin" \
  --email="admin@tudominio.com" \
  --password="TuPassword123" \
  --role=admin
```

### 5. Verificar MinIO

Acceder a MinIO Console:

```
http://tu-ip-servidor:9001
```

**Credenciales:**
- Usuario: `actea_admin`
- Password: `ActeaSecure2026!`

**⚠️ IMPORTANTE:** Cambiar estas credenciales en producción.

---

## 🐛 Troubleshooting

### Container no inicia

**Ver logs:**

```bash
docker logs actea_app
docker logs actea_db
```

Desde Coolify: **"Logs"** tab

### Error: "No application encryption key"

```bash
docker exec -it actea_app sh
php artisan key:generate
```

Copiar la key generada y agregarla en variables de entorno de Coolify.

### Error de Permisos en Storage

```bash
docker exec -it actea_app sh
chmod -R 775 storage bootstrap/cache
chown -R actea:actea storage bootstrap/cache
```

### Base de Datos no conecta

Verificar variables de entorno:
- `DB_HOST=db` (nombre del servicio en docker-compose)
- `DB_PORT=3306`
- Credenciales correctas

### MinIO no guarda archivos

Verificar:
- `AWS_ENDPOINT=http://minio:9000` (usar nombre del servicio)
- Credenciales correctas
- Bucket "actea" existe (se crea automáticamente)

### Migraciones no se ejecutan

Verificar `AUTO_MIGRATE=true` en variables de entorno.

Ejecutar manualmente:

```bash
docker exec -it actea_app sh
php artisan migrate --force
```

---

## 🔐 Seguridad en Producción

### ⚠️ CRÍTICO: Cambiar Antes de Producción

1. **MinIO Credentials:**
   ```bash
   AWS_ACCESS_KEY_ID=TU_ACCESS_KEY
   AWS_SECRET_ACCESS_KEY=TU_SECRET_KEY_MUY_SEGURO
   ```

2. **Database Passwords:**
   ```bash
   DB_PASSWORD=password_muy_seguro_aqui
   DB_ROOT_PASSWORD=root_password_diferente
   ```

3. **APP_KEY:**
   ```bash
   php artisan key:generate
   ```

### Recomendaciones

- ✅ Usar HTTPS (Coolify lo configura automáticamente)
- ✅ Firewall: Solo exponer puertos 80/443
- ✅ Backups automáticos de MySQL (Coolify puede configurarlos)
- ✅ Monitoring activo (Coolify tiene métricas integradas)
- ✅ Revisar logs regularmente

---

## 📊 Monitoring y Mantenimiento

### Logs en Tiempo Real

**Desde Coolify:**
- Tab "Logs" → Ver logs en tiempo real

**Desde SSH:**
```bash
docker logs -f actea_app
docker logs -f actea_db
```

### Acceder a la Aplicación

```bash
docker exec -it actea_app sh
cd /var/www/html
php artisan tinker
```

### Ejecutar Comandos Artisan

```bash
docker exec -it actea_app php artisan cache:clear
docker exec -it actea_app php artisan config:cache
docker exec -it actea_app php artisan migrate
```

### Ver Estado de Servicios

```bash
docker-compose ps
```

### Reiniciar Servicios

**Desde Coolify:** Click en "Restart"

**Desde SSH:**
```bash
docker-compose restart app
```

---

## 🔄 Actualización de la Aplicación

### Proceso Normal

1. **Hacer cambios en código**
2. **Commit y push a Git**
3. **Coolify detecta el cambio y redespliega automáticamente**

### Despliegue Manual

Desde Coolify: Click en **"Deploy"**

### Rollback

Si algo falla:

1. En Coolify: **"Deployments"** → Seleccionar despliegue anterior
2. Click en **"Redeploy"**

---

## 📝 Checklist de Despliegue

- [ ] Repositorio Git conectado a Coolify
- [ ] Variables de entorno configuradas
- [ ] APP_KEY generada
- [ ] Dominio configurado (opcional)
- [ ] SSL activado (automático con Coolify)
- [ ] Primera build completada exitosamente
- [ ] Todos los containers corriendo
- [ ] Migraciones ejecutadas
- [ ] Usuario admin creado
- [ ] Panel admin accesible
- [ ] API funcionando correctamente
- [ ] MinIO accesible y bucket creado
- [ ] LibreTranslate respondiendo
- [ ] Credenciales de producción cambiadas
- [ ] Backups configurados

---

## 🆘 Soporte

**Documentación del Proyecto:**
- [SETUP_GUIDE.md](SETUP_GUIDE.md) - Instalación local
- [PROJECT_DOCUMENTATION.md](PROJECT_DOCUMENTATION.md) - Arquitectura

**Coolify Docs:**
- https://coolify.io/docs

---

**Última actualización:** 31 de Enero, 2026
