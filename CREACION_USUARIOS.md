# Guía de Creación de Usuarios en Filament

**Proyecto:** Turismo Alto Campo - Backend ACTEA  
**Fecha:** 30 de Enero, 2026

---

## 📋 Resumen

Este documento explica las diferentes formas de crear usuarios en el sistema, con énfasis en la distinción entre roles de **Administrador** y **Editor/Creador**.

---

## 🎯 Dos Formas de Crear Usuarios

### Opción 1: Comando Personalizado (Recomendado para primer setup)

Hemos creado un comando personalizado que permite seleccionar el rol al crear usuarios desde la terminal.

**Comando:**
```bash
php artisan create:filament-user
```

**Interacción:**
```
  Nombre completo:
❯ Juan Pérez

  Email:
❯ juan@actea.com

  Contraseña:
❯ [hidden]

  Rol del usuario:
  [1] Administrador
  [2] Editor/Creador
❯ 1

  ¿Usuario activo? (yes/no) [yes]:
❯ yes

✔ Usuario 'Juan Pérez' creado exitosamente como Administrador
```

#### Características del Comando:
- ✅ Pregunta explícitamente por el rol (Administrador o Editor)
- ✅ Permite activar/desactivar usuario
- ✅ Valida email único
- ✅ Valida contraseña (mínimo 8 caracteres)
- ✅ Hashea contraseña automáticamente
- ✅ Muestra confirmación con el rol seleccionado

#### Uso del Comando:
- **Para crear el primer administrador** (durante instalación)
- **Para crear usuarios rápidamente desde terminal**
- **Para scripts de setup automatizados**

---

### Opción 2: Panel de Filament (Recomendado para uso diario)

Una vez que tienes al menos un administrador, puedes crear usuarios desde el panel web de Filament.

**Acceso:**
1. Ir a: `http://localhost/admin/login`
2. Iniciar sesión como administrador
3. Menú lateral: **Administración → Usuarios**
4. Click en **Nuevo Usuario**

#### Formulario del Panel:

**Sección 1: Información del Usuario**
- **Nombre Completo:** Campo obligatorio
- **Correo Electrónico:** Campo obligatorio, único, validado

**Sección 2: Contraseña**
- **Contraseña:** Mínimo 8 caracteres
- Al editar usuario: dejar en blanco mantiene la contraseña actual
- Al crear usuario: campo obligatorio

**Sección 3: Rol y Permisos**
- **Rol del Usuario:** Dropdown con opciones:
  - 🔴 **Administrador:** Puede aprobar/publicar contenido
  - 🔵 **Editor/Creador:** Solo puede crear borradores y proponer contenido
- **Usuario Activo:** Toggle (activado por defecto)

#### Características del Panel:
- ✅ Interfaz visual intuitiva
- ✅ Validación en tiempo real
- ✅ Vista de lista con filtros por rol y estado
- ✅ Badges de color para identificar roles rápidamente
- ✅ Búsqueda por nombre y email
- ✅ Confirmación antes de eliminar
- ✅ Timestamps de creación/actualización

---

## 🔐 Diferencias entre Roles

### Administrador (`admin`)
**Permisos:**
- ✅ Crear, editar y eliminar usuarios
- ✅ Aprobar contenido pendiente
- ✅ Publicar noticias
- ✅ Acceso completo a todas las secciones
- ✅ Ver panel de usuarios (solo admins)

**Responsabilidades:**
- Gestión del equipo
- Revisión y aprobación de contenido
- Control de publicaciones

---

### Editor/Creador (`creator`)
**Permisos:**
- ✅ Crear borradores de noticias
- ✅ Proponer contenido (status: pendiente)
- ✅ Editar su propio contenido en borrador
- ❌ NO puede publicar directamente
- ❌ NO puede ver panel de usuarios
- ❌ NO puede aprobar contenido

**Responsabilidades:**
- Creación de contenido
- Investigación y redacción
- Subir recursos multimedia

---

## 📊 Flujo de Trabajo de Contenido

```
Editor crea noticia → Estado: BORRADOR
         ↓
Editor propone noticia → Estado: PENDIENTE
         ↓
Admin revisa contenido
         ↓
Admin aprueba → Estado: PUBLICADO
```

---

## 🛠️ Comando Nativo de Filament (No Recomendado)

El comando nativo `php artisan make:filament-user` **NO pregunta por el rol** y crea usuarios con rol `creator` por defecto.

```bash
php artisan make:filament-user
# ⚠️ Siempre crea usuarios como 'creator'
# ⚠️ No permite seleccionar rol durante creación
```

**Limitaciones:**
- ❌ No pregunta por rol
- ❌ Asigna rol 'creator' automáticamente
- ❌ No permite configurar estado activo/inactivo

**¿Cuándo usarlo?**
- Nunca, preferir el comando personalizado `create:filament-user`

---

## 🔧 Implementación Técnica del Comando Personalizado

### Archivo: `app/Console/Commands/CreateFilamentUser.php`

**Firma del comando:**
```php
protected $signature = 'create:filament-user';
protected $description = 'Crea un nuevo usuario de Filament con selección de rol';
```

**Flujo:**
1. Solicitar nombre completo
2. Solicitar email (validar formato y unicidad)
3. Solicitar contraseña (mínimo 8 caracteres, oculta)
4. **Seleccionar rol mediante menú de opciones**
5. Confirmar si el usuario estará activo
6. Crear usuario con `User::create()`
7. Mostrar confirmación con rol seleccionado

**Ventajas:**
- Validación inmediata con `validate()`
- Menú interactivo con `choice()`
- Contraseña oculta con `secret()`
- Confirmación booleana con `confirm()`
- Hasheo automático de contraseña

---

## 🎨 Vista del Panel de Usuarios

### Lista de Usuarios
- **Columnas visibles:**
  - Nombre
  - Email (con icono de sobre)
  - Rol (badge de color)
  - Estado activo (icono check/x)
  - Fecha de creación (oculta por defecto)

### Filtros Disponibles
1. **Filtro por Rol:**
   - Todos
   - Solo Administradores
   - Solo Editores

2. **Filtro por Estado:**
   - Todos los usuarios
   - Solo activos
   - Solo inactivos

### Acciones
- **Editar:** Modificar datos del usuario
- **Eliminar:** Requiere confirmación
- **Acciones masivas:** Eliminar múltiples usuarios

---

## 🚀 Recomendaciones

### Para el Setup Inicial:
1. Usar `php artisan create:filament-user` para crear el primer administrador
2. Iniciar sesión en el panel con ese administrador
3. Desde el panel, crear los demás usuarios del equipo

### Para Uso Diario:
- Usar el **panel de Filament** (Administración → Usuarios)
- Es más intuitivo y visual
- Permite ver listado completo de usuarios
- Filtros y búsqueda integrados

### Para Automatización:
- Usar el comando `create:filament-user` en scripts
- Ideal para entornos de desarrollo/staging
- Puede ejecutarse en CI/CD pipelines

---

## 📝 Ejemplos de Uso

### Crear Administrador Inicial
```bash
php artisan create:filament-user

Nombre completo: Admin Principal
Email: admin@actea.com
Contraseña: [SecurePass123!]
Rol: [1] Administrador
Usuario activo: yes

✔ Usuario 'Admin Principal' creado como Administrador
```

### Crear Editor desde Panel
1. Login como admin
2. Navegación → Administración → Usuarios
3. Botón "Nuevo Usuario"
4. Formulario:
   - Nombre: María García
   - Email: maria@actea.com
   - Contraseña: MariaPass2026
   - Rol: Editor/Creador
   - Activo: Sí
5. Guardar

---

## 🔍 Verificación

### Verificar Usuario Creado (Terminal)
```bash
php artisan tinker
```

```php
// Ver todos los usuarios
\App\Models\User::all(['name', 'email', 'role']);

// Verificar un usuario específico
\App\Models\User::where('email', 'admin@actea.com')->first();

// Contar usuarios por rol
\App\Models\User::where('role', 'admin')->count();
\App\Models\User::where('role', 'creator')->count();
```

### Verificar desde MySQL
```sql
SELECT id, name, email, role, is_active 
FROM users 
ORDER BY created_at DESC;
```

---

## ⚠️ Restricciones de Seguridad

1. **Solo administradores pueden:**
   - Ver el menú de Usuarios
   - Crear nuevos usuarios
   - Editar usuarios existentes
   - Eliminar usuarios
   - Cambiar roles de usuarios

2. **Los editores no pueden:**
   - Acceder al panel de Usuarios
   - Ver lista de usuarios del sistema
   - Modificar su propio rol
   - Activar/desactivar usuarios

3. **Implementación técnica:**
   ```php
   // UserResource.php
   public static function canViewAny(): bool
   {
       return auth()->user()?->isAdmin() ?? false;
   }
   ```

---

## 🐛 Troubleshooting

### Problema: "No puedo ver el menú de Usuarios"
**Causa:** Tu usuario tiene rol 'creator'  
**Solución:** Pedir a un administrador que cambie tu rol a 'admin'

### Problema: "El comando make:filament-user crea solo creators"
**Causa:** Comando nativo de Filament sin personalización  
**Solución:** Usar `php artisan create:filament-user` (nuestro comando personalizado)

### Problema: "No puedo iniciar sesión"
**Causa:** Usuario con `is_active = false`  
**Solución:** Admin debe activar usuario desde el panel

### Problema: "Contraseña no funciona"
**Causa:** Contraseña no hasheada correctamente  
**Solución:** Usar comando personalizado o panel (ambos hashean automáticamente)

---

## 📚 Archivos Relacionados

- `app/Console/Commands/CreateFilamentUser.php` - Comando personalizado
- `app/Filament/Resources/UserResource.php` - Recurso del panel
- `app/Models/User.php` - Modelo con métodos `isAdmin()` y `isCreator()`
- `database/migrations/2026_01_28_000001_add_role_and_active_to_users_table.php` - Migración de campos

---

**Última actualización:** 30 de Enero, 2026
