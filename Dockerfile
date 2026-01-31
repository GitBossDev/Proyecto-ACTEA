# Dockerfile para Proyecto ACTEA - Laravel 12
# Optimizado para producción con PHP 8.2 + Nginx

# ==========================================
# Stage 1: Dependencias de Composer
# ==========================================
FROM composer:2.7 AS composer

WORKDIR /app

# Copiar archivos de dependencias
COPY composer.json composer.lock ./

# Instalar dependencias de producción (sin dev)
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-autoloader \
    --prefer-dist \
    --optimize-autoloader

# Copiar código fuente
COPY . .

# Generar autoloader optimizado
RUN composer dump-autoload --optimize --classmap-authoritative

# ==========================================
# Stage 2: Dependencias de Node.js
# ==========================================
FROM node:20-alpine AS node

WORKDIR /app

# Copiar archivos de dependencias
COPY package*.json ./

# Instalar dependencias de Node
RUN npm ci --only=production

# Copiar código fuente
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
    unzip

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
        echo 'memory_limit=512M'; \
        echo 'upload_max_filesize=10M'; \
        echo 'post_max_size=10M'; \
        echo 'max_execution_time=120'; \
    } > /usr/local/etc/php/conf.d/production.ini

# Configurar Nginx
COPY docker/nginx/nginx.conf /etc/nginx/nginx.conf
COPY docker/nginx/default.conf /etc/nginx/http.d/default.conf

# Configurar Supervisor
COPY docker/supervisor/supervisord.conf /etc/supervisord.conf

# Crear usuario y grupo para la aplicación
RUN addgroup -g 1000 actea \
    && adduser -D -u 1000 -G actea actea

WORKDIR /var/www/html

# Copiar dependencias desde stage de composer
COPY --from=composer --chown=actea:actea /app/vendor ./vendor

# Copiar assets compilados desde stage de node
COPY --from=node --chown=actea:actea /app/public/build ./public/build

# Copiar código fuente
COPY --chown=actea:actea . .

# Crear directorios necesarios con permisos correctos
RUN mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    && chown -R actea:actea storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# Copiar script de entrypoint
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Exponer puerto 80
EXPOSE 80

# Cambiar a usuario no-root
USER actea

# Punto de entrada
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]

# Comando por defecto (ejecutado por supervisor)
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisord.conf"]
