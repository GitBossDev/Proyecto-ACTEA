# Informe: Carrusel de rutas destacadas (cambio de enfoque)

## Resumen

El carrusel de “Rutas Destacadas” en la página de inicio **ya no usa datos enviados por el controlador** (PHP). Ahora las rutas se **cargan por JavaScript** desde la API y el **contador de visitas** se registra en el servidor **una vez por sesión** cuando el usuario hace click en una ruta. Además se ha añadido el botón **“Cómo llegar”** en la página de detalle de ruta.

---

## Qué teníamos pensado inicialmente vs qué hay ahora

- **Antes (plan inicial implícito):** El HomeController enviaba a la vista una colección `$rutasDestacadas` (por ejemplo 5 rutas en orden aleatorio o por criterio fijo). La vista hacía un `@foreach` y pintaba cada ruta con el componente `<x-cartaRuta>`. El contador de visitas podía ser un endpoint API sin control por sesión.

- **Ahora (implementado):**
  1. **Datos del carrusel:** La página de inicio **no recibe** rutas desde el controlador. El carrusel se rellena con **JavaScript** llamando a **GET /api/routes/featured**, que devuelve las **5 rutas más visitadas** (orden: más visitas primero; en empate, orden alfabético por nombre). Así el bloque “Rutas Destacadas” refleja el contenido más visto.
  2. **Contador de visitas:** Al hacer click en una ruta del carrusel (o en “Ver Detalles”), el front envía **POST /rutas/{slug}/view** (ruta **web**, no API). El servidor solo incrementa el contador **una vez por sesión** por ruta (usando la sesión de Laravel). La respuesta JSON es solo para uso técnico; no se muestra ningún mensaje al usuario en el front.
  3. **Aspecto visual:** Se mantiene el mismo diseño que antes: misma estructura y clases que el antiguo componente `cartaRuta`, pero la carta ahora es un **template** en la vista que el JS clona y rellena con los datos de la API. El componente Blade `<x-cartaRuta>` se ha eliminado.

---

## Cambios técnicos realizados

### Backend

- **Nuevo controlador:** `App\Http\Controllers\RouteViewController` con el método **`incrementarVisitas($slug)`**. Comprueba en sesión si esa ruta ya fue contabilizada en la sesión actual; si no, incrementa `views_count` y guarda el slug en sesión. Ruta asignada: **POST /rutas/{slug}/view**, nombre **`rutas.view`**.
- **Ruta web:** En `routes/web.php` se añadió la ruta anterior (middleware `web` para tener sesión).
- **API:** Se eliminó **POST /api/routes/{slug}/view** de `routes/api.php` y el método **`incrementView`** de `RouteController` (API), para centralizar la lógica en la ruta web con sesión.
- **HomeController:** Ya no obtiene ni envía `$rutasDestacadas` a la vista de inicio.

### Vista de inicio

- La sección del carrusel ya no hace `@foreach($rutasDestacadas)` ni usa `<x-cartaRuta>`.
- El contenedor **`#carousel-track`** queda vacío; las tarjetas las inyecta el script **carrousel-rutas.js** clonando el **template** `#ruta-destacada-card-template` (misma estructura/clases que la antigua carta).
- Se añadió **@push('scripts')** con **@vite(['resources/js/carrousel-rutas.js'])** para cargar el script solo en la página de inicio.

### JavaScript

- **Nuevo archivo:** `resources/js/carrousel-rutas.js`. Al cargar la página, pide **GET /api/routes/featured**, pinta las tarjetas en el carrusel y, al hacer click en una carta o en “Ver Detalles”, envía **POST /rutas/{slug}/view** (con cookie de sesión y CSRF) y luego redirige a la página de la ruta. No hay spinners ni mensajes de “no hay rutas”.
- **carrousel.js:** Sigue controlando los botones prev/next del carrusel de rutas; se eliminó la inicialización del segundo carrusel (noticias) porque ese bloque no está activo en la vista.

### Detalle de ruta y “Cómo llegar”

- En la página **detalle de ruta** (`ruta-detalle.blade.php`) se añadió el botón **“Cómo llegar”** (`#ruta-como-llegar`).
- **route-detail.js** rellena su `href` con `google_maps_url` de la API si existe, o con una URL de Google Maps direcciones construida con `start_latitude` y `start_longitude` (`https://www.google.com/maps/dir/?api=1&destination=lat,lng`). El botón solo se muestra si hay URL o coordenadas.

### Limpieza

- Eliminado el componente **`resources/views/components/cartaRuta.blade.php`**.
- **vite.config.js:** Añadido el entry **`resources/js/carrousel-rutas.js`**.
- **GUIA GENERAL TODO EL JS.md:** Añadida la sección del carrusel de rutas destacadas, actualizada la de route-detail (botón “Cómo llegar”) y las tablas de referencias Vite y de rutas API/controladores.

---

## Cómo explicarlo al equipo

- **Rutas destacadas = las 5 más visitadas.** El listado del carrusel sale de la API **featured**, que ordena por `views_count` descendente y nombre ascendente. No es una lista fija ni aleatoria en PHP.
- **Un click = una visita por sesión.** Para que el ranking sea útil y no inflable, cada usuario solo suma una visita por ruta por sesión. Eso se controla en el servidor con la sesión Laravel (ruta web **rutas.view**), no en la API pública.
- **El front no muestra mensajes del POST.** El usuario solo hace click y va a la ruta; la respuesta del POST (p. ej. `counted: true/false`) es solo para depuración o herramientas.
- **Mismo diseño, otra fuente de datos.** Las tarjetas del carrusel se ven igual que antes porque se reutiliza la misma estructura y clases en un template que el JS rellena con la respuesta de **featured**.
- **“Cómo llegar”** en detalle de ruta abre Google Maps (app o web) con el destino ya puesto, usando los datos que ya devolvía la API (`google_maps_url` o coordenadas de inicio).

Si necesitáis más detalle de algún archivo o flujo, se puede ampliar en la guía JS o en este informe.
