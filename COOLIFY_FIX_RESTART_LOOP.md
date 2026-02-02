# Solución: Loop Infinito de Reinicios en Coolify

## Problema Identificado

### 🔴 **543 Reinicios del Contenedor**

**Causas encontradas:**

1. **`minio_setup` ejecutándose en bucle infinito**
   - El servicio no tenía `restart: "no"`
   - Cada vez que terminaba exitosamente, Docker lo reiniciaba
   - Esto causaba reintentos constantes de creación del bucket

2. **Dependencias bloqueantes con `condition: service_healthy`**
   - El contenedor `app` esperaba que MinIO y MySQL estuvieran "healthy"
   - Si alguno fallaba el healthcheck, `app` nunca iniciaba
   - Causaba timeouts y reinicios continuos

---

## ✅ Correcciones Aplicadas

### 1. **Agregado `restart: "no"` a `minio_setup`**
```yaml
minio_setup:
  restart: "no"  # Solo ejecutar una vez
```

### 2. **Cambiado dependencias de `service_healthy` a `service_started`**
```yaml
app:
  depends_on:
    mysql:
      condition: service_started  # No esperar healthy
    minio:
      condition: service_started  # No esperar healthy
```

### 3. **Agregado delay de 5 segundos en `minio_setup`**
```yaml
entrypoint: >
  /bin/sh -c "
  sleep 5;  # Dar tiempo a MinIO para iniciar
  mc alias set myminio ...
  "
```

---

## 📋 Instrucciones para Coolify v4.0.0 beta

### Paso 1: Desplegar Correcciones

```bash
git add docker-compose.yml
git commit -m "fix: corregir loop infinito de reinicios

- Agregar restart: no a minio_setup
- Cambiar dependencias a service_started
- Agregar delay de 5s antes de configurar MinIO"
git push origin main
```

### Paso 2: Limpiar Estado Corrupto en Coolify

**En Coolify UI:**

1. Ve a **Application → Actions**
2. Click en **Stop** (detener completamente)
3. Espera 10 segundos
4. Click en **Deploy** (redesplegar desde cero)

**O por comandos SSH:**

```bash
# Conectar al servidor
ssh usuario@94.143.142.74

# Detener todos los contenedores del proyecto
cd /ruta/al/proyecto
docker compose down

# Limpiar contenedores huérfanos
docker compose down --remove-orphans

# Limpiar volúmenes si es necesario (CUIDADO: borra datos)
# docker compose down -v

# Iniciar de nuevo
docker compose up -d
```

### Paso 3: Verificar Estado de Servicios

```bash
# Ver contenedores corriendo
docker ps | grep actea

# Deberías ver:
# - actea_app (running)
# - actea_mysql (running)
# - actea_minio (running)
# - actea_minio_setup (exited 0) ← DEBE estar "exited", no "restarting"

# Ver logs de app
docker logs -f actea_app --tail 100

# Ver logs de minio_setup (debe terminar exitosamente)
docker logs actea_minio_setup
```

### Paso 4: Verificar Endpoints

Una vez que los servicios estén estables (sin reinicios por 2-3 minutos):

1. **Página principal:** https://proyectoactea.com
   - Debe cargar sin "bad gateway"
   
2. **Admin panel:** https://proyectoactea.com/admin/login
   - Debe mostrar formulario de login
   - CSS debe cargar correctamente

3. **Health endpoint:** https://proyectoactea.com/up
   - Debe retornar "200 OK"

---

## 🔍 Diagnóstico Adicional

### Si el problema persiste después del deploy:

#### 1. **Ver logs en tiempo real de todos los servicios:**

```bash
docker compose logs -f
```

#### 2. **Verificar que MinIO esté respondiendo:**

```bash
# Dentro del servidor
curl -I http://localhost:9000/minio/health/live

# Debería retornar: HTTP/1.1 200 OK
```

#### 3. **Verificar que MySQL esté respondiendo:**

```bash
docker exec actea_mysql mysqladmin ping -h localhost -u root -p<PASSWORD>

# Debería retornar: mysqld is alive
```

#### 4. **Verificar logs de Laravel (stderr):**

Los logs de Laravel ahora van a stderr, visibles en Coolify:

- Ve a **Coolify → Application → Logs → app**
- Busca errores después de:
  ```
  ✅ Aplicación lista. Iniciando servicios...
  Los logs de Laravel aparecerán aquí (stderr)
  ```

#### 5. **Verificar estado de Supervisor dentro del contenedor:**

```bash
docker exec actea_app supervisorctl status

# Deberías ver:
# nginx                   RUNNING   pid X, uptime 0:XX:XX
# php-fpm                 RUNNING   pid Y, uptime 0:XX:XX
# laravel-queue_00        RUNNING   pid Z, uptime 0:XX:XX
```

---

## 🚨 Problemas Comunes Post-Deploy

### Problema: "Bad Gateway" después de deploy

**Causa:** Nginx o PHP-FPM no están corriendo dentro del contenedor.

**Solución:**
```bash
docker exec actea_app supervisorctl restart all
```

### Problema: "Connection refused" a MinIO

**Causa:** MinIO no está accesible desde el contenedor app.

**Verificar:**
```bash
docker exec actea_app nc -zv minio 9000

# Debe retornar: Connection to minio 9000 port [tcp/*] succeeded!
```

**Solución:** Verificar que MinIO esté en la misma red Docker:
```bash
docker network inspect actea_network
```

### Problema: Uploads de imágenes fallan

**Causa:** MinIO no tiene el bucket creado o permisos incorrectos.

**Verificar:**
```bash
docker logs actea_minio_setup

# Debe mostrar:
# MinIO setup completado
```

**Recrear bucket manualmente:**
```bash
docker exec actea_minio mc mb /data/actea --ignore-existing
docker exec actea_minio mc anonymous set download /data/actea
```

---

## 📊 Métricas de Éxito

Después de aplicar las correcciones, deberías ver:

- ✅ **0 reinicios** en Coolify después de 5 minutos
- ✅ **Estado: Running** (verde) en Coolify
- ✅ **Páginas accesibles** sin "bad gateway"
- ✅ **minio_setup** en estado "Exited (0)" - NO "Restarting"
- ✅ **Logs de app** mostrando solo logs normales de Laravel, sin loops

---

## 🔄 Rollback (Si algo falla)

Si después del deploy hay problemas:

```bash
# Volver a la versión anterior
git revert HEAD
git push origin main

# O forzar versión específica
git checkout <commit-hash-anterior>
git push -f origin main
```

---

## 📝 Checklist Post-Implementación

- [ ] Deploy exitoso en Coolify
- [ ] Contenedores sin reinicios por 5 minutos
- [ ] `minio_setup` en estado "Exited (0)"
- [ ] Página principal carga correctamente
- [ ] Admin panel accesible
- [ ] Login funciona
- [ ] Sin errores en logs de Laravel
- [ ] Sin "bad gateway" errors

---

**Fecha de corrección:** 2 de Febrero, 2026  
**Versión Coolify:** 4.0.0 beta .462
