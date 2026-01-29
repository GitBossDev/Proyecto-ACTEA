#!/bin/bash
set -e

cd /var/www # Asegura que estamos donde está el archivo artisan


# 1. Generar Key si no existe (Solo si APP_KEY está vacío en el .env o variables)
# Nota: Esto modificará el .env dentro del contenedor efímero.
if [ -z "$APP_KEY" ]; then
    echo "APP_KEY no encontrada, generando..."
    php artisan key:generate
else
    echo "APP_KEY ya existe, saltando generación y usando la existente."
fi

# 2. Caché de configuración y rutas (Recomendado para Prod)
echo "Cachando configuración..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 3. Ejecutar Migraciones (Evita hacerlo manualmente)
echo "Ejecutando migraciones..."
php artisan migrate --force

# 4. Arrancar PHP-FPM (el comando original del Dockerfile)
echo "Iniciando PHP-FPM..."
exec "$@"