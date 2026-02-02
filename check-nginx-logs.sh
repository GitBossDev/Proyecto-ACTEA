#!/bin/sh

# Script para revisar logs de Nginx y PHP-FPM en producción

echo "=========================================="
echo "🔍 LOGS DE NGINX ERROR"
echo "=========================================="
tail -n 100 /var/log/nginx/error.log

echo ""
echo "=========================================="
echo "🔍 LOGS DE PHP-FPM ERROR"
echo "=========================================="
tail -n 100 /usr/local/var/log/php-fpm.log 2>/dev/null || tail -n 100 /var/log/php-fpm/error.log 2>/dev/null || tail -n 100 /var/log/php8.2-fpm.log 2>/dev/null || echo "No se encontró log de PHP-FPM"

echo ""
echo "=========================================="
echo "🔍 ÚLTIMAS LÍNEAS DE ACCESS LOG"
echo "=========================================="
tail -n 50 /var/log/nginx/access.log | grep "upload-file"

echo ""
echo "=========================================="
echo "✅ Revisión completada"
echo "=========================================="
