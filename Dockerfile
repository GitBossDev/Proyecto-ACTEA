# ==========================================
# Stage 1: Dependencias de Composer
# ==========================================
FROM composer:2.7 AS composer
WORKDIR /app
ENV APP_ENV=local
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-autoloader --prefer-dist --ignore-platform-reqs --no-scripts --no-interaction
COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev

# ==========================================
# Stage 2: Dependencias de Node.js
# ==========================================
FROM node:20-alpine AS node
WORKDIR /app
ENV NODE_ENV=development
COPY package*.json ./
RUN npm ci
COPY . .
RUN npm run build

# ==========================================
# Stage 3: Imagen Final de Producción (APACHE + PHP + LDAP)
# ==========================================
FROM php:8.2-apache

ARG APP_ENV
ARG APP_DEBUG
ENV APP_ENV=${APP_ENV:-production}
ENV APP_DEBUG=${APP_DEBUG:-false}

# 1. Instalar librerías del sistema (Debian)
RUN apt-get update && apt-get install -y \
    libldap2-dev \
    libpng-dev \
    libjpeg-dev \
    libwebp-dev \
    libfreetype6-dev \
    libzip-dev \
    libonig-dev \
    libicu-dev \
    curl \
    git \
    unzip \
    && rm -rf /var/lib/apt/lists/*

# 2. Habilitar módulos de Apache
RUN a2enmod ldap authnz_ldap rewrite

# 3. Instalar extensiones PHP
# NOTA: docker-php-ext-configure ldap es vital en Debian/Ubuntu
RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-configure ldap --with-libdir=lib/x86_64-linux-gnu/ \
    && docker-php-ext-install -j$(nproc) \
    pdo_mysql mysqli gd zip intl mbstring opcache bcmath exif ldap

# 4. Configuración PHP
RUN { \
    echo 'opcache.enable=1'; \
    echo 'opcache.memory_consumption=256'; \
    echo 'opcache.interned_strings_buffer=16'; \
    echo 'opcache.max_accelerated_files=10000'; \
    echo 'display_errors=Off'; \
    echo 'log_errors=On'; \
    echo 'memory_limit=512M'; \
    echo 'upload_max_filesize=20M'; \
    echo 'post_max_size=20M'; \
    } > /usr/local/etc/php/conf.d/production.ini

WORKDIR /var/www/html

# 1. Copiamos los assets normalmente
COPY --from=node --chown=actea:actea /app/public/build ./public/build

# 2. NUEVO: Creamos el Búnker (copia de seguridad en una ruta que NO es un volumen)
RUN mkdir -p /app/assets_backup && cp -r ./public/build/* /app/assets_backup/

# 3. Copiar código fuente PRIMERO
COPY --chown=actea:actea . .

# 4. Copiar dependencias de Composer
COPY --from=composer --chown=actea:actea /app/vendor ./vendor

# Asegurar permisos y directorios
RUN mkdir -p storage/framework/{cache,sessions,views} bootstrap/cache \
    && chown -R actea:actea storage bootstrap/cache

# Asegurar que public/ tenga los assets correctos
COPY --from=node --chown=actea:actea /app/public ./public

# Publicar assets de Filament
RUN php artisan filament:assets || true

# Crear directorios necesarios con permisos correctos
RUN mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    /var/log/supervisor \
    && chown -R actea:actea storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache \
    && chmod -R 755 /var/log/supervisor

# Copiar script de entrypoint
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
# Añado esta línea para curar el archivo de "virus" Windows:
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh && chmod +x /usr/local/bin/entrypoint.sh

# Exponer puerto 80
EXPOSE 80

CMD ["/start.sh"]
