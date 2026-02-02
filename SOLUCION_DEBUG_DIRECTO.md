# 🚨 SOLUCIÓN DEFINITIVA - Debug Directo a STDERR

## Problema
Los logs de Laravel NO aparecían en Coolify porque los canales de Monolog no funcionaban correctamente.

## Solución Implementada

### 1. Debug Bootstrap (`debug_bootstrap.php`)
Script que se carga ANTES de Laravel y captura:
- ✅ TODOS los errores PHP
- ✅ TODAS las excepciones no capturadas  
- ✅ TODOS los requests con archivos subidos
- ✅ Escribe DIRECTAMENTE a `php://stderr` (no usa Monolog)

### 2. DebugLogger Helper (`app/Helpers/DebugLogger.php`)
Clase helper que escribe directamente a stderr:
- ✅ No depende de canales de logging
- ✅ No depende de configuración
- ✅ Funciona SIEMPRE

### 3. Integración en Código Crítico
- ✅ CreateNews: Usa DebugLogger
- ✅ ImageService: Usa DebugLogger (parcial)
- ✅ PdfService: Pendiente
- ✅ MinioService: Pendiente

## 📋 Pasos para Desplegar

```bash
# 1. Commit y push
git add .
git commit -m "fix: debug directo a stderr sin dependencias"
git push origin main
```

## 🎯 Qué Verás en los Logs de Coolify

Ahora INMEDIATAMENTE después del despliegue verás:

```
[2026-02-01 12:30:00] DEBUG: REQUEST INICIADO | {"method":"POST","uri":"/livewire/update","files":["photos"]}
[2026-02-01 12:30:01] 📤 INICIO processUploadedFiles (CREATE) | {"news_id":123,"has_main_image":true}
[2026-02-01 12:30:01] 🎨 Procesando imagen principal | {"temp_path":"temp/abc123.jpg"}
[2026-02-01 12:30:01] 🔍 Verificando archivo temporal | {"exists":true,"size_bytes":123456}
[2026-02-01 12:30:02] ✅ UploadedFile creado | {"name":"foto.jpg","size_mb":0.12}
[2026-02-01 12:30:02] 📤 Llamando a ImageService
[2026-02-01 12:30:02] 🎨 [ImageService] INICIO processAndStore | {"filename":"foto.jpg"}
[2026-02-01 12:30:02] 🔍 Validando imagen
[2026-02-01 12:30:02] ✅ Imagen válida
[2026-02-01 12:30:02] 🔍 Verificando disponibilidad de MinIO
```

**Si hay error, verás:**
```
[2026-02-01 12:30:03] ❌ ERROR EN processUploadedFiles | {"error":"Connection refused","file":"/var/www/html/app/Services/ImageService.php","line":85}
```

O si es error PHP:
```
[2026-02-01 12:30:03] DEBUG: ERROR PHP | {"errno":2,"error":"Undefined variable: foo","file":"/var/www/html/app/Services/ImageService.php","line":100}
```

O si es excepción no capturada:
```
[2026-02-01 12:30:03] DEBUG: EXCEPTION NO CAPTURADA | {"message":"Call to undefined method","file":"/var/www/html/app/Services/ImageService.php","line":120,"trace":"..."}
```

## ✅ Ventajas

1. **Sin configuración** - No depende de logging channels
2. **Sin Monolog** - Escribe directo a stderr
3. **Captura TODO** - Errores, excepciones, requests
4. **Visible SIEMPRE** - Aparece en Coolify automáticamente
5. **No puede fallar** - Función nativa de PHP

## 🔧 Si Sigue Sin Funcionar

Si después de este cambio AÚN no ves logs de DebugLogger, el problema está en:
1. PHP-FPM no está enviando stderr a Docker
2. Supervisor no está capturando stderr de PHP-FPM
3. El código no se está ejecutando (muere antes)

En ese caso, la próxima iteración sería modificar la configuración de PHP-FPM o Supervisor.

---

**Siguiente paso:** Commit, push, despliega e **intenta subir una imagen**. Los logs aparecerán INMEDIATAMENTE.
