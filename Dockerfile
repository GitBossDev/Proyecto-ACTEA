# Dockerfile para Proyecto ACTEA - Laravel 12
# Optimizado para producción con PHP 8.2 + Nginx

# ==========================================
# Stage 1: Dependencias de Composer
# ==========================================
FROM composer:2.7 AS composer

WORKDIR /app

# Copiar SOLO composer.json y composer.lock primero (cache layer)
COPY composer.json composer.lock ./

# Instalar dependencias de producción (sin dev)
# Nota: --no-scripts se elimina porque puede causar problemas
# --ignore-platform-reqs para evitar problemas con extensiones en build
RUN composer install \
    --no-dev \
    --no-autoloader \
    --prefer-dist \
    --ignore-platform-reqs \
    || composer install \
        --no-dev \
        --no-autoloader \
        --prefer-dist

# Copiar código fuente completo
COPY . .

# Generar autoloader optimizado
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev

# ==========================================
# Stage 2: Dependencias de Node.js
# ==========================================
FROM node:20-alpine AS node

WORKDIR /app

# Copiar archivos de dependencias de Node
COPY package*.json ./

# Instalar dependencias (incluye devDependencies para build)
RUN npm ci

# Copiar código fuente necesario para build
COPY . .

# Compilar assets para producción
RUN npm run build

# ==========================================
# Stage 3: Imagen Final de Producción
# ==========================================
FROM php:8.2-fpm-alpine

# Instalar dependencias del sistema
RUN apk add --no-cache \
    nginx \
    supervisor \
    libpng-dev \
    libjpeg-turbo-dev \
    libwebp-dev \
    freetype-dev \
    libzip-dev \
    oniguruma-dev \
    icu-dev \
    curl \
    git \
    unzip \
    netcat-openbsd \
    bash

# Instalar extensiones de PHP
RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        mysqli \
        gd \
        zip \
        intl \
        mbstring \
        opcache \
        bcmath \
        exif

# Configurar opcache para producción
RUN { \
        echo 'opcache.enable=1'; \
        echo 'opcache.memory_consumption=256'; \
        echo 'opcache.interned_strings_buffer=16'; \
        echo 'opcache.max_accelerated_files=10000'; \
        echo 'opcache.revalidate_freq=0'; \
        echo 'opcache.validate_timestamps=0'; \
    } > /usr/local/etc/php/conf.d/opcache.ini

# Configurar PHP para producción
RUN { \
        echo 'expose_php=Off'; \
        echo 'display_errors=Off'; \
        echo 'log_errors=On'; \
        echo 'error_log=/var/www/html/storage/logs/php-errors.log'; \
        echo 'memory_limit=512M'; \
        echo 'upload_max_filesize=20M'; \
        echo 'post_max_size=20M'; \
        echo 'max_execution_time=600'; \
        echo 'max_input_time=600'; \
        echo 'default_socket_timeout=600'; \
    } > /usr/local/etc/php/conf.d/production.ini

# Configurar Nginx
COPY docker/nginx/nginx.conf /etc/nginx/nginx.conf
COPY docker/nginx/default.conf /etc/nginx/http.d/default.conf

# Configurar PHP-FPM
COPY docker/php-fpm/www.conf /usr/local/etc/php-fpm.d/www.conf

# Configurar Supervisor
COPY docker/supervisor/supervisord.conf /etc/supervisord.conf

# Crear usuario y grupo para la aplicación
RUN addgroup -g 1000 actea \
    && adduser -D -u 1000 -G actea actea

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

# NOTA: Supervisor necesita ejecutarse como root para controlar nginx/php-fpm
# Los procesos individuales (php-fpm, queue workers) corren como usuario actea

# Punto de entrada
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]

# Comando por defecto (ejecutado por supervisor)
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisord.conf"]
