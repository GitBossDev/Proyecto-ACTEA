#!/bin/bash

# Entrypoint script para Laravel en Docker
# Ejecuta tareas de inicialización antes de iniciar la aplicación

set -e

echo "=========================================="
echo "🚀 Iniciando aplicación ACTEA..."
echo "=========================================="

# Debug: Mostrar variables de entorno de base de datos (sin passwords)
echo "🔍 Variables de entorno:"
echo "   DB_HOST: ${DB_HOST:-'NO CONFIGURADO'}"
echo "   DB_PORT: ${DB_PORT:-3306}"
echo "   DB_DATABASE: ${DB_DATABASE:-'NO CONFIGURADO'}"
echo "   DB_USERNAME: ${DB_USERNAME:-'NO CONFIGURADO'}"
echo "   APP_ENV: ${APP_ENV:-'NO CONFIGURADO'}"
echo "   APP_URL: ${APP_URL:-'NO CONFIGURADO'}"
echo "   LOG_CHANNEL: ${LOG_CHANNEL:-'NO CONFIGURADO'}"
echo ""

# Esperar a que MySQL esté disponible (más tiempo para Coolify)
if [ -n "$DB_HOST" ]; then
    echo "⏳ Esperando conexión con base de datos..."
    
    timeout=120  # 2 minutos para que el servicio DB inicie
    counter=0
    
    until nc -z "$DB_HOST" "${DB_PORT:-3306}" 2>/dev/null || [ $counter -eq $timeout ]; do
        counter=$((counter + 1))
        if [ $((counter % 10)) -eq 0 ]; then
            echo "   Esperando DB... ($counter/$timeout segundos)"
        fi
        sleep 1
    done
    
    if [ $counter -eq $timeout ]; then
        echo "⚠️  ADVERTENCIA: No se pudo conectar a la base de datos después de $timeout segundos"
        echo "⚠️  Continuando de todos modos... la aplicación intentará reconectar"
        # NO salir con error - dejar que Laravel maneje la reconexión
    else
        echo "✅ Conexión con base de datos establecida"
    fi
fi

# Esperar a que MinIO esté disponible (NO BLOQUEANTE)
if [ -n "$AWS_ENDPOINT" ] && echo "$AWS_ENDPOINT" | grep -q "minio"; then
    echo "⏳ Verificando conexión con MinIO..."
    
    # Extraer host y puerto de AWS_ENDPOINT (formato: http://minio:9000)
    MINIO_HOST=$(echo "$AWS_ENDPOINT" | sed -E 's|https?://([^:/]+).*|\1|')
    MINIO_PORT=$(echo "$AWS_ENDPOINT" | sed -E 's|https?://[^:]+:([0-9]+).*|\1|')
    MINIO_PORT=${MINIO_PORT:-9000}  # Default a 9000 si no se encontró puerto
    
    timeout=30  # Solo 30 segundos para no bloquear mucho
    counter=0
    
    until nc -z "$MINIO_HOST" "$MINIO_PORT" 2>/dev/null || [ $counter -eq $timeout ]; do
        counter=$((counter + 1))
        if [ $((counter % 10)) -eq 0 ]; then
            echo "   Esperando MinIO... ($counter/$timeout segundos)"
        fi
        sleep 1
    done
    
    if [ $counter -eq $timeout ]; then
        echo "⚠️  ADVERTENCIA: MinIO no responde en $MINIO_HOST:$MINIO_PORT"
        echo "⚠️  Las funcionalidades de carga de archivos NO funcionarán"
        echo "⚠️  Continuando de todos modos..."
    else
        echo "✅ Puerto de MinIO accesible en $MINIO_HOST:$MINIO_PORT"
        # NO ejecutar minio:check aquí - puede fallar y matar el contenedor
    fi
fi

# Ejecutar migraciones PRIMERO (solo si AUTO_MIGRATE=true)
if [ "$AUTO_MIGRATE" = "true" ]; then
    echo "🔄 Ejecutando migraciones..."
    # Usar migrate normal, no fresh (fresh borra todo)
    php artisan migrate --force --no-interaction || echo "⚠️  Migraciones fallaron pero continuando..."
    
    # Ejecutar seeders solo si no existe el usuario admin
    if ! php artisan tinker --execute="echo \App\Models\User::where('email', 'admin@actea.com')->exists() ? 'yes' : 'no';" | grep -q "yes"; then
        echo "🌱 Ejecutando seeders (primera vez)..."
        php artisan db:seed --class=AdminUserSeeder --force || echo "⚠️  Seeder falló"
    else
        echo "ℹ️  Usuario admin ya existe, omitiendo seeder"
    fi
    
    echo "✅ Migraciones completadas"
else
    echo "ℹ️  Migraciones omitidas (AUTO_MIGRATE no está activado)"
fi

# Arreglar permisos de storage (crítico para producción)
echo "🔒 Configurando permisos de storage..."

# Crear directorios necesarios
mkdir -p storage/app/public \
         storage/app/livewire-tmp \
         storage/framework/cache \
         storage/framework/sessions \
         storage/framework/views \
         storage/logs

# Configurar permisos (SIN public/storage porque aún no existe)
chown -R actea:actea storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
chmod -R 777 storage/app/livewire-tmp storage/logs storage/framework

# Verificar que public/build exista
if [ ! -d "public/build" ]; then
    echo "⚠️  WARNING: public/build no existe - los assets de Vite no están compilados"
else
    echo "✅ Assets de Vite encontrados en public/build"
    ls -la public/build | head -10
fi

# Verificar estructura de storage
echo "📁 Verificando estructura de storage..."
ls -la storage/app/ | head -10 || echo "⚠️  Error listando storage/app"

# Verificar permisos de livewire-tmp
if [ -d "storage/app/livewire-tmp" ]; then
    echo "✅ Directorio livewire-tmp existe"
    ls -ld storage/app/livewire-tmp
    echo "   Archivos en livewire-tmp:"
    ls -la storage/app/livewire-tmp | head -5 || echo "   (vacío)"
    
    # Probar escritura en livewire-tmp
    if touch storage/app/livewire-tmp/.test 2>/dev/null; then
        echo "✅ Escritura en livewire-tmp funciona"
        rm storage/app/livewire-tmp/.test
    else
        echo "❌ ERROR: No se puede escribir en livewire-tmp"
    fi
else
    echo "⚠️  ERROR: storage/app/livewire-tmp no existe!"
fi

# Crear archivo para logs de PHP
touch storage/logs/php-errors.log
chmod 666 storage/logs/php-errors.log
echo "✅ Log de PHP creado en storage/logs/php-errors.log"

# Publicar assets de Filament si no existen
if [ ! -d "public/vendor/filament" ]; then
    echo "📦 Publicando assets de Filament..."
    php artisan filament:assets || echo "⚠️  No se pudieron publicar assets de Filament (continuando)"
else
    echo "✅ Assets de Filament ya publicados"
fi

# Limpiar cache DESPUÉS de crear las tablas
echo "🧹 Limpiando cache..."
php artisan config:clear
php artisan cache:clear || echo "⚠️  Cache no disponible todavía"
php artisan view:clear
php artisan route:clear

# Cachear configuración para producción
echo "📦 Optimizando aplicación..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Crear enlace simbólico de storage (si no existe)
if [ ! -L public/storage ]; then
    echo "🔗 Creando enlace simbólico de storage..."
    php artisan storage:link
    # Cambiar ownership del symlink después de crearlo
    chown -h actea:actea public/storage 2>/dev/null || true
else
    echo "✅ Enlace simbólico de storage ya existe"
fi

echo ""
echo "=========================================="
echo "✅ Aplicación lista. Iniciando servicios..."
echo "   Los logs de Laravel aparecerán aquí (stderr)"
echo "=========================================="
echo ""

# Restaurar Assets desde el Búnker
# Esto sobreescribe lo que sea que el volumen haya montado (vacío o viejo)
if [ -d "/app/assets_backup" ]; then
    echo "🎨 Restaurando estilos CSS/JS compilados..."
    # Crear directorio si no existe
    mkdir -p /var/www/html/public/build
    
    # Copiar forzando sobreescritura
    cp -rf /app/assets_backup/* /var/www/html/public/build/
    
    # Asegurar que el usuario 'actea' sea el dueño
    chown -R actea:actea /var/www/html/public/build
fi

echo "🚀 Iniciando aplicación..."
# Ejecutar comando especificado (usualmente supervisord)
exec "$@"
