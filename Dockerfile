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

# 5. Copiar Código y Assets
COPY --from=composer --chown=www-data:www-data /app/vendor ./vendor
COPY --from=node --chown=www-data:www-data /app/public/build ./public/build
COPY --chown=www-data:www-data . .
COPY --from=node --chown=www-data:www-data /app/public ./public

# 6. Permisos
RUN mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache \
    /var/log/supervisor \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache \
    && chmod -R 755 /var/log/supervisor

# Copiar script de entrypoint
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
# Añado esta línea para curar el archivo de "virus" Windows:
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh && chmod +x /usr/local/bin/entrypoint.sh

USER www-data
RUN APP_ENV=testing php artisan filament:assets || true
USER root

# 7. GENERACIÓN SEGURA DE START.SH
# Usamos 'cat <<EOF' que es mucho más limpio y seguro que múltiples 'echo'.
# Este script se ejecuta CADA VEZ que inicia el contenedor, leyendo las variables actuales.
RUN echo '#!/bin/sh' > /start.sh && \
    echo 'echo "Configurando Apache con LDAP..."' >> /start.sh && \
    echo 'cat > /etc/apache2/sites-available/000-default.conf <<EOF' >> /start.sh && \
    echo '<VirtualHost *:80>' >> /start.sh && \
    echo '    DocumentRoot /var/www/html/public' >> /start.sh && \
    echo '    <Directory "/var/www/html/public">' >> /start.sh && \
    echo '        Options Indexes FollowSymLinks' >> /start.sh && \
    echo '        AllowOverride All' >> /start.sh && \
    echo '        # --- Bloque LDAP Inyectado ---' >> /start.sh && \
    echo '        AuthType Basic' >> /start.sh && \
    echo '        AuthName "Acceso Restringido Actea"' >> /start.sh && \
    echo '        AuthBasicProvider ldap' >> /start.sh && \
    echo '        # Usamos comillas dobles para que la shell expanda la variable pero proteja los caracteres' >> /start.sh && \
    echo '        AuthLDAPURL "$LDAP_URL"' >> /start.sh && \
    echo '        AuthLDAPBindDN "$LDAP_BIND_DN"' >> /start.sh && \
    echo '        AuthLDAPBindPassword "$LDAP_BIND_PASSWORD"' >> /start.sh && \
    echo '        Require valid-user' >> /start.sh && \
    echo '    </Directory>' >> /start.sh && \
    echo '</VirtualHost>' >> /start.sh && \
    echo 'EOF' >> /start.sh && \
    echo 'echo "Iniciando Apache..."' >> /start.sh && \
    echo 'exec apache2-foreground' >> /start.sh && \
    chmod +x /start.sh

EXPOSE 80

CMD ["/start.sh"]
# Exponer puerto 80
EXPOSE 80

CMD ["/start.sh"]
