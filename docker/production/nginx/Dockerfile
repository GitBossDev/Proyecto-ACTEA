FROM nginx:alpine

# Borramos la configuración por defecto
RUN rm /etc/nginx/conf.d/default.conf

# Copiamos nuestra configuración personalizada
# Nota: La ruta de origen es relativa al 'context' que definiremos en el yaml
COPY ./docker/production/nginx/nginx.conf /etc/nginx/nginx.conf
#COPY ./docker/production/nginx/nginx.conf /etc/nginx/conf.d/default.conf

# 2. IMPORTANTE: Copiamos el código de la carpeta public al contenedor de Nginx
# Esto asegura que Nginx pueda servir los archivos estáticos directamente.
COPY ./public /var/www/public