#!/bin/sh

# Entrypoint script para Laravel en Docker
# Ejecuta tareas de inicialización antes de iniciar la aplicación

set -e

echo "🚀 Iniciando aplicación ACTEA..."

# Esperar a que MySQL esté disponible
if [ -n "$DB_HOST" ]; then
    echo "⏳ Esperando conexión con base de datos..."
    
    timeout=60
    counter=0
    
    until nc -z -v -w30 "$DB_HOST" "${DB_PORT:-3306}" 2>&1 | grep -q "succeeded" || [ $counter -eq $timeout ]; do
        counter=$((counter + 1))
        echo "   Intentando conectar a $DB_HOST:${DB_PORT:-3306} ($counter/$timeout)..."
        sleep 1
    done
    
    if [ $counter -eq $timeout ]; then
        echo "❌ No se pudo conectar a la base de datos después de $timeout segundos"
        exit 1
    fi
    
    echo "✅ Conexión con base de datos establecida"
fi

# Limpiar cache de configuración
echo "🧹 Limpiando cache..."
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear

# Cachear configuración para producción
echo "📦 Optimizando aplicación..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Ejecutar migraciones (solo si AUTO_MIGRATE=true)
if [ "$AUTO_MIGRATE" = "true" ]; then
    echo "🔄 Ejecutando migraciones..."
    php artisan migrate --force --no-interaction
    echo "✅ Migraciones completadas"
else
    echo "ℹ️  Migraciones omitidas (AUTO_MIGRATE no está activado)"
fi

# Crear enlace simbólico de storage (si no existe)
if [ ! -L public/storage ]; then
    echo "🔗 Creando enlace simbólico de storage..."
    php artisan storage:link
fi

# Verificar conexión con MinIO (si está configurado)
if [ -n "$AWS_ENDPOINT" ]; then
    echo "🪣 Verificando conexión con MinIO..."
    php artisan minio:setup --force || echo "⚠️  No se pudo configurar MinIO automáticamente"
fi

echo "✅ Aplicación lista. Iniciando servicios..."

# Ejecutar comando especificado (usualmente supervisord)
exec "$@"
