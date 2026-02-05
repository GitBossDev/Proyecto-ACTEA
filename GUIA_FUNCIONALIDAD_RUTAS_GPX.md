# Guía de la Funcionalidad: Rutas y Mapas GPX

Esta guía explica en detalle cómo funciona el sistema de rutas de senderismo de ACTEA: desde la base de datos hasta el mapa interactivo, pasando por el procesamiento de archivos GPX y el filtrado en el frontend.

---

## Resumen de la Funcionalidad

El sistema permite:

1. **Ver un mapa** centrado en Alto Campoo con marcadores por cada ruta.
2. **Pasar el ratón** sobre un marcador para ver el recorrido (track GPX) dibujado en el mapa.
3. **Hacer click** en un marcador para abrir una tarjeta con los detalles de la ruta (nombre, foto, descripción, dificultad, duración, distancia).
4. **Filtrar rutas** por dificultad (baja, media, alta) y por duración (corta, media, larga) usando los selectores; los marcadores se ocultan o muestran al instante.
5. **Ver la ubicación del usuario** en el mapa si acepta compartir su posición (geolocalización).

Todo se hace con **JavaScript Vanilla** (sin frameworks) y **Fetch** para cargar los datos desde el servidor.

---

## Arquitectura: Por qué se hace así

### Problema que se evita

Si cada vez que un usuario entra en la página de rutas el servidor **leyera y procesara** todos los archivos GPX (XML con cientos de puntos), la web sería muy lenta con muchas rutas. Con 50 rutas, el servidor podría tardar varios segundos; con 100, podría colapsar.

### Solución: Calcular una vez, leer muchas veces

- **Al guardar la ruta** (en el Seeder o en el futuro panel de administración): se procesa el archivo GPX **una sola vez** y se guardan en la base de datos los datos ya calculados (distancia, duración, coordenadas de inicio).
- **Al visitar la página**: el servidor solo **lee** esos datos de la base de datos y devuelve un JSON ligero. No se toca ningún archivo GPX.
- **Al hacer hover** en un marcador: el **navegador** descarga ese archivo GPX concreto y Leaflet lo dibuja. Solo se descarga el GPX de la ruta sobre la que pasa el ratón.

Así la carga inicial es rápida y escalable.

---

## Flujo de Datos (Resumido)

```
1. Base de datos (tabla trails)
   → Contiene: nombre, descripción, dificultad, duracion, distancia_km,
               lat_inicio, lng_inicio, imagen_url, gpx_url, duracion_minutos

2. Usuario entra en /rutas
   → Laravel devuelve la vista (HTML con filtros y div #map).

3. El navegador ejecuta map.js
   → Hace Fetch a GET /api/rutas/datos
   → Recibe JSON con todas las rutas (datos ligeros).

4. map.js pinta un marcador por cada ruta
   → Usa lat_inicio y lng_inicio.
   → Color del marcador según dificultad:
     - baja (fácil): verde-claro #91C24E (color corporativo)
     - media: rojo #EF4444
     - alta (difícil): negro-profundo #161616 (color corporativo)

5. Usuario pasa el ratón sobre un marcador
   → map.js carga el archivo GPX (gpx_url) con el plugin L.GPX
   → Se dibuja la línea del recorrido en el mapa.
   → Al salir del marcador, se quita la línea.

6. Usuario hace click en un marcador
   → Se abre la tarjeta con título, descripción, dificultad, duración, distancia, imagen.

7. Usuario cambia los filtros (dificultad o duración)
   → map.js no hace otra petición al servidor.
   → Recorre las rutas ya cargadas y oculta/muestra marcadores según el filtro.
```

---

## Partes del Sistema (Backend)

### 1. Base de datos: tabla `trails`

**Archivo:** `database/migrations/2026_01_30_000000_create_trails_table.php`

La tabla guarda:

| Campo             | Tipo           | Uso                                                                 |
|-------------------|----------------|---------------------------------------------------------------------|
| `nombre`          | string         | Nombre de la ruta.                                                  |
| `descripcion`     | text (nullable)| Descripción larga.                                                  |
| `dificultad`      | enum           | `baja`, `media`, `alta`.                                            |
| `duracion`        | string         | Texto para mostrar, ej. `"4h 30m"`.                                 |
| `duracion_minutos`| integer        | Minutos totales; se usa para filtrar (corta &lt; 2h, media 2–4h, larga &gt; 4h). |
| `distancia_km`    | decimal        | Kilómetros totales.                                                 |
| `lat_inicio`      | decimal        | Latitud del punto de inicio (marcador en el mapa).                  |
| `lng_inicio`      | decimal        | Longitud del punto de inicio.                                       |
| `imagen_url`      | string         | Ruta de la imagen (ej. `assets/img/herorutas.jpg`).                |
| `gpx_url`         | string         | Ruta del archivo GPX (ej. `assets/gpx/circular-alto-campoo.gpx`).   |

Los datos técnicos (`distancia_km`, `duracion`, `lat_inicio`, `lng_inicio`, `duracion_minutos`) se rellenan **una vez** al crear/actualizar la ruta, no al cargar la página.

### 2. Modelo `Ruta`

**Archivo:** `app/Models/Ruta.php`

- **$fillable:** lista de campos que se pueden asignar en masa (`create`, `update`).
- **$casts:** convierte tipos (decimal, integer) al leer de la BD.
- **Scopes:** `byDifficulty($difficulty)` y `byDuration($range)` para filtrar en consultas (opcional, usado si el endpoint recibe filtros por query).

### 3. Servicio `ServicioRuta`

**Archivo:** `app/Services/ServicioRuta.php`

- **Método principal:** `analizarGpx(string $nombreArchivo): ?array`
- **Qué hace:** Lee el archivo GPX desde `public/assets/gpx/`, parsea el XML, calcula la distancia total con la fórmula de Haversine, extrae las coordenadas del primer punto y la duración a partir de los timestamps.
- **Devuelve:** `['lat_inicio', 'lng_inicio', 'distancia_km', 'duracion_texto', 'duracion_minutos']` o `null` si el archivo no existe o el XML es inválido.
- **Cuándo se usa:** En el Seeder al crear rutas con GPX, y en el futuro en el panel de administración al guardar una nueva ruta con archivo GPX.

### 4. Controlador `RutaController`

**Archivo:** `app/Http/Controllers/RutaController.php`

- **index():** Devuelve la vista `pages.rutas` (página con mapa y filtros).
- **data(Request $request):** Devuelve JSON con las rutas. Selecciona solo los campos necesarios para el mapa. Opcionalmente aplica filtros si llegan `dificultad` o `duracion` por query string.

### 5. Rutas web

**Archivo:** `routes/web.php`

- `GET /rutas` → `RutaController@index` (nombre: `rutas.index`).
- `GET /api/rutas/datos` → `RutaController@datos` (nombre: `rutas.datos`).

### 6. Seeder

**Archivo:** `database/seeders/RutaSeeder.php`

Crea rutas de ejemplo: una usando `ServicioRuta::analizarGpx()` con un GPX real y otra con datos manuales (sin GPX). Se ejecuta con `php artisan migrate:fresh --seed`.

---

## Partes del Sistema (Frontend)

### 1. Vista de rutas

**Archivo:** `resources/views/pages/rutas.blade.php`

- **Hero:** título "Mapa de Rutas" e imagen de fondo.
- **Filtros:** dos `<select>` (id `filtro-dificultad`, `filtro-duracion`) y botón "Limpiar Filtros" (id `btn-reset-filters`).
- **Mapa:** div con id `map` donde Leaflet dibuja el mapa.
- **Tarjeta de ruta:** contenedor con id `ruta-tarjeta` y elementos con id `tarjeta-titulo`, `tarjeta-descripcion`, `tarjeta-dificultad`, `tarjeta-duracion`, `tarjeta-distancia`, `tarjeta-img`, `btn-cerrar-tarjeta`, `tarjeta-fondo`.

Los comentarios en el Blade explican la función de cada bloque y los IDs que usa el JavaScript.

### 2. Módulo del mapa: `map.js`

**Archivo:** `resources/js/trails/map.js`

Solo se ejecuta si existe el elemento `#map` (página de rutas).

- **Estado global:** `mapa`, `arrRutasCompletas`, `objMarcadores`, `capaGpxActual`.
- **iniciarMapa():** Crea el mapa Leaflet centrado en Alto Campoo y añade la capa de OpenStreetMap.
- **cargarRutas():** Hace `fetch('/api/rutas/datos')`, guarda el resultado en `arrRutasCompletas` y llama a `manejadorGlobalMarcadores()`.
- **manejadorGlobalMarcadores(arrRutas):** Crea un `L.marker` por cada ruta con icono según dificultad (`divIconoFacil`, `divIconoMedia`, `divIconoDificil`); asigna eventos `mouseover` (cargar GPX), `mouseout` (quitar GPX), `click` (abrir tarjeta).
- **abrirTarjetaRuta(objRuta) / cerrarTarjetaRuta():** Rellenan la tarjeta con los datos de la ruta y la muestran u ocultan.
- **aplicarFiltrosCliente():** Lee los valores de los selectores y, para cada ruta en `arrRutasCompletas`, muestra u oculta el marcador en el mapa (sin nueva petición).
- **reiniciarFiltros():** Pone los selectores en "todas" y vuelve a mostrar todos los marcadores.
- **anadirUbicacionUsuario():** Pide permiso de geolocalización y, si se acepta, añade un marcador azul en la posición del usuario.
- **configurarEventosFiltros():** Enlaza los cambios en filtros y el botón "Limpiar" con las funciones de filtrado, y el cierre de la tarjeta con el botón X y el fondo.

### 3. Leaflet y plugin GPX

**Archivo:** `resources/views/layouts/app.blade.php`

En el layout se cargan:

- Hoja de estilos de Leaflet.
- Script de Leaflet (`leaflet.js`).
- Script del plugin GPX (`gpx.js`).

Así, en la página de rutas existen `L` y `L.GPX` antes de ejecutar `map.js`.

### 4. Estilos para el mapa

**Archivo:** `resources/css/app.css`

- Clase `.pulse`: animación para el marcador de ubicación del usuario.
- Clases `.custom-marker` y `.user-location-marker`: para que los iconos personalizados de Leaflet no tengan fondo por defecto.

---

## Filtros: Cómo Funcionan

Los filtros se aplican **en el cliente** (en el navegador):

1. Al cargar la página se hace **una sola** petición a `/api/rutas/datos` (sin parámetros) y se guardan todas las rutas en `arrRutasCompletas`.
2. Cada ruta tiene su marcador guardado en `objMarcadores[objRuta.id]`.
3. Cuando el usuario cambia "Dificultad" o "Duración", se ejecuta `aplicarFiltrosCliente()`:
   - Lee el valor de cada selector.
   - Para cada ruta en `arrRutasCompletas`, comprueba si cumple ambos criterios (dificultad y rango de duración).
   - Si cumple: el marcador se añade al mapa (`marcador.addTo(mapa)`).
   - Si no cumple: el marcador se quita del mapa (`mapa.removeLayer(marcador)`).
4. "Limpiar Filtros" pone los selectores en "Todas" y vuelve a añadir todos los marcadores al mapa.

Ventajas: respuesta inmediata, sin latencia de red, y suficiente para un número moderado de rutas (decenas). Si en el futuro hubiera muchas más rutas, se podría pasar a filtrar en el servidor usando los parámetros `dificultad` y `duracion` en `/api/rutas/datos`.

---

## Geolocalización

- Se usa la API del navegador `navigator.geolocation.getCurrentPosition()`.
- Si el usuario acepta, se añade un marcador azul con animación "pulse" en su posición y un popup "Tu ubicación".
- Si no hay soporte o el usuario deniega, no se muestra nada (no hay mensaje de error visible).
- En producción, la geolocalización suele requerir **HTTPS**; en local suele funcionar sin él.

---

## Comandos Útiles

| Acción                         | Comando                          |
|--------------------------------|----------------------------------|
| Crear tablas y datos de rutas  | `php artisan migrate:fresh --seed` |
| Ejecutar tests                 | `php artisan test`               |
| Compilar assets (producción)   | `npm run build`                  |
| Desarrollo con recarga (Vite)  | `npm run dev`                    |

---

## ¿Dónde tocar cada cosa?

| Objetivo                                      | Archivo o lugar                                           |
|-----------------------------------------------|-----------------------------------------------------------|
| Añadir o quitar campos de la tabla de rutas   | `database/migrations/..._create_trails_table.php`         |
| Cambiar lógica de cálculo del GPX             | `app/Services/ServicioRuta.php` → `analizarGpx()`         |
| Cambiar qué datos se envían al mapa            | `app/Http/Controllers/RutaController.php` → `datos()`      |
| Cambiar colores o comportamiento del mapa      | `resources/js/trails/map.js`                             |
| Cambiar textos o estructura de la tarjeta    | `resources/views/pages/rutas.blade.php`                  |
| Cambiar opciones de filtros (valores/etiquetas)| `resources/views/pages/rutas.blade.php` (selectores)     |
| Añadir más rutas de ejemplo                   | `database/seeders/RutaSeeder.php`                         |
| Cambiar estilos del marcador de usuario       | `resources/css/app.css` (clase `.pulse`, etc.)           |

---

## Tests

- **Feature:** `tests/Feature/RutaControllerTest.php`  
  Prueba la vista de rutas, el endpoint JSON y los filtros por dificultad y duración.
- **Unit:** `tests/Unit/ServicioRutaTest.php`  
  Prueba que `analizarGpx()` devuelve datos para un archivo existente y `null` para uno inexistente.

Ejecutar todos los tests: `php artisan test`.

---

## Resumen de Archivos Implicados

| Capa      | Archivos principales                                                                 |
|-----------|---------------------------------------------------------------------------------------|
| BD        | Migración `create_rutas_table`, modelo `Ruta`, `RutaSeeder`, `RutaFactory`           |
| Backend   | `ServicioRuta`, `RutaController`, `routes/web.php`                                     |
| Vista     | `layouts/app.blade.php`, `pages/rutas.blade.php`, `components/header.blade.php`       |
| Frontend  | `resources/js/trails/map.js`, `resources/js/menu.js`, `resources/css/app.css`       |
| Tests     | `RutaControllerTest`, `ServicioRutaTest`                                              |

Con esta guía puedes entender y modificar la funcionalidad de rutas y mapas GPX sin perderte en el resto del proyecto.
