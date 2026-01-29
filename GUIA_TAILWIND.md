#  Guía de Desarrollo - ACTEA

Esta guía contiene todo lo necesario para preparar tu entorno de trabajo, ejecutar el proyecto y entender el sistema de diseño basado en Tailwind CSS.

---

##  Requisitos Previos

Antes de empezar, asegúrate de tener instalado lo siguiente en tu ordenador:

1.  **PHP (Versión 8.2 o superior)**: Recomendamos la versión **8.2.3**. Puedes comprobarlo escribiendo `php -v` en tu terminal.
2.  **Node.js**: Necesario para compilar los estilos de Tailwind. [Descárgalo aquí](https://nodejs.org/).
3.  **Composer**: El gestor de paquetes de PHP. [Descárgalo aquí](https://getcomposer.org/).

---

##  Configuración Inicial (Solo la primera vez)

Si es la primera vez que descargas el proyecto, debes instalar las "piezas" que lo hacen funcionar:

1.  Abre una terminal en la carpeta del proyecto.
2.  **Instala las dependencias de PHP**:
    ```powershell
    composer install
    ```
3.  **Instala las dependencias de JavaScript y Tailwind**:
    ```powershell
    npm install
    ```
4.  **Configura el archivo de entorno**:
    Copia el archivo `.env.example` y cámbiale el nombre a `.env`. Luego ejecuta:
    ```powershell
    php artisan key:generate
    ```

---

##  Cómo Poner en Marcha el Proyecto

Para trabajar en la web, necesitas tener **dos terminales abiertas al mismo tiempo**:

### Terminal 1: El "Cerebro" Visual (Vite)
Este comando se encarga de que cualquier cambio que hagas en el HTML o CSS se vea reflejado al instante.
```powershell
npm run dev
```
*Déjala abierta. Si la cierras, los estilos de Tailwind dejarán de funcionar.*

### Terminal 2: El "Corazón" (Servidor Laravel)
Este comando arranca el servidor para que puedas ver la página en tu navegador.
```powershell
php artisan serve
```
*Al ejecutarlo, te dará una dirección como `http://127.0.0.1:8000`. Cópiala y pégala en tu navegador.*

---

##  Guía Rápida de Tailwind CSS

No necesitas saber CSS complejo. Tailwind usa "clases" que añades directamente a las etiquetas HTML.

###  Colores Oficiales de ACTEA
(Configurados en `tailwind.config.js`)

| Clase | Visualmente | Uso |
| :--- | :--- | :--- |
| `bg-verde-bosque`  | Fondo verde oscuro de la marca. |
| `text-verde-claro` | Texto para resaltar y botones. |
| `text-blanco-nieve` | Texto blanco principal. |
| `bg-blanco-fondo` | Color de fondo suave para las páginas. |

###  Trucos de Espaciado
- `p-4`: Deja aire **dentro** de una caja (Padding).
- `m-4`: Deja aire **fuera** de una caja (Margin).
- `mx-auto`: Centra un elemento horizontalmente.
- `w-full`: Hace que algo ocupe todo el ancho disponible.

###  Adaptación a Móviles (Responsive)
Por defecto, las clases son para **móvil**. Si quieres que algo cambie en pantallas más grandes, usa prefijos:
- `text-sm`: Texto pequeño en todos lados.
- `md:text-base`: Texto normal a partir de tablets.
- `lg:text-xl`: Texto grande en ordenadores.

###  Flexbox: Cómo alinear cosas
Añade `class="flex"` a un contenedor para alinear sus hijos:
- `flex-row`: En línea (horizontal).
- `flex-col`: En columna (vertical).
- `items-center`: Centra los elementos verticalmente.
- `gap-4`: Separa los elementos entre sí.

---

##  ¿Dónde toco cada cosa?
- **¿Cambiar el menú?** → `resources/views/components/header.blade.php`
- **¿Cambiar el pie de página?** → `resources/views/layouts/app.blade.php` (al final)
- **¿Crear contenido nuevo?** → `resources/views/` (aquí están todas las páginas)
- **¿Añadir colores nuevos?** → `tailwind.config.js`
