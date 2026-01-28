# --- Stage 1: Base (Dependencias) ---
FROM php:8.5-fpm as base

# Instalar dependencias del sistema necesarias para Laravel
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip \
    libzip-dev

# Limpiar caché para reducir tamaño de imagen
RUN apt-get clean && rm -rf /var/lib/apt/lists/*

# Instalar extensiones de PHP requeridas por Laravel
RUN docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip

# Instalar Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Establecer directorio de trabajo
WORKDIR /var/www

# --- Stage 2: Production (Código y Optimizaciones) ---
FROM base as production

# Copiar el código del proyecto al contenedor
# Nota: Aunque el docker-compose usa volúmenes, esto es vital para despliegues reales sin volúmenes.
COPY . /var/www

# Ajustar permisos (Usuario www-data por defecto en Nginx/PHP)
RUN chown -R www-data:www-data /var/www \
    && chmod -R 755 /var/www/storage

# Cambiar al usuario www-data
USER www-data

# Instalar dependencias de PHP optimizadas para producción
# (Asume que tienes un composer.lock)
RUN composer install --no-dev --optimize-autoloader

# Copiar el entrypoint
COPY docker/common/php-fpm/docker-entrypoint.sh /usr/local/bin/docker-entrypoint
RUN chmod +x /usr/local/bin/docker-entrypoint

# Definir el entrypoint
ENTRYPOINT ["docker-entrypoint"]

# El comando por defecto sigue siendo php-fpm, que se pasa como argumento al entrypoint
EXPOSE 9000
CMD ["php-fpm"]