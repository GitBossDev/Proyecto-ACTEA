#!/bin/bash
# Entrypoint script PRO para Laravel en Docker
set -e

echo "🚀 Iniciando despliegue..."

# ===================================================================
# RESTAURACIÓN DE ASSETS (El antídoto al Error 500)
# ===================================================================
if [ -d "/app/assets_backup" ]; then
    echo "🎨 El volumen borró los estilos. Restaurando desde el Búnker..."
    
    # 1. Crear el directorio si no existe
    mkdir -p /var/www/html/public/build
    
    # 2. Copiar machacando lo que haya (forzar la versión nueva)
    cp -rf /app/assets_backup/* /var/www/html/public/build/
    
    # 3. Asegurar que el dueño es www-data (CRUCIAL para que Laravel lo lea)
    chown -R www-data:www-data /var/www/html/public/build
    
    echo "✅ Manifest.json y estilos restaurados correctamente."
else
    echo "⚠️ ERROR CRÍTICO: No se encontró la copia de seguridad /app/assets_backup."
    echo "   Asegúrate de que 'npm run build' se ejecutó en el Dockerfile."
fi

# ... (Resto de tu script: permisos storage, migraciones, apache, etc.) ...

echo "=========================================="
echo "🚀 Iniciando aplicación ACTEA (Modo Producción)"
echo "=========================================="

# -----------------------------------------------------------------------------
# 1. RESTAURACIÓN DEL BÚNKER (ESTILOS Y ASSETS) - CRÍTICO EJECUTARLO PRIMERO
# -----------------------------------------------------------------------------
# Esto recupera los archivos compilados en el build y machaca cualquier
# volumen vacío o viejo que Docker haya montado encima.
# =======================================================
# RESTAURAR ASSETS Y ARREGLAR MANIFEST
# =======================================================
if [ -d "/app/assets_backup" ]; then
    echo "🎨 Restaurando estilos desde el Búnker..."
    mkdir -p /var/www/html/public/build
    
    # 1. Restaurar todo lo que haya
    cp -rf /app/assets_backup/* /var/www/html/public/build/
    
    # 2. CORRECCIÓN VITE 5: Sacar el manifest.json de la carpeta oculta .vite
    if [ -f "/var/www/html/public/build/.vite/manifest.json" ]; then
        echo "🔧 Moviendo manifest.json de .vite a la raíz de build..."
        cp /var/www/html/public/build/.vite/manifest.json /var/www/html/public/build/manifest.json
    fi

    # 3. Asegurar permisos
    chown -R www-data:www-data /var/www/html/public/build
    
    echo "✅ Assets listos."
else
    echo "⚠️ ADVERTENCIA: No se encontró el backup /app/assets_backup."
fi

# -----------------------------------------------------------------------------
# 2. PERMISOS Y ESTRUCTURA
# -----------------------------------------------------------------------------
echo "🔒 Configurando permisos de storage y caché..."

# Crear directorios necesarios
mkdir -p storage/app/public \
         storage/app/livewire-tmp \
         storage/framework/cache \
         storage/framework/sessions \
         storage/framework/views \
         storage/logs \
         bootstrap/cache

# Permisos generales (usamos actea porque es tu usuario de sistema)
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

# Permisos especiales para carpetas temporales
chmod -R 777 storage/app/livewire-tmp storage/logs storage/framework

# -----------------------------------------------------------------------------
# 3. ESPERAR SERVICIOS (DB y MinIO)
# -----------------------------------------------------------------------------
if [ -n "$DB_HOST" ]; then
    echo "⏳ Esperando conexión con base de datos ($DB_HOST)..."
    timeout=120
    counter=0
    until nc -z "$DB_HOST" "${DB_PORT:-3306}" 2>/dev/null || [ $counter -eq $timeout ]; do
        counter=$((counter + 1))
        if [ $((counter % 5)) -eq 0 ]; then echo "   ...esperando DB ($counter s)"; fi
        sleep 1
    done
fi

if [ -n "$AWS_ENDPOINT" ] && echo "$AWS_ENDPOINT" | grep -q "minio"; then
    echo "⏳ Verificando conexión con MinIO..."
    # Lógica simplificada de espera para no bloquear mucho
    MINIO_HOST=$(echo "$AWS_ENDPOINT" | sed -E 's|https?://([^:/]+).*|\1|')
    MINIO_PORT=$(echo "$AWS_ENDPOINT" | sed -E 's|https?://[^:]+:([0-9]+).*|\1|')
    timeout 5 bash -c "until nc -z $MINIO_HOST ${MINIO_PORT:-9000}; do sleep 0.5; done" || echo "⚠️ MinIO no responde rápido, continuando..."
fi

# -----------------------------------------------------------------------------
# 4. MIGRACIONES Y SEEDS
# -----------------------------------------------------------------------------
if [ "$AUTO_MIGRATE" = "true" ]; then
    echo "🔄 Ejecutando migraciones..."
    php artisan migrate --force --no-interaction
    
    # Seeder condicional (solo si no existe admin)
    # Nota: Usamos una comprobación más segura para no romper el script si falla
    if php artisan tinker --execute="echo \App\Models\User::where('email', 'admin@actea.com')->exists() ? 'yes' : 'no';" 2>/dev/null | grep -q "yes"; then
        echo "ℹ️  Usuario admin ya existe, omitiendo seed."
    else
        echo "🌱 Creando usuario admin inicial..."
        php artisan db:seed --class=AdminUserSeeder --force || true
    fi
fi

# -----------------------------------------------------------------------------
# 5. ASSETS DE LIBRERÍAS (FILAMENT)
# -----------------------------------------------------------------------------
echo "📦 Publicando assets de Filament..."
# Usamos --force para asegurar que se actualicen si cambiaste de versión
php artisan filament:assets --quiet || true

# -----------------------------------------------------------------------------
# 6. ENLACE SIMBÓLICO STORAGE
# -----------------------------------------------------------------------------
if [ ! -L public/storage ]; then
    echo "🔗 Creando enlace simbólico..."
    php artisan storage:link
    chown -h www-data:www-data public/storage 2>/dev/null || true
fi

# -----------------------------------------------------------------------------
# 7. OPTIMIZACIÓN FINAL (SOLUCIÓN AL ERROR .ENV / LDAP)
# -----------------------------------------------------------------------------
echo "❄️  CONGELANDO CONFIGURACIÓN PARA PRODUCCIÓN..."

# 1. Borrar cualquier caché vieja que pueda causar conflictos
php artisan optimize:clear

# 2. Generar nuevas cachés (ESTO ES LO QUE EVITA LEER EL .ENV)
# Al ejecutar config:cache, Laravel guarda todo en un archivo PHP y deja de mirar el .env
php artisan config:cache
php artisan event:cache
php artisan route:cache
php artisan view:cache

echo "✅ Configuración cacheada. El archivo .env ya no será leído en tiempo de ejecución."

# -----------------------------------------------------------------------------
# 8. ARRANQUE
# -----------------------------------------------------------------------------
echo ""
echo "🚀 INICIANDO SUPERVISORD..."
exec "$@"