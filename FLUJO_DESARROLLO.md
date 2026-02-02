# Flujo de Trabajo - Desarrollo vs Producción

Este documento explica claramente cómo trabajar en **desarrollo local** y cómo **desplegar a producción**.

---

## 🏠 DESARROLLO LOCAL (Tu entorno actual)

### Stack de Desarrollo

- **Laragon**: Apache + PHP 8.2 + MySQL + Código fuente
- **Docker**: Solo MinIO + LibreTranslate (servicios externos)
- **Git**: Control de versiones en rama `backend-dev`

### Configuración Inicial (Solo una vez)

#### 1. Iniciar Servicios Docker

```bash
# Ir al proyecto
cd C:\laragon\www\ProyectoACTEA\actea

# Levantar MinIO y LibreTranslate
docker compose -f docker-compose.dev.yml up -d

# Verificar que estén corriendo
docker compose -f docker-compose.dev.yml ps

# Deberías ver:
# actea_minio_dev       running
# actea_translate_dev   running
# actea_minio_setup_dev exited (0)
```

#### 2. Configurar Laragon

**Base de datos:**
```bash
# Abrir HeidiSQL (incluido en Laragon)
# Conectar a localhost (root, sin password)
# Crear base de datos:
# - Nombre: actea_dev
# - Charset: utf8mb4_unicode_ci
```

**O desde terminal de Laragon:**
```bash
mysql -u root -e "CREATE DATABASE actea_dev CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

#### 3. Configurar Variables de Entorno

```bash
# Copiar configuración de desarrollo
copy .env.development .env

# Generar app key
php artisan key:generate
```

#### 4. Instalar Dependencias

```bash
# PHP
composer install

# JavaScript
npm install
```

#### 5. Ejecutar Migraciones

```bash
php artisan migrate --seed
```

**Credenciales admin:**
- Email: `admin@actea.com`
- Password: `Actea@2026`

#### 6. Crear Enlace Storage

```bash
php artisan storage:link
```

#### 7. Compilar Assets

```bash
npm run dev
```

#### 8. Iniciar Laragon

1. Abrir Laragon
2. Click en "Start All"
3. Acceder a: `http://actea.test/admin`

---

### 📝 Flujo de Trabajo Diario

#### Al Iniciar tu Día

```bash
# 1. Actualizar código
cd C:\laragon\www\ProyectoACTEA\actea
git checkout backend-dev
git pull origin backend-dev

# 2. Verificar servicios Docker
docker compose -f docker-compose.dev.yml ps

# Si están detenidos:
docker compose -f docker-compose.dev.yml up -d

# 3. Iniciar Laragon
# Click en "Start All" en Laragon

# 4. Iniciar compilador de assets (dejar corriendo en una terminal)
npm run dev

# 5. Abrir navegador
start http://actea.test/admin
```

#### Durante Desarrollo

```bash
# Crear nueva funcionalidad
git checkout -b feature/nombre-funcionalidad

# Crear migración si es necesario
php artisan make:migration create_nueva_tabla

# Ejecutar migración
php artisan migrate

# Crear modelo/controlador
php artisan make:model NuevoModelo -mc

# ... desarrollar código ...

# Limpiar caché si es necesario
php artisan config:clear
php artisan cache:clear

# Probar cambios
php artisan test
```

#### Subir Archivos de Prueba

Durante desarrollo, los archivos se guardan en **storage local**, no en MinIO:

- **Ubicación:** `storage/app/public/`
- **Acceso:** `http://actea.test/storage/archivo.jpg`

Si quieres probar MinIO:
1. Cambiar en `.env`: `FILESYSTEM_DISK=minio`
2. Reiniciar servidor
3. Los archivos irán a `http://localhost:9000/actea/`

#### Al Finalizar tu Día

```bash
# 1. Detener npm run dev (Ctrl+C)

# 2. Commit tus cambios
git add .
git commit -m "feat: descripción de cambios"
git push origin feature/nombre-funcionalidad

# 3. Opcionalmente, detener Laragon
# Click en "Stop All" en Laragon

# 4. Opcionalmente, detener Docker
docker compose -f docker-compose.dev.yml stop
```

---

### 🔧 Comandos Útiles de Desarrollo

#### Artisan

```bash
# Crear recurso de Filament
php artisan make:filament-resource NombreRecurso

# Ver rutas
php artisan route:list

# Tinker (consola interactiva)
php artisan tinker

# Ejecutar tests
php artisan test

# Limpiar todo el caché
php artisan optimize:clear
```

#### Docker (servicios externos)

```bash
# Ver logs de MinIO
docker compose -f docker-compose.dev.yml logs minio

# Reiniciar MinIO
docker compose -f docker-compose.dev.yml restart minio

# Acceder a consola MinIO
start http://localhost:9001
# Usuario: actea_admin
# Password: ActeaSecure2026!

# Verificar traducción
curl http://localhost:5000/languages
```

#### Base de Datos

```bash
# Acceder a MySQL desde terminal
mysql -u root actea_dev

# Resetear base de datos (CUIDADO - borra todo)
php artisan migrate:fresh --seed

# Ver estado de migraciones
php artisan migrate:status

# Crear backup de BD
mysqldump -u root actea_dev > backup_$(date +%Y%m%d).sql
```

---

## 🚀 PRODUCCIÓN (Coolify/Servidor)

### Stack de Producción

- **Docker Compose completo**: Nginx + PHP-FPM + MySQL + MinIO + LibreTranslate
- **Coolify**: Orquestación y deployment automático
- **Git**: Rama `main`
- **Traefik**: Reverse proxy con HTTPS

### Diferencias Clave con Desarrollo

| Aspecto | Desarrollo | Producción |
|---------|------------|------------|
| Servidor Web | Apache (Laragon) | Nginx (Docker) |
| PHP | PHP-FPM Laragon | PHP-FPM Docker |
| Base de Datos | MySQL Laragon | MySQL Docker |
| Storage | `storage/app/public` | MinIO obligatorio |
| Logs | Archivos locales | stderr → Coolify |
| Assets | `npm run dev` | `npm run build` |
| Cache | File | Redis/Database |
| Debug | Habilitado | Deshabilitado |
| HTTPS | No | Sí (Traefik) |

### Proceso de Deployment

#### 1. Preparar Cambios para Producción

```bash
# 1. Asegurarte de estar en backend-dev
git checkout backend-dev

# 2. Probar todo localmente
php artisan test
npm run build

# 3. Actualizar main desde backend-dev
git checkout main
git merge backend-dev

# 4. Push a GitLab
git push origin main
```

#### 2. Coolify Detecta y Despliega Automáticamente

Coolify ejecuta automáticamente:

```bash
# En el servidor (Coolify lo hace automáticamente)
git pull origin main
docker compose build
docker compose up -d

# Dentro del contenedor:
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

#### 3. Verificar Deployment

```bash
# Ver logs en Coolify dashboard
# O por SSH:
ssh root@94.143.142.74
docker logs actea_app --tail 100

# Verificar servicios
docker ps | grep actea
docker exec actea_app supervisorctl status
```

#### 4. Rollback si es necesario

```bash
# En tu máquina local
git revert HEAD
git push origin main

# Coolify re-desplegará la versión anterior
```

---

## 🔄 Sincronización: Desarrollo ↔ Producción

### De Desarrollo a Producción

```bash
# Workflow normal de Git
backend-dev (desarrollo) → main (producción)
      ↓                         ↓
   Tu Laragon              Coolify Deploy
```

**Proceso:**
1. Desarrollas en `backend-dev`
2. Pruebas localmente
3. Merge a `main`
4. Push → Coolify despliega automáticamente

### De Producción a Desarrollo

Si necesitas copiar datos de producción:

```bash
# 1. Exportar BD de producción
ssh root@94.143.142.74
docker exec actea_mysql mysqldump -u actea_user -p actea > actea_prod.sql
exit

# 2. Descargar a tu máquina
scp root@94.143.142.74:actea_prod.sql C:\temp\

# 3. Importar en Laragon
mysql -u root actea_dev < C:\temp\actea_prod.sql
```

---

## 📋 Checklist Pre-Deploy a Producción

Antes de hacer merge a `main`:

- [ ] Tests pasan: `php artisan test`
- [ ] Assets compilados: `npm run build`
- [ ] No hay `dd()`, `dump()` o `console.log()` en el código
- [ ] Migraciones probadas localmente
- [ ] `.env.example` actualizado con nuevas variables
- [ ] Commit messages descriptivos
- [ ] Sin archivos temporales o de prueba

---

## 🐛 Troubleshooting

### MinIO no conecta en desarrollo

```bash
# Verificar que el contenedor esté corriendo
docker compose -f docker-compose.dev.yml ps

# Ver logs
docker compose -f docker-compose.dev.yml logs minio

# Reiniciar
docker compose -f docker-compose.dev.yml restart minio

# Probar acceso
curl http://localhost:9000/minio/health/live
```

### Laragon no inicia

- Verificar que no haya Apache/MySQL corriendo por fuera
- Cerrar Laragon y abrir como Administrador
- Revisar puertos 80, 443, 3306 no estén en uso:
  ```bash
  netstat -ano | findstr :80
  netstat -ano | findstr :3306
  ```

### Assets no se compilan

```bash
# Limpiar caché de Vite
rm -rf node_modules/.vite

# Reinstalar
npm install
npm run dev
```

### Base de datos desactualizada

```bash
# Ver estado
php artisan migrate:status

# Aplicar pendientes
php artisan migrate

# Resetear TODO (CUIDADO)
php artisan migrate:fresh --seed
```

---

## 📚 Recursos Rápidos

### URLs de Desarrollo

- **App:** http://actea.test
- **Admin:** http://actea.test/admin
- **API:** http://actea.test/api/news
- **MinIO Console:** http://localhost:9001
- **LibreTranslate:** http://localhost:5000

### URLs de Producción

- **App:** https://proyectoactea.com
- **Admin:** https://proyectoactea.com/admin
- **API:** https://proyectoactea.com/api/news

### Credenciales

**Desarrollo (Laragon MySQL):**
- Usuario: `root`
- Password: (vacío)
- Base de datos: `actea_dev`

**Desarrollo (MinIO):**
- Usuario: `actea_admin`
- Password: `ActeaSecure2026!`

**Admin Panel (ambos entornos):**
- Email: `admin@actea.com`
- Password: `Actea@2026`

---

**Última actualización:** 2 de Febrero, 2026
