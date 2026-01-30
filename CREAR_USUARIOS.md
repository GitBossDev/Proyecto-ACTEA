# Instrucciones para Crear Usuarios

## Base de datos limpia
Se ha ejecutado `php artisan migrate:fresh` - todas las tablas están vacías.

## Crear usuarios desde comando

### Modo interactivo
```bash
php artisan user:create
```
El comando preguntará:
- Nombre del usuario
- Email
- Contraseña
- Rol (admin o editor)

### Modo directo con parámetros
```bash
# Crear administrador
php artisan user:create --name="Admin Actea" --email="admin@actea.com" --password="Admin@2026" --role=admin

# Crear editor
php artisan user:create --name="Editor Actea" --email="editor@actea.com" --password="Editor@2026" --role=editor
```

## Opciones disponibles
- `--name` : Nombre completo del usuario
- `--email` : Email único (será el login)
- `--password` : Contraseña (mínimo 8 caracteres)
- `--role` : `admin` o `editor` (por defecto: editor)

## Validaciones
- Email debe ser único
- Contraseña mínimo 8 caracteres
- Rol solo puede ser "admin" o "editor"

## Acceso al panel
Una vez creado el usuario, accede a: http://localhost/admin
- Email: el que configuraste
- Password: el que configuraste

## Diferencias entre roles
- **Admin**: Acceso completo, puede crear/editar/eliminar todo
- **Editor**: Puede crear/editar noticias, pero no tiene acceso a configuración del sistema
