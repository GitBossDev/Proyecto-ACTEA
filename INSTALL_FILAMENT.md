# Instalación Rápida - Filament Panel ACTEA

## Pasos de Instalación

### 1. Instalar Dependencias

```bash
composer update
```

### 2. Instalar Filament Panel

```bash
php artisan filament:install --panels
```

Durante la instalación te preguntará:
- Panel ID: `admin` (dejar por defecto)
- Panel path: `/admin` (dejar por defecto)

### 3. Ejecutar Migraciones

```bash
php artisan migrate
```

### 4. Crear Usuario Administrador

**Opción A: Comando Interactivo (Recomendado)**

```bash
php artisan make:filament-user
```

Te pedirá:
- Name: `Tu Nombre`
- Email: `tu@email.com`
- Password: `tu_contraseña_segura`

**Opción B: Usar Seeder**

```bash
php artisan db:seed --class=AdminUserSeeder
```

Esto creará:
- Email: `admin@actea.com`
- Password: `password`

⚠️ **IMPORTANTE:** Cambiar estos datos en producción.

### 5. Acceder al Panel

1. Iniciar el servidor:
```bash
php artisan serve
```

2. Abrir en el navegador:
```
http://localhost:8000/admin
```

3. Iniciar sesión con las credenciales creadas

## Crear Primer Recurso (Ejemplo)

```bash
# Crear un recurso completo de ejemplo
php artisan make:filament-resource Category --generate

# Ejecutar la migración generada
php artisan migrate
```

Refresca el panel admin y verás el nuevo recurso "Categories" en el menú.

## Comandos Útiles de Filament

```bash
# Crear recurso completo (modelo + migración + resource)
php artisan make:filament-resource NombreModelo --generate

# Crear recurso para modelo existente
php artisan make:filament-resource NombreModelo

# Crear widget
php artisan make:filament-widget NombreWidget

# Crear página personalizada
php artisan make:filament-page NombrePagina

# Actualizar Filament
php artisan filament:upgrade

# Ver lista de usuarios de Filament
php artisan filament:user
```

## Personalización

### Cambiar Colores del Panel

Editar `app/Providers/Filament/AdminPanelProvider.php`:

```php
->colors([
    'primary' => Color::Amber,
])
```

### Cambiar Logo

1. Colocar logo en `public/images/logo.png`
2. Configurar en el PanelProvider:

```php
->brandLogo(asset('images/logo.png'))
```

### Habilitar Dark Mode

```php
->darkMode(false) // Deshabilitar
->darkMode(true)  // Habilitar
```

## Verificación de Instalación

✅ Filament instalado correctamente si:
- Puedes acceder a `/admin`
- Ves la pantalla de login
- Puedes iniciar sesión
- Ves el dashboard

## Problemas Comunes

### Error: "Target class [FilamentPanelProvider] does not exist"

```bash
composer dump-autoload
php artisan optimize:clear
```

### Error 404 en /admin

```bash
php artisan route:clear
php artisan route:cache
```

### Assets no se cargan

```bash
php artisan filament:assets
npm run build
```

## Próximos Pasos

1. Lee la documentación completa en [DocBackend.md](DocBackend.md)
2. Crea tus primeros recursos para tus modelos
3. Personaliza el dashboard con widgets
4. Implementa roles y permisos si es necesario

---

Para más información, consulta la [documentación oficial de Filament](https://filamentphp.com/docs).
