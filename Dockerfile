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

# 1. Instalar librerías del sistema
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

# 2. Habilitar módulos de Apache necesarios para LDAP
RUN a2enmod ldap authnz_ldap rewrite headers

# 3. Instalar extensiones PHP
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

# 5.0 Copiamos la aplicación y los assets compilados
COPY --chown=www-data:www-data . .
COPY --from=node --chown=www-data:www-data /app/public/build ./public/build

# ===================================================================
# EL BÚNKER DE SEGURIDAD (Añade esta línea obligatoriamente)
# Guardamos una copia de 'build' en una carpeta que NO sea volumen (/app/)
# ===================================================================
RUN mkdir -p /app/assets_backup && cp -r ./public/build/* /app/assets_backup/

# 5.1 Copiar Código y Assets
COPY --from=composer --chown=www-data:www-data /app/vendor ./vendor
COPY --from=node --chown=www-data:www-data /app/public/build ./public/build

# === AQUÍ ESTÁ LA MAGIA DEL BÚNKER (AÑADIR ESTO) ===
# Hacemos una copia de seguridad de los assets compilados en una ruta segura
RUN mkdir -p /app/assets_backup && cp -r ./public/build/* /app/assets_backup/
# ===================================================

COPY --chown=www-data:www-data . .
COPY --from=node --chown=www-data:www-data /app/public ./public

# 6. Permisos
RUN mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache \
    /var/log/supervisor \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache \
    && chmod -R 755 /var/log/supervisor

# 7. Configurar Entrypoint (Laravel Setup)
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh && chmod +x /usr/local/bin/entrypoint.sh

# 8. Script de inicio de Apache (Runtime Config)
# Creamos un script limpio que configure Apache al arrancar
RUN echo '#!/bin/bash' > /start_apache.sh && \
    echo 'set -e' >> /start_apache.sh && \
    echo 'echo "🔧 Configurando Apache con LDAP..."' >> /start_apache.sh && \
    echo 'cat > /etc/apache2/sites-available/000-default.conf <<EOF' >> /start_apache.sh && \
    echo '<VirtualHost *:80>' >> /start_apache.sh && \
    echo '    DocumentRoot /var/www/html/public' >> /start_apache.sh && \
    echo '    <Directory "/var/www/html/public">' >> /start_apache.sh && \
    echo '        Options Indexes FollowSymLinks' >> /start_apache.sh && \
    echo '        AllowOverride All' >> /start_apache.sh && \
    echo '        # --- Bloque LDAP ---' >> /start_apache.sh && \
    echo '        AuthType Basic' >> /start_apache.sh && \
    echo '        AuthName "Acceso Restringido Actea"' >> /start_apache.sh && \
    echo '        AuthBasicProvider ldap' >> /start_apache.sh && \
    echo '        AuthLDAPURL "${LDAP_URL}"' >> /start_apache.sh && \
    echo '        AuthLDAPBindDN "${LDAP_BIND_DN}"' >> /start_apache.sh && \
    echo '        AuthLDAPBindPassword "${LDAP_BIND_PASSWORD}"' >> /start_apache.sh && \
    echo '        Require valid-user' >> /start_apache.sh && \
    echo '    </Directory>' >> /start_apache.sh && \
    echo '    ErrorLog \${APACHE_LOG_DIR}/error.log' >> /start_apache.sh && \
    echo '    CustomLog \${APACHE_LOG_DIR}/access.log combined' >> /start_apache.sh && \
    echo '</VirtualHost>' >> /start_apache.sh && \
    echo 'EOF' >> /start_apache.sh && \
    echo 'echo "🚀 Iniciando Apache en primer plano..."' >> /start_apache.sh && \
    echo 'exec apache2-foreground' >> /start_apache.sh && \
    chmod +x /start_apache.sh

# Publicar assets de Filament (Opcional, mejor en entrypoint, pero seguro aquí)
USER www-data
RUN APP_ENV=testing php artisan filament:assets || true
USER root

EXPOSE 80

# === PUNTO CRÍTICO ===
# Usamos ENTRYPOINT para ejecutar las tareas de Laravel (migraciones, cache, bunker)
# Usamos CMD para indicar qué comando debe correr el entrypoint al terminar (Apache)
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["/start_apache.sh"]