# Dockerfile para Proyecto ACTEA - Laravel 12
# Optimizado para producción con PHP 8.2 + Nginx + Supervisor

# ==========================================
# Stage 1: Dependencias de Composer
# ==========================================
FROM composer:2.7 AS composer

WORKDIR /app

# [SOLUCIÓN] Forzamos entorno local durante el build para evitar
# que Composer o los scripts fallen buscando secretos de producción.
ENV APP_ENV=local

# Copiar SOLO composer.json y composer.lock primero (cache layer)
COPY composer.json composer.lock ./

# Instalar dependencias de producción (sin dev)
RUN composer install \
    --no-dev \
    --no-autoloader \
    --prefer-dist \
    --ignore-platform-reqs \
    --no-scripts \
    --no-interaction

# Copiar código fuente completo
COPY . .

# Generar autoloader optimizado
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev

# ==========================================
# Stage 2: Dependencias de Node.js
# ==========================================
FROM node:20-alpine AS node

WORKDIR /app

# [SOLUCIÓN] Aseguramos que Node construya sin conflictos de entorno
ENV NODE_ENV=development

# Copiar archivos de dependencias de Node
COPY package*.json ./

# Instalar dependencias
RUN npm ci

# Copiar código fuente necesario para build
COPY . .

# Compilar assets para producción
RUN npm run build

# ==========================================
# Stage 3: LDAP
# ==========================================

FROM php:8.2-apache

# 1. Habilitar módulos LDAP necesarios
RUN a2enmod ldap authnz_ldap

# 2. Instalar dependencias del sistema
RUN apt-get update && apt-get install -y \
    libldap2-dev \
    && rm -rf /var/lib/apt/lists/*

# 3. COOLIFY: Copiamos la config de LDAP directamente dentro de la imagen
# Asumimos que el archivo 'apache-ldap.conf' está en la raíz de tu proyecto (junto al Dockerfile)
COPY apache-ldap.conf /etc/apache2/conf-available/ldap-auth.conf

# 4. Activamos la configuración
RUN a2enconf ldap-auth

# ==========================================
# Stage 4: Imagen Final de Producción
# ==========================================
FROM php:8.2-fpm-alpine

# Argumentos de construcción opcionales
ARG APP_ENV
ARG APP_DEBUG

ENV APP_ENV=${APP_ENV:-production}
ENV APP_DEBUG=${APP_DEBUG:-false}

# Instalar dependencias del sistema (Agrupadas para optimizar capas)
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
    } > /usr/local/etc/php/conf.d/production.ini

# Copiar configuraciones de Nginx y PHP + Supervisor
COPY docker/nginx/nginx.conf /etc/nginx/nginx.conf
COPY docker/nginx/default.conf /etc/nginx/http.d/default.conf
COPY docker/php-fpm/www.conf /usr/local/etc/php-fpm.d/www.conf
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

# Asegurar que public/ tenga los assets correctos
COPY --from=node --chown=actea:actea /app/public ./public

# Crear directorios necesarios con permisos correctos ANTES de ejecutar comandos artisan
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

# [SOLUCIÓN CRÍTICA] Publicar assets de Filament
# Usamos APP_ENV=testing para evitar que Laravel intente conectar a la DB
# durante el build (lo cual fallaría porque no hay DB en el build process).
RUN APP_ENV=testing php artisan filament:assets || true

# Copiar script de entrypoint
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Exponer puerto 80
EXPOSE 80

# Verificar salud del contenedor
# Intervalo: Cada 30s revisa
# Timeout: Si tarda más de 5s, falla
# Start Period: Espera 30s al arrancar antes de revisar (da tiempo a Nginx/PHP a subir)
# Retries: Si falla 3 veces seguidas, marca como Unhealthy
HEALTHCHECK --interval=30s --timeout=5s --start-period=30s --retries=3 \
    CMD curl -f http://localhost/ || exit 1

# Punto de entrada
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]

# Comando por defecto (Ejecutado por Supervisor)
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisord.conf"]