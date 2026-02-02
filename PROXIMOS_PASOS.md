# 🎯 Próximos Pasos - Upload Error 500

## 📊 Lo que Descubrimos

Del análisis de los logs:

### ✅ Frontend (Navegador):
- Livewire carga perfectamente
- Archivo se selecciona correctamente
- XHR se envía a `/livewire/upload-file`
- **Respuesta: 500 Internal Server Error**

### ❌ Backend (Servidor):
- **El request NO aparece en los logs de PHP**
- Solo aparecen requests a `/livewire/update`
- **Conclusión: El error ocurre en Nginx, ANTES de llegar a PHP**

---

## 🔧 Cambios Aplicados

He implementado las siguientes mejoras:

### 1. **Nginx - Buffers Aumentados** ([docker/nginx/default.conf](docker/nginx/default.conf))
```nginx
client_body_buffer_size 20M;
fastcgi_request_buffering off;
fastcgi_max_temp_file_size 20M;
```

### 2. **PHP-FPM - Configuración Personalizada** ([docker/php-fpm/www.conf](docker/php-fpm/www.conf))
- Error logging habilitado
- Catch workers output
- Request timeout de 900s
- Logs en `storage/logs/php-fpm-errors.log`

### 3. **Debug Mejorado** ([debug_bootstrap.php](debug_bootstrap.php))
- Captura específica del endpoint `/livewire/upload-file`
- Loggea configuración PHP cuando se intenta el upload
- Captura primeros 1000 bytes del input raw

### 4. **Comando de Verificación** ([app/Console/Commands/CheckUploadConfig.php](app/Console/Commands/CheckUploadConfig.php))
```bash
php artisan upload:check
```

---

## 📝 Pasos a Seguir

### Paso 1: Commit y Deploy

```bash
git add .
git commit -m "fix: aumentar buffers nginx y debug upload endpoint"
git push origin main
```

Espera a que Coolify despliegue.

---

### Paso 2: Ejecutar Comando de Verificación

Una vez desplegado, ejecuta en Coolify:

```bash
php artisan upload:check
```

**Copia y envía toda la salida.**

---

### Paso 3: Copiar Script de Logs y Ejecutar

```bash
# Copiar el script al contenedor
chmod +x check-nginx-logs.sh

# Ejecutar
sh check-nginx-logs.sh
```

**IMPORTANTE:** Ejecuta esto DESPUÉS de intentar subir un archivo.

**Necesito ver:**
- ✅ Logs de Nginx error.log
- ✅ Logs de PHP-FPM error log
- ✅ Access log filtrado por "upload-file"

---

### Paso 4: Intentar Upload y Ver Nuevo Log

Con los cambios aplicados:

1. Accede a: `https://proyectoactea.com/admin/news/create`
2. Intenta subir una imagen
3. Ve al log de Coolify

**Ahora deberías ver:**
```
[timestamp] DEBUG: REQUEST INICIADO | {...}
[timestamp] DEBUG: 🔥 UPLOAD-FILE ENDPOINT ALCANZADO | {...}
[timestamp] DEBUG: 🔥 UPLOAD INPUT RAW | {...}
```

Si aparece esto, significa que PHP SÍ está recibiendo el request y podemos investigar más.

Si NO aparece, confirma que es un problema de Nginx.

---

## 🔍 Qué Buscar en los Logs de Nginx

Cuando ejecutes `check-nginx-logs.sh`, busca errores como:

### Error de Buffer:
```
upstream sent too big header while reading response header from upstream
client intended to send too large body
```

**Solución:** Ya aumentamos los buffers, debería estar resuelto.

### Error de Timeout:
```
upstream timed out
```

**Solución:** Ya aumentamos timeouts a 900s, debería estar resuelto.

### Error de Conexión:
```
connect() failed
upstream prematurely closed connection
```

**Solución:** Indica problema con PHP-FPM, necesitamos ver logs de PHP-FPM.

### Error de Permisos:
```
permission denied
```

**Solución:** Verificar permisos del directorio temporal.

---

## 🎯 Posibles Problemas y Soluciones

### Problema 1: Error en Logs de Nginx - "client body buffer"

**Causa:** Request body es demasiado grande para los buffers.

**Solución:** Ya aplicada en este commit (aumentamos buffers).

---

### Problema 2: Error en PHP-FPM - "request terminated"

**Causa:** PHP-FPM crashea al procesar el request.

**Logs a revisar:**
```bash
tail -100 /var/www/html/storage/logs/php-fpm-errors.log
```

**Soluciones posibles:**
- Aumentar `pm.max_children` en PHP-FPM
- Verificar memoria disponible en el contenedor
- Revisar si hay límites de cgroups en Docker

---

### Problema 3: Request NO llega a PHP (no aparece en logs)

**Causa:** Nginx rechaza el request ANTES de enviarlo a PHP-FPM.

**Verificar:**
1. Access log de Nginx: ¿Aparece el request?
2. Error log de Nginx: ¿Hay mensaje de error?

**Solución:** Depende del error específico en Nginx error log.

---

### Problema 4: Límites de Docker/Coolify

**Causa:** Coolify o Docker tienen límites de recursos.

**Verificar en Coolify:**
- Memory limit del contenedor
- CPU limits
- Disk space

---

## 📊 Información que Necesito

Para continuar el diagnóstico, necesito:

### 1. Salida de `php artisan upload:check`
```bash
php artisan upload:check
```

### 2. Logs de Nginx
```bash
sh check-nginx-logs.sh
```
**Ejecutar DESPUÉS de intentar un upload.**

### 3. Nuevo Log de Coolify
Con los cambios aplicados, intenta el upload y copia el log completo.

### 4. Recursos del Contenedor
En Coolify, verifica:
- Memory usage
- CPU usage
- Disk space

---

## ✅ Checklist

Antes de reportar resultados:

- [ ] Desplegado en Coolify sin errores
- [ ] Ejecutado `php artisan upload:check`
- [ ] Intentado upload (con error)
- [ ] Ejecutado `check-nginx-logs.sh` DESPUÉS del upload
- [ ] Copiado log completo de Coolify
- [ ] Verificado recursos del contenedor

---

## 🎯 Siguiente Diagnóstico

Con esta información podremos identificar **exactamente** dónde falla:

- Si aparece el log "🔥 UPLOAD-FILE ENDPOINT ALCANZADO" → Problema en Laravel/Livewire
- Si NO aparece → Problema en Nginx/PHP-FPM
- Logs de Nginx dirán exactamente qué está fallando

---

**Fecha:** 1 de Febrero, 2026  
**Estado:** Buffers aumentados, debug mejorado - Esperando logs de Nginx
