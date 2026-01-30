# 🏔️ Proyecto ACTEA - Sistema de Gestión de Turismo y Senderismo

**Backend API REST + Panel de Administración**

Panel de administración construido con **Laravel 12** + **Filament 3**, con API REST para consumo del frontend SPA.

---

## 📚 Documentación

- **[SETUP_GUIDE.md](SETUP_GUIDE.md)** - Instalación completa, Docker, MinIO, comandos, troubleshooting
- **[PROJECT_DOCUMENTATION.md](PROJECT_DOCUMENTATION.md)** - Arquitectura MVC, API REST, gestión de noticias, flujos de trabajo

---

## ⚡ Inicio Rápido

### Requisitos

- PHP 8.2+
- MySQL 8.0+
- Composer
- Docker Desktop (para MinIO y LibreTranslate)

### Instalación Básica

```bash
# 1. Clonar repositorio
git clone [URL_REPOSITORIO]
cd actea

# 2. Instalar dependencias
composer install

# 3. Configurar entorno
cp .env.example .env
php artisan key:generate

# 4. Configurar base de datos en .env
DB_DATABASE=actea
DB_USERNAME=root
DB_PASSWORD=

# 5. Iniciar Docker (MinIO + LibreTranslate)
docker-compose up -d

# 6. Ejecutar migraciones
php artisan migrate

# 7. Configurar MinIO
php artisan minio:setup

# 8. Crear usuario admin
php artisan user:create --role=admin

# 9. Iniciar servidor
php artisan serve
```

**Panel Admin:** http://localhost:8000/admin  
**API Base:** http://localhost:8000/api  
**MinIO Console:** http://localhost:9001

---

## 🎯 Características Principales

### ✅ Sistema de Noticias
- CRUD completo con panel de administración Filament
- Imágenes optimizadas automáticamente (1920x1080 + preview 500px)
- Adjuntar PDFs
- Sistema de aprobación (Borrador → Pendiente → Publicado)
- Traducción automática Español ↔ Inglés

### ✅ API REST
- `GET /api/news` - Listado paginado de noticias
- `GET /api/news/{slug}` - Detalle de noticia por slug
- `GET /api/news/latest/{count}` - Últimas N noticias
- Soporte multiidioma (`?lang=es|en`)
- Respuestas JSON optimizadas

### ✅ Gestión de Usuarios
- Roles: Administrador / Editor
- Command personalizado: `php artisan user:create --role=admin`
- Protección de rutas con middleware

### ✅ Almacenamiento en la Nube
- MinIO (S3 compatible) para archivos multimedia
- Bucket público con acceso directo
- Estructura normalizada de base de datos

---

## 🛠️ Stack Tecnológico

| Componente | Tecnología | Versión |
|------------|------------|---------|
| Framework | Laravel | 12.x |
| Admin Panel | Filament | 3.3.47 |
| PHP | PHP | 8.2.30 |
| Base de Datos | MySQL | 8.0+ |
| Storage | MinIO | Latest |
| Traducción | LibreTranslate | Latest |
| Procesamiento de Imágenes | Intervention/Image | 3.11.6 |

---

## 📖 Documentación Completa

Para información detallada sobre instalación, arquitectura, y uso del sistema, consulta:

- **[SETUP_GUIDE.md](SETUP_GUIDE.md)** - Guía completa de instalación
- **[PROJECT_DOCUMENTATION.md](PROJECT_DOCUMENTATION.md)** - Arquitectura y funcionalidades

---

## 📝 Licencia

MIT License

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
