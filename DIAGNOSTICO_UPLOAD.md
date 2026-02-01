# Guía de Diagnóstico - Error de Upload en Producción

## 📋 Problema

Los uploads de imágenes y PDFs en la sección Noticias funcionan en local pero fallan en producción (Coolify) con error 500.

**Observación crítica del log:** No aparecen requests a `/livewire/upload-file`, solo a `/livewire/update`. Esto indica que el upload **nunca se intenta** desde el navegador.

---

## 🔍 Análisis del Problema

### Lo que sabemos:
- ✅ El backend funciona correctamente (servicios iniciados)
- ✅ Los directorios existen con permisos 777
- ✅ PHP tiene límites correctos (20M upload)
- ✅ Nginx permite uploads de 20M
- ✅ MinIO está disponible
- ❌ **El upload no se intenta desde el frontend**

### Posibles causas:
1. **JavaScript no se carga** - Los assets de Filament/Livewire no están disponibles
2. **Error de JavaScript** - Algún error silencioso impide la funcionalidad
3. **URL incorrecta** - APP_URL o ASSET_URL mal configurados
4. **CORS/CSP** - Headers bloqueando requests
5. **Problema con Livewire Wire** - Componente no se conecta correctamente

---

## 🛠️ Herramientas de Diagnóstico Implementadas

### 1. Script de Debug JavaScript (`public/js/upload-debug.js`)
Este script intercepta:
- Carga de Livewire
- Requests XHR y Fetch a endpoints de upload
- Selección de archivos en inputs
- Errores de JavaScript globales
- FormData enviado al servidor

### 2. Vista de Debug Blade (`resources/views/filament/debug-scripts.blade.php`)
Inyecta en cada página de Filament:
- Variables de configuración (APP_URL, ASSET_URL, etc.)
- Lista de scripts cargados
- Información de inputs de archivo

### 3. Página de Diagnósticos Completos (`app/Filament/Pages/SystemDiagnostics.php`)
Panel administrativo con información completa de:
- Configuración PHP
- Estado de directorios y permisos
- Conectividad con MinIO
- Variables de entorno
- Configuración de Livewire

---

## 📝 Pasos para Diagnosticar

### Paso 1: Commit y Deploy de las Herramientas

```bash
git add .
git commit -m "feat: herramientas diagnóstico upload frontend"
git push origin main
```

Espera a que Coolify despliegue los cambios.

---

### Paso 2: Acceder a la Página de Diagnósticos

1. Accede al panel de admin: `https://proyectoactea.com/admin`
2. En el menú lateral, busca el grupo **"Sistema"**
3. Haz clic en **"Diagnósticos"**
4. Revisa toda la información mostrada

**Toma capturas de pantalla de:**
- ✅ Configuración PHP
- ✅ Directorios de Storage
- ✅ Permisos
- ✅ Estado de MinIO
- ✅ Variables de Entorno
- ✅ Configuración de Livewire

---

### Paso 3: Probar Upload con Consola del Navegador Abierta

1. Abre las herramientas de desarrollo del navegador (F12)
2. Ve a la pestaña **Console**
3. Accede a: `https://proyectoactea.com/admin/news/create`
4. Intenta subir una imagen

**Observa en la consola:**
- ¿Aparece `✅ [Upload Debug] Livewire está cargado`?
- ¿Aparece `📁 [Upload Debug] Archivo seleccionado`?
- ¿Aparece `🌐 [Upload Debug] XHR iniciado` con URL de `/livewire/upload-file`?
- ¿Hay errores en rojo (❌)?

**Toma captura de toda la consola.**

---

### Paso 4: Revisar Pestaña Network

1. En las herramientas de desarrollo, ve a la pestaña **Network** (Red)
2. Filtra por `XHR` o `Fetch`
3. Intenta subir un archivo de nuevo
4. Busca requests a `/livewire/upload-file`

**Si el request aparece:**
- Haz clic en el request
- Ve a la pestaña **Headers** - verifica Status Code
- Ve a la pestaña **Response** - copia el contenido
- Ve a la pestaña **Request** - verifica FormData

**Si NO aparece:**
- Esto confirma que el problema es en el frontend, no backend

**Toma capturas.**

---

### Paso 5: Verificar Assets Cargados

En la consola del navegador debe aparecer al cargar la página:

```
🔧 [Config] APP_URL: https://proyectoactea.com
🔧 [Config] ASSET_URL: null (o la URL configurada)
🔧 [Config] Livewire asset_url: null (o la URL configurada)
🔧 [Config] Base URL actual: https://proyectoactea.com
📦 [Assets] Scripts de Filament/Livewire cargados: [lista de URLs]
📁 [Form] Inputs de archivo encontrados: 2
```

**Verifica:**
- ¿APP_URL coincide con la URL real?
- ¿Los scripts de Filament se cargan correctamente?
- ¿Se encuentran los inputs de archivo?

---

### Paso 6: Revisar Variables de Entorno en Coolify

En Coolify, ve a la configuración del proyecto y verifica estas variables:

**Variables críticas:**
```env
APP_URL=https://proyectoactea.com
ASSET_URL=
LIVEWIRE_ASSET_URL=
APP_ENV=production
APP_DEBUG=false
FILESYSTEM_DISK=minio

# MinIO
AWS_ENDPOINT=http://minio:9000
AWS_URL=https://proyectoactea.com
AWS_BUCKET=actea
```

**Asegúrate que:**
- `APP_URL` tiene el dominio correcto con HTTPS
- `ASSET_URL` está vacío o tiene el valor correcto
- `LIVEWIRE_ASSET_URL` está vacío o tiene el valor correcto

---

## 🔧 Soluciones Comunes

### Problema: APP_URL Incorrecta

Si `APP_URL` en Coolify está mal configurada:

```env
# Debe ser:
APP_URL=https://proyectoactea.com

# NO debe ser:
APP_URL=http://localhost:8000
APP_URL=http://proyectoactea.com (sin HTTPS)
```

**Solución:**
1. Edita la variable en Coolify
2. Reinicia el contenedor
3. Limpia cache: `php artisan config:clear`

---

### Problema: Assets de Livewire No se Cargan (404)

Si en Network ves errores 404 en `/livewire/livewire.js` o `/js/filament/...`:

**Causa:** Assets no se publicaron correctamente

**Solución:**
```bash
# En el servidor/contenedor
php artisan filament:assets
php artisan livewire:publish --assets
```

O agregar a `docker/entrypoint.sh` si no está:
```bash
php artisan filament:assets
```

---

### Problema: Error CORS

Si la consola muestra errores de CORS:

```
Access to XMLHttpRequest at 'https://...' from origin 'https://...' 
has been blocked by CORS policy
```

**Solución:** Verificar configuración de proxy en Coolify o agregar headers CORS en Nginx.

---

### Problema: CSP Bloqueando Scripts

Si la consola muestra errores de Content Security Policy:

```
Refused to execute inline script because it violates CSP directive
```

**Solución:** Ajustar headers CSP en Nginx o deshabilitarlos temporalmente para testing.

---

### Problema: Livewire No Conecta

Si en consola aparece:
```
❌ [Upload Debug] Livewire NO está cargado
```

**Causas posibles:**
1. Script de Livewire no se carga (verifica Network)
2. Error de JavaScript que impide la inicialización
3. Conflicto con otro script

**Solución:**
1. Verifica que `/livewire/livewire.js` se cargue con 200
2. Revisa errores anteriores en consola
3. Desactiva extensiones del navegador temporalmente

---

### Problema: FormData No Se Envía

Si en consola aparece "Archivo seleccionado" pero nunca "XHR iniciado":

**Causa:** El evento de upload no se dispara.

**Solución:**
1. Verifica que el componente Livewire esté correctamente montado
2. Revisa que no haya errores de validación en el cliente
3. Comprueba límites de tamaño de archivo en cliente (antes de enviarse)

---

## 📊 Información a Proporcionar

Para continuar el diagnóstico, necesito:

### 1. Capturas de Pantalla:
- [ ] Página de Diagnósticos completa (todos los paneles)
- [ ] Consola del navegador al cargar `/admin/news/create`
- [ ] Consola del navegador al intentar subir archivo
- [ ] Pestaña Network al intentar subir archivo

### 2. Logs de Coolify:
- [ ] Log completo al intentar el upload (desde que cargas la página hasta el error)

### 3. Variables de Entorno:
- [ ] Lista completa de variables en Coolify (puedes ocultar contraseñas)

---

## ✅ Checklist de Verificación

Antes de reportar resultados, verifica:

- [ ] Despliegue completado en Coolify sin errores
- [ ] Accediste a la página de Diagnósticos
- [ ] Revisaste toda la información de la página
- [ ] Abriste la consola del navegador ANTES de cargar la página
- [ ] Intentaste subir un archivo con la consola abierta
- [ ] Revisaste la pestaña Network
- [ ] Verificaste variables de entorno en Coolify
- [ ] Tomaste capturas de pantalla de todo lo relevante

---

## 🎯 Próximos Pasos

Una vez que tengas toda la información:

1. **Revisa tú mismo** si encuentras algo obvio (URL incorrecta, asset no cargado, etc.)
2. **Aplica las soluciones comunes** si identificas el problema
3. **Comparte TODA la información** recopilada si el problema persiste

Con esta información detallada podremos identificar **exactamente** dónde está fallando el sistema y aplicar la solución correcta.

---

## 📚 Referencias

- [Documentación Livewire File Uploads](https://livewire.laravel.com/docs/uploads)
- [Documentación Filament File Upload](https://filamentphp.com/docs/3.x/forms/fields/file-upload)
- [Debugging JavaScript en Chrome DevTools](https://developer.chrome.com/docs/devtools/javascript/)

---

**Fecha:** 1 de Febrero, 2026  
**Estado:** Herramientas de diagnóstico implementadas - Esperando resultados
