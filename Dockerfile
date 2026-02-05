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

# 3. GENERACIÓN DINÁMICA DE LA CONFIGURACIÓN
# Creamos un script 'start.sh' que sobrescribirá el 000-default.conf al arrancar
# usando las variables de entorno reales.
# Usamos paréntesis para agrupar y evitar confusiones de sintaxis en el editor
RUN echo '#!/bin/sh' > /start.sh && \
    { \
    echo 'echo "Generando configuracion LDAP..."'; \
    echo 'CONF=/etc/apache2/sites-available/000-default.conf'; \
    echo 'echo "<VirtualHost *:80>" > $CONF'; \
    echo 'echo "    DocumentRoot /var/www/html" >> $CONF'; \
    echo 'echo "    PassEnv LDAP_URL LDAP_BIND_DN LDAP_BIND_PASSWORD" >> $CONF'; \
    echo 'echo "    <Directory \"/var/www/html\">" >> $CONF'; \
    echo 'echo "        Options Indexes FollowSymLinks" >> $CONF'; \
    echo 'echo "        AllowOverride All" >> $CONF'; \
    echo 'echo "        AuthType Basic" >> $CONF'; \
    echo 'echo "        AuthName \"Acceso Restringido - LDAP\"" >> $CONF'; \
    echo 'echo "        AuthBasicProvider ldap" >> $CONF'; \
    echo 'echo "        AuthLDAPURL \"${LDAP_URL}\"" >> $CONF'; \
    echo 'echo "        AuthLDAPBindDN \"${LDAP_BIND_DN}\"" >> $CONF'; \
    echo 'echo "        AuthLDAPBindPassword \"${LDAP_BIND_PASSWORD}\"" >> $CONF'; \
    echo 'echo "        Require valid-user" >> $CONF'; \
    echo 'echo "    </Directory>" >> $CONF'; \
    echo 'echo "</VirtualHost>" >> $CONF'; \
    echo 'exec apache2-foreground'; \
    } >> /start.sh && \
    chmod +x /start.sh

# 4. Cambiamos el comando de inicio para usar nuestro script
CMD ["/start.sh"]

# ==========================================
# Stage 4: Imagen Final de Producción (APACHE)
# ==========================================
# Usamos Debian en lugar de Alpine porque tiene mejor soporte nativo para módulos LDAP de Apache
FROM php:8.2-apache

ARG APP_ENV
ARG APP_DEBUG

ENV APP_ENV=${APP_ENV:-production}
ENV APP_DEBUG=${APP_DEBUG:-false}

# 1. Instalar dependencias del sistema y librerías para extensiones
# Cambiamos 'apk' (Alpine) por 'apt-get' (Debian)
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

# 2. Habilitar módulos de Apache requeridos por el PDF y Laravel
# authnz_ldap: Para el login obligatorio [cite: 27]
# rewrite: Para que funcionen las rutas de Laravel
RUN a2enmod ldap authnz_ldap rewrite

# 3. Instalar extensiones de PHP (Incluyendo LDAP)
RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-configure ldap --with-libdir=lib/x86_64-linux-gnu/ \
    && docker-php-ext-install -j$(nproc) \
    pdo_mysql \
    mysqli \
    gd \
    zip \
    intl \
    mbstring \
    opcache \
    bcmath \
    exif \
    ldap

# 4. Configurar PHP para producción (Igual que tenías)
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

# 5. GENERACIÓN DINÁMICA DE LA CONFIGURACIÓN DE APACHE (La clave del LDAP)
# Este script reemplaza a tu nginx.conf y fuerza el login LDAP al arrancar
RUN echo '#!/bin/sh' > /start.sh && \
    { \
    echo 'echo "Configurando Apache con LDAP..."'; \
    echo 'CONF=/etc/apache2/sites-available/000-default.conf'; \
    echo 'echo "<VirtualHost *:80>" > $CONF'; \
    echo 'echo "    DocumentRoot /var/www/html/public" >> $CONF'; \
    echo 'echo "    PassEnv LDAP_URL LDAP_BIND_DN LDAP_BIND_PASSWORD" >> $CONF'; \
    echo 'echo "    <Directory \"/var/www/html/public\">" >> $CONF'; \
    echo 'echo "        Options Indexes FollowSymLinks" >> $CONF'; \
    echo 'echo "        AllowOverride All" >> $CONF'; \
    echo 'echo "        AuthType Basic" >> $CONF'; \
    echo 'echo "        AuthName \"Acceso Restringido - LDAP\"" >> $CONF'; \
    echo 'echo "        AuthBasicProvider ldap" >> $CONF'; \
    echo 'echo "        AuthLDAPURL \"${LDAP_URL}\"" >> $CONF'; \
    echo 'echo "        AuthLDAPBindDN \"${LDAP_BIND_DN}\"" >> $CONF'; \
    echo 'echo "        AuthLDAPBindPassword \"${LDAP_BIND_PASSWORD}\"" >> $CONF'; \
    echo 'echo "        Require valid-user" >> $CONF'; \
    echo 'echo "    </Directory>" >> $CONF'; \
    echo 'echo "</VirtualHost>" >> $CONF'; \
    echo 'echo "Iniciando Apache..."'; \
    echo 'exec apache2-foreground'; \
    } >> /start.sh && \
    chmod +x /start.sh

# 6. Copiar Código y Assets (Manteniendo tu estructura)
# Nota: Usamos www-data que es el usuario nativo de Apache en estas imágenes
COPY --from=composer --chown=www-data:www-data /app/vendor ./vendor
COPY --from=node --chown=www-data:www-data /app/public/build ./public/build
COPY --chown=www-data:www-data . .
COPY --from=node --chown=www-data:www-data /app/public ./public

# 7. Permisos y Directorios
RUN mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# 8. Assets de Filament (Igual que tenías)
USER www-data
RUN APP_ENV=testing php artisan filament:assets || true
USER root

# Exponer puerto 80
EXPOSE 80

# Comando de inicio: Ejecuta nuestro script que inyecta LDAP y levanta Apache
CMD ["/start.sh"]