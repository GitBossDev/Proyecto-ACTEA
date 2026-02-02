# Principios de LibreTranslate Aplicados a MinIO

## Resumen

He aplicado los mismos principios arquitectónicos que usas exitosamente en **LibreTranslate** para mejorar la implementación de **MinIO**.

## 🔍 Análisis del Patrón LibreTranslate

### Características Clave

1. **Service Class Dedicado** (`TranslationService.php`)
   - Encapsula toda la lógica de interacción
   - Método `isAvailable()` para verificar antes de usar
   - Timeouts configurados (30s)
   - Logging robusto
   - Manejo de excepciones claro

2. **Configuración Centralizada** (`config/services.php`)
   - Variables de entorno claras
   - Fallbacks definidos
   - Documentación inline

3. **Validación Proactiva en Filament**
   ```php
   if (!$translationService->isAvailable()) {
       Notification::make()
           ->warning()
           ->title('Servicio no disponible')
           ->body('LibreTranslate no está accesible...')
           ->send();
       return;
   }
   ```

4. **Docker Compose Integrado**
   - Healthcheck configurado
   - Variables de entorno pasadas
   - Dependencias definidas

## 🛠️ Implementación para MinIO

### 1. MinioService (NUEVO)

**Archivo**: `app/Services/MinioService.php`

```php
class MinioService
{
    // Similar a TranslationService::isAvailable()
    public function isAvailable(): bool
    {
        try {
            Storage::disk('minio')->exists('');
            return true;
        } catch (\Exception $e) {
            Log::warning('MinIO no disponible', [...]);
            return false;
        }
    }
    
    // Health check completo
    public function healthCheck(): array
    {
        // Verifica: conexión, bucket, lectura, escritura
        // Retorna array con resultados detallados
    }
    
    // Obtener configuración
    public function getConfiguration(): array { ... }
    
    // Estadísticas (debugging)
    public function getBucketStats(): ?array { ... }
}
```

**Beneficios**:
- ✅ Encapsulación de lógica MinIO
- ✅ Validación consistente
- ✅ Fácil de testear
- ✅ Reutilizable en toda la app

### 2. Configuración en services.php (ACTUALIZADO)

**Archivo**: `config/services.php`

```php
'minio' => [
    'endpoint' => env('MINIO_ENDPOINT', 'http://localhost:9000'),
    'url' => env('AWS_URL', 'http://localhost:9000'),
    'bucket' => env('AWS_BUCKET', 'actea'),
    'access_key' => env('AWS_ACCESS_KEY_ID', 'actea_admin'),
    'secret_key' => env('AWS_SECRET_ACCESS_KEY', 'ActeaSecure2026!'),
    'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
],
```

**Beneficios**:
- ✅ Configuración centralizada (igual que LibreTranslate)
- ✅ Documentación inline
- ✅ Fallbacks claros

### 3. ImageService y PdfService (ACTUALIZADOS)

**Antes**:
```php
// Validación inline dispersa
try {
    Storage::disk('minio')->exists('');
} catch (\Exception $e) {
    // manejo complicado
}
```

**Ahora** (patrón LibreTranslate):
```php
class ImageService
{
    protected MinioService $minioService;
    
    public function __construct(MinioService $minioService)
    {
        $this->minioService = $minioService;
    }
    
    public function processAndStore(...)
    {
        // Validar ANTES de procesar (igual que TranslationService)
        if (!$this->minioService->isAvailable()) {
            throw new \RuntimeException(
                'MinIO no está disponible...'
            );
        }
        
        // Continuar con el procesamiento...
    }
}
```

**Beneficios**:
- ✅ Validación temprana (fail-fast)
- ✅ Mensajes de error claros
- ✅ Dependency injection
- ✅ Mismo patrón que LibreTranslate

### 4. Comando Artisan (NUEVO)

**Archivo**: `app/Console/Commands/CheckMinioStatus.php`

```bash
# Check simple
php artisan minio:check

# Check detallado
php artisan minio:check --detailed

# Con estadísticas
php artisan minio:check --detailed --stats
```

**Salida**:
```
🔍 Verificando conexión con MinIO...

Endpoint .................. http://minio:9000
URL Pública ............... https://proyectoactea.com
Bucket .................... actea
Región .................... us-east-1
Access Key ................ actea***

🏥 Ejecutando health check completo...

Conexión .................. ✓ OK
Bucket .................... ✓ OK
Escritura ................. ✓ OK
Lectura ................... ✓ OK
Eliminación ............... ✓ OK

✅ MinIO está funcionando correctamente
```

**Beneficios**:
- ✅ Debugging rápido
- ✅ Verificación pre-deploy
- ✅ Puede ejecutarse desde entrypoint.sh
- ✅ Similar a verificar LibreTranslate

### 5. Entrypoint.sh (ACTUALIZADO)

**Agregado**:
```bash
# Esperar a que MinIO esté disponible (similar a BD)
if [ -n "$AWS_ENDPOINT" ] && echo "$AWS_ENDPOINT" | grep -q "minio"; then
    echo "⏳ Esperando conexión con MinIO..."
    
    # Extraer host y puerto
    MINIO_HOST=$(echo "$AWS_ENDPOINT" | sed -E 's|https?://([^:/]+).*|\1|')
    MINIO_PORT=${MINIO_PORT:-9000}
    
    # Esperar conexión (timeout 60s)
    until nc -z "$MINIO_HOST" "$MINIO_PORT" 2>/dev/null || [ $counter -eq 60 ]; do
        sleep 1
    done
    
    echo "✅ Conexión con MinIO establecida"
    
    # Verificar health
    php artisan minio:check 2>/dev/null
fi
```

**Beneficios**:
- ✅ Mismo patrón que verificación de BD
- ✅ Verifica conectividad en inicio
- ✅ Logging claro
- ✅ No bloquea el inicio si falla

## 📊 Comparación Lado a Lado

| Aspecto | LibreTranslate | MinIO (Antes) | MinIO (Ahora) |
|---------|----------------|---------------|---------------|
| Service Class | ✅ `TranslationService` | ❌ Lógica inline | ✅ `MinioService` |
| `isAvailable()` | ✅ Sí | ❌ No | ✅ Sí |
| Config en `services.php` | ✅ Sí | ❌ Solo `filesystems.php` | ✅ Sí |
| Validación temprana | ✅ Antes de traducir | ❌ Al fallar | ✅ Antes de procesar |
| Comando Artisan | ❌ No (podría agregarse) | ❌ No | ✅ `minio:check` |
| Verificación en entrypoint | ❌ No (opcional) | ❌ No | ✅ Sí |
| Dependency Injection | ✅ Sí | ❌ No | ✅ Sí |
| Health Check | ✅ Simple | ❌ No | ✅ Completo |

## 🚀 Ventajas de la Nueva Arquitectura

### 1. Fail-Fast
```php
// ANTES: Error después de procesar imagen (tiempo perdido)
$image = processImage(); // 5 segundos procesando
Storage::disk('minio')->put(...); // ❌ ERROR aquí

// AHORA: Error inmediato
if (!$minioService->isAvailable()) {
    throw new \RuntimeException('MinIO no disponible');
}
$image = processImage(); // Solo si MinIO está OK
```

### 2. Mensajes Claros
```php
// ANTES
"Error: Connection refused"

// AHORA
"MinIO no está disponible. Verifica que el servicio esté corriendo. 
Endpoint: http://minio:9000"
```

### 3. Debugging Fácil
```bash
# ANTES: Revisar logs, intentar manualmente, etc.

# AHORA: Un comando
php artisan minio:check --detailed

# O desde Docker
docker exec -it actea_app php artisan minio:check --detailed
```

### 4. Consistencia Arquitectónica
- Todos los servicios externos siguen el mismo patrón
- Fácil de mantener
- Fácil de agregar nuevos servicios

### 5. Testeable
```php
// Ahora puedes mockear MinioService en tests
$minioService = Mockery::mock(MinioService::class);
$minioService->shouldReceive('isAvailable')->andReturn(false);

$imageService = new ImageService($minioService);
// Test del comportamiento cuando MinIO no está disponible
```

## 📝 Diferencias con LibreTranslate

### ¿Por qué MinIO es más complejo?

1. **LibreTranslate es stateless**
   - Solo procesa texto
   - No almacena nada
   - Cada request es independiente

2. **MinIO es stateful**
   - Almacena archivos permanentemente
   - Requiere permisos correctos
   - URLs públicas vs internas
   - Necesita proxy (agregamos `/minio-proxy`)

3. **LibreTranslate es opcional**
   - La app funciona sin traducciones
   - Solo afecta contenido multiidioma

4. **MinIO es crítico**
   - La app NO funciona sin él
   - Todas las imágenes dependen de él
   - Requiere alta disponibilidad

### ¿Qué NO se puede abstraer?

1. **Proxy de archivos**
   - MinIO necesita servir archivos públicamente
   - LibreTranslate solo retorna JSON
   - Solución: Ruta `/minio-proxy/{path}` en `web.php`

2. **Procesamiento de imágenes**
   - Specific a ImageService
   - GD/Intervention Image
   - No aplica a LibreTranslate

3. **URLs públicas**
   - MinIO necesita URLs accesibles desde navegadores
   - LibreTranslate solo se usa internamente

## 🎯 Próximos Pasos

### Para Desplegar

1. **Commit los cambios**:
   ```bash
   git add .
   git commit -m "refactor: aplicar patrones de LibreTranslate a MinIO"
   git push
   ```

2. **Verificar en logs de Coolify** después del deploy:
   ```
   ✅ Conexión con base de datos establecida
   ⏳ Esperando conexión con MinIO...
   ✅ Conexión con MinIO establecida
   🔍 Verificando estado de MinIO...
   ✅ MinIO está funcionando correctamente
   ```

3. **Si falla MinIO, el log mostrará**:
   ```
   ⚠️  ADVERTENCIA: No se pudo conectar a MinIO después de 60 segundos
   ⚠️  Las funcionalidades de carga de archivos pueden no funcionar
   ```

### Para Debugging

```bash
# Desde Coolify terminal o SSH
docker exec -it actea_app php artisan minio:check --detailed

# Ver toda la configuración
docker exec -it actea_app php artisan tinker
>>> app(App\Services\MinioService::class)->getConfiguration()
>>> app(App\Services\MinioService::class)->healthCheck()
```

### Para Expandir el Patrón

Si agregas más servicios externos (ej: Redis, Elasticsearch):

1. Crear `XxxService` con método `isAvailable()`
2. Agregar config en `config/services.php`
3. Inyectar en clases que lo usen
4. Validar ANTES de usar
5. Crear comando `xxx:check`
6. Agregar verificación en `entrypoint.sh` (opcional)

## ✅ Resultado Final

**Antes**:
- Servicios inconsistentes
- Errores crípticos
- Difícil de debuggear
- No se sabe si MinIO está OK hasta que falla

**Ahora**:
- ✅ Patrón consistente (igual que LibreTranslate)
- ✅ Errores claros y útiles
- ✅ Comando para verificar estado
- ✅ Verificación en inicio del contenedor
- ✅ Fácil de mantener y extender
- ✅ Testeable

---

**Inspiración**: Tu implementación de LibreTranslate
**Aplicación**: Arquitectura consistente para todos los servicios externos
**Resultado**: Código más robusto, predecible y mantenible

---

**Fecha**: Febrero 1, 2026
**Autor**: Refactoring basado en observación del patrón LibreTranslate existente
