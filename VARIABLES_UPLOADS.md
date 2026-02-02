# ⚠️ VARIABLES ADICIONALES REQUERIDAS EN COOLIFY

Ve a **Coolify → Application → Environment Variables** y agrega/verifica:

## Variables para File Uploads:
FILESYSTEM_DISK=public
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax

## Variables ya configuradas (verificar):
APP_ENV=production
APP_URL=https://proyectoactea.com
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=actea
DB_USERNAME=adminactea
DB_PASSWORD=Actea@2026

## Importante:
- FILESYSTEM_DISK=public permite que archivos subidos sean accesibles vía web
- SESSION_SECURE_COOKIE=true es obligatorio para HTTPS
- SESSION_SAME_SITE=lax permite cookies en requests cross-origin
