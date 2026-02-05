# Guía: Ver la web en local

Pasos para tener la web funcionando en tu ordenador (ya tienes el repositorio).

---

## Paso 1: Crear el archivo `.env`

En la carpeta del proyecto, crea un archivo llamado **`.env`** (con el punto delante).

Si ya existe **`.env.example`**, puedes copiarlo y renombrar la copia a **`.env`**.

Luego abre **`.env`** y pega esto (o deja que tenga al menos estas líneas):

```
APP_NAME=ACTEA
APP_ENV=local
APP_KEY=base64:d3SisfPqEF0y7WI/MC73SDsZbES/F4M8o9CiNE7uRrc=
APP_DEBUG=true
APP_TIMEZONE=UTC
APP_URL=http://localhost:8000  
APP_LOCALE=es
APP_FALLBACK_LOCALE=es
APP_FAKER_LOCALE=es_ES

APP_MAINTENANCE_DRIVER=file

BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=debug

# Base de datos (Laragon)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=actea
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=minio
QUEUE_CONNECTION=database

CACHE_STORE=file

# MinIO (S3 compatible) - Docker: docker compose -f docker-compose.dev.yml up -d
AWS_ACCESS_KEY_ID=actea_admin
AWS_SECRET_ACCESS_KEY=ActeaSecure2026!
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=actea
AWS_ENDPOINT=http://localhost:9000
AWS_USE_PATH_STYLE_ENDPOINT=true
AWS_URL=http://localhost:9000/actea

# LibreTranslate - Traducción automática (Docker)
LIBRETRANSLATE_URL=http://localhost:5000

MEMCACHED_HOST=127.0.0.1

REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=log
MAIL_SCHEME=null
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="${APP_NAME}"

VITE_APP_NAME="${APP_NAME}"


```

**Importante:** Cambia **`DB_USERNAME`** y **`DB_PASSWORD`** por el usuario y la contraseña de tu MySQL. Si MySQL va con usuario `root` y sin contraseña, déjalos como están.

Si más adelante quieres subir GPX/imágenes desde el panel con Docker (MinIO), en `.env` pon `FILESYSTEM_DISK=minio` y añade las variables AWS/MinIO que vienen en `.env.example`. Si no usas Docker, deja `FILESYSTEM_DISK=public` (o no pongas esa línea y usará el valor por defecto).

---

## Paso 2: Crear la base de datos

En MySQL (HeidiSQL, phpMyAdmin o terminal) crea una base de datos llamada **actea**.

Por terminal:

```
mysql -u root -p -e "CREATE DATABASE actea CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Te pedirá la contraseña de MySQL. Usa el mismo usuario/contraseña que pusiste en `.env`.

---

## Paso 3: Comandos en la carpeta del proyecto (en este orden)

Abre una terminal, ve a la carpeta del proyecto y ejecuta **uno detrás de otro**:

| # | Comando | Para qué sirve |
|---|--------|-----------------|
| 1 | `composer install` | Instala las dependencias de PHP (Laravel, etc.). |
| 2 | `php artisan key:generate` | Genera la clave de la aplicación y la escribe en `.env`. |
| 3 | `php artisan migrate` | Crea las tablas en la base de datos. |
| 4 | `php artisan db:seed` | Crea el usuario del panel (admin@actea.com / Actea@2026). |
| 5 | `php artisan storage:link` | Crea el enlace para que se vean los archivos subidos. |

Si algún comando da error (por ejemplo que ya existe el usuario), anota el mensaje; a veces se puede seguir con el siguiente paso.

---

## Paso 4: Assets (CSS y JS)

En la **misma carpeta del proyecto** ejecuta:

```
npm install
```

Luego **una** de estas dos:

- **`npm run dev`** — para desarrollo: compila y cada vez que cambies algo se actualiza. Déjalo abierto en una terminal.
- **`npm run build`** — compila una vez y ya no hace falta tener nada corriendo.

Para ver la web en local suele usarse **`npm run dev`** y dejar esa terminal abierta.

---

## Paso 5: Arrancar el servidor

Abre **otra terminal**, entra en la carpeta del proyecto y ejecuta:

```
php artisan serve
```

No cierres esta terminal. Ahí te dirá que el servidor está en marcha.

---

## Paso 6: Entrar en la web

Abre el navegador y ve a:

**http://localhost:8000**

Ahí verás la web.

- **Panel de administración:** http://localhost:8000/admin  
  Usuario: **admin@actea.com**  
  Contraseña: **Actea@2026**

- **Mapa de rutas:** http://localhost:8000/rutas  

Si no hay rutas creadas, el mapa estará vacío. Entra al panel → **Rutas** → crea una ruta (nombre, slug, imagen, GPX si tienes) y publícala; luego se verá en el mapa.

---

Y ya está. Con esto deberías tener la web funcionando en local.
