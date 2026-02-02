# Variables de Entorno Requeridas en Coolify

Asegúrate de que estas variables estén configuradas en Coolify → Application → Environment Variables:

## Variables CRÍTICAS para HTTPS:
APP_ENV=production
APP_URL=https://proyectoactea.com

## Variables de Base de Datos (ya configuradas):
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=actea
DB_USERNAME=adminactea
DB_PASSWORD=Actea@2026

## Variables de Sesión (IMPORTANTE para login):
SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax

## Variables de Cache:
CACHE_DRIVER=file
QUEUE_CONNECTION=database

## Importante para Traefik/Coolify:
TRUSTED_PROXIES=*
