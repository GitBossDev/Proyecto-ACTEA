# Guía general: todo el JavaScript del proyecto ACTEA

Este documento describe **cada carpeta y archivo JS** del front: con qué rutas API se comunica, qué controlador y Resources usa el backend, qué JSON devuelve la API y qué hace cada función del script.

---

## Índice

1. [Scripts globales (raíz de `resources/js`)](#1-scripts-globales-raíz-de-resourcesjs)
2. [Carrusel de rutas destacadas (`carrousel-rutas.js`)](#2-carrusel-de-rutas-destacadas-carrousel-rutasjs)
3. [Carpeta `activities/`](#3-carpeta-activities)
4. [Carpeta `news/`](#4-carpeta-news)
5. [Carpeta `faq/`](#5-carpeta-faq)
6. [Carpeta `destinos/`](#6-carpeta-destinos)
7. [Carpeta `trails/`](#7-carpeta-trails)
8. [Referencias Vite y mapas](#referencias-vite-y-mapas-evitar-errores-como-mapa-faltante)
9. [Resumen de rutas API y controladores](#resumen-de-rutas-api-y-controladores)

---

## 1. Scripts globales (raíz de `resources/js`)

Estos archivos se cargan desde `app.js` o desde el layout en todas (o varias) páginas.

### 1.1 `app.js`

**Ubicación:** `resources/js/app.js`

**Qué hace:** Punto de entrada principal. Solo importa otros módulos:

- `./bootstrap` (axios)
- `./menu` (menú móvil)
- `./clima` (tiempo en inicio)
- `./carrousel` (carrusel de la home)

No llama a ninguna API del backend Laravel. Las páginas concretas (novedades, actividades, destinos, rutas) cargan sus propios scripts vía Vite en el Blade.

---

### 1.2 `bootstrap.js`

**Ubicación:** `resources/js/bootstrap.js`

**Qué hace:** Configura **Axios** en `window.axios` y añade la cabecera `X-Requested-With: XMLHttpRequest` para que Laravel detecte peticiones AJAX. No usa ningún controlador ni ruta del proyecto.

---

### 1.3 `menu.js`

**Ubicación:** `resources/js/menu.js`

**Controlador / API:** Ninguno. Solo DOM.

**Qué hace:** Gestiona el **menú móvil** (hamburguesa). Solo trabaja con elementos del DOM:

- **IDs esperados:** `btn-menu-abrir`, `menu-movil`, `btn-menu-cerrar`

**Funciones:**

| Función      | Descripción |
|-------------|-------------|
| `openMenu()`  | Quita `translate-x-full` y añade `translate-x-0` al contenedor del menú para mostrarlo. |
| `closeMenu()` | Añade `translate-x-full` y quita `translate-x-0` para ocultarlo. |

Eventos: click en abrir → `openMenu`; click en cerrar o click en el backdrop (contenedor del menú) → `closeMenu`.

---

### 1.4 `carrousel.js`

**Ubicación:** `resources/js/carrousel.js`

**Controlador / API:** Ninguno. Solo DOM.

**IDs esperados:** `carousel-track`, `btn-prev`, `btn-next`.

**Funciones:**

| Función            | Descripción |
|--------------------|-------------|
| `scrollCarousel(direction)` | Hace `scrollBy` en el track (`'left'` = negativo, `'right'` = positivo). Ancho por item + gap ≈ 374px. |
| `updateButtons()`  | Según `scrollLeft` del track: al inicio oculta/deshabilita Prev; al final oculta Next. Se ejecuta en `scroll` y `resize`. |

---

### 1.5 `clima.js`

**Ubicación:** `resources/js/clima.js`

**API externa (no Laravel):** Open-Meteo  
`https://api.open-meteo.com/v1/forecast?latitude=43.03&longitude=-4.37&current_weather=true`

**Qué hace:** En la página de inicio obtiene el tiempo actual para Alto Campoo y rellena temperatura, texto e icono. Usa códigos WMO de Open-Meteo y iconos locales (p. ej. `weather-icons-2.0.0`).

**IDs del DOM:** `seccion-clima`, `clima-temperatura`, `clima-texto`, `icono-clima`, `fondo-decorativo`. Opcional en `seccion-clima`: `data-iconos-clima` para la ruta base de iconos.

**Funciones:**

| Función                        | Descripción |
|--------------------------------|-------------|
| `obtenerDatosMeteorologicos()` | `fetch` a Open-Meteo, toma `temperature` y `weathercode`, llama a `obtenerConfiguracionClima(codigo)` y actualiza los elementos del DOM (temperatura, texto, icono, fondo). En error pone "No disponible". |
| `obtenerConfiguracionClima(codigo)` | Según el código WMO devuelve `{ texto, imagen, claseFondo }` (ej. 0 = Cielo despejado, 1–3 = Parcialmente nublado, 45–48 = Niebla, etc.). |

---

## 2. Carrusel de rutas destacadas (`carrousel-rutas.js`)

**Ubicación:** `resources/js/carrousel-rutas.js`  
**Página:** Solo inicio (`inicio.blade.php`).

**Rutas:**
- **GET /api/routes/featured** — Top 5 rutas más visitadas (orden: `views_count` DESC, `name` ASC). Controlador: `RouteController::featured`. Resource: `RouteFeaturedResource` → `id`, `name`, `slug`, `duration_minutes`, `distance_km`, `difficulty`, `description`, `image_preview`.
- **POST /rutas/{slug}/view** — Ruta **web** (no API). Registra una visita por sesión. Controlador: `RouteViewController::incrementarVisitas`. Nombre de ruta: `rutas.view`. La respuesta JSON (`counted`, etc.) es solo para consumo técnico; no se muestra en el front.

**Objeto global:** `window.carrouselRutasManager`

**IDs del DOM:** `carousel-track`, `ruta-destacada-card-template`. Los botones `btn-prev` y `btn-next` los maneja `carrousel.js`.

**Funciones:**
- **getApiBaseURL()** — Misma lógica que en news/faq/destinos (apiConfig u origin + `/api`).
- **fetchFromAPI(endpoint, params)** — GET con timeout, reintentos; devuelve `{ ok, data }` o `{ ok, error }`.
- **formatearDuracion(minutos)** — Devuelve "Xh Ym" o "Xh".
- **registrarVisita(slug)** — POST a `/rutas/{slug}/view` con `credentials: 'same-origin'` y cabecera CSRF; no muestra mensajes al usuario.
- **renderCards(rutas)** — Vacía `#carousel-track`, clona el template por cada ruta, rellena imagen, nombre, dificultad, duración, distancia, descripción y enlace. Al hacer click en la carta o en "Ver Detalles": llama a `registrarVisita(slug)` y navega a `/rutas/{slug}`.
- **init()** — Si existen track y template, llama a `fetchFromAPI('/api/routes/featured')` y luego `renderCards(list)` con los datos; si no hay datos, no muestra mensaje.

---

## 3. Carpeta `activities/`

**Archivo:** `resources/js/activities/activities.js`  
**Páginas:** listado `/actividades`, detalle `/actividades/{slug}` (Blade: `actividades.blade.php`, `actividad.blade.php`).

### Rutas API que usa

- **Listado:** no usa la API de Laravel. El listado se rellena con **mocks** definidos en el propio JS (`mockListResponse`).
- **Detalle:** intenta primero `GET /api/activities/{slug}`. **Esa ruta no existe** en `routes/api.php`. Las rutas reales son:
  - `GET /api/activity-categories` → listado de categorías
  - `GET /api/activity-categories/{slug}` → categoría con actividades
  - `GET /api/other-activities/{slug}` → detalle de una actividad

Por tanto, en la práctica el detalle **siempre acaba usando el fallback a mocks** (`mockDetailsBySlug` o `getCachedDetail` + `getMockDetailBySlug`).

### Controladores y Resources del backend (referencia para cuando se conecte)

**ActivityCategoryController** (`app/Http/Controllers/Api/ActivityCategoryController.php`):

- **index:** `GET /api/activity-categories`. Devuelve categorías ordenadas. Resource: `ActivityCategoryResource` → `id`, `name`, `slug`, `order`.
- **show:** `GET /api/activity-categories/{slug}`. Devuelve categoría con actividades. Resource: `ActivityCategoryDetailResource` → categoría con array `activities` (cada una: `id`, `name`, `slug`, `description`, `image_preview`, `published_at`).

**OtherActivityController** (`app/Http/Controllers/Api/OtherActivityController.php`):

- **show:** `GET /api/other-activities/{slug}`. Resource: `OtherActivityDetailResource` → `id`, `name`, `slug`, `description`, `image` (url, preview_url), `meta`.

### Objeto global

`window.activitiesManager`

### Funciones y comportamiento

| Función | Descripción |
|--------|-------------|
| `_log(type, ...args)` | Si `this.debug` es true, reenvía a `console[type]`. |
| `init()` | En `DOMContentLoaded`: si existe `#actividades-container` llama a `initList()`; si existe `#actividad-page` llama a `initDetail(dataset.slug)`. |
| `initList()` | Obtiene contenedor, template (`#actividad-card-template`) y paginación. **Siempre** pinta con `renderList(this.mockListResponse.data, ...)` y deja la paginación vacía. |
| `renderList(items, container, template)` | Vacía el contenedor. Por cada item: clona el template, asigna imagen (preview/url o placeholder), título; al hacer click en la tarjeta guarda el item en `sessionStorage` con clave `actividad-detail` y redirige a `/actividades/{slug}`. Si no hay items, muestra mensaje "No hay actividades disponibles". |
| `initDetail(slug)` | Obtiene referencias a loading, detail, hero, imágenes, contenido, fecha, PDF. Intenta `fetch(\`/api/activities/${slug}\`)`; si OK, hace `renderDetail(json.data || json, els)`. Si falla o no OK, usa `getCachedDetail(slug)`, `getMockDetailBySlug(slug)` y `mergeDetailData` y pinta con ese objeto. |
| `getMockDetailBySlug(slug)` | Devuelve `this.mockDetailsBySlug[slug]` o null. |
| `getCachedDetail(slug)` | Lee `sessionStorage.getItem('actividad-detail')`; si el objeto tiene el mismo `slug`, lo devuelve. |
| `mergeDetailData(primary, fallback)` | Devuelve `{ ...fallback, ...primary }`. |
| `renderDetail(data, els)` | Rellena título, imagen hero, fecha formateada, contenido HTML (con DOMPurify si existe). Oculta bloque de imágenes extra. Si hay `data.pdfs` o `data.pdf`, genera enlaces de descarga en el contenedor de PDFs. Oculta loading y muestra el bloque detail. |

### JSON que espera del backend (cuando se use la API real)

Para **listado** (si se usara algo como categorías + actividades):

- Estructura tipo: `data: [ { id, title/name, slug, excerpt, image: { url, preview_url }, published_at } ]`.

Para **detalle** (p. ej. si se apunta a `OtherActivityController`):

- `data`: `id`, `name`, `slug`, `description`, `image` (url, preview_url), `content` (opcional), `published_at`, `pdfs` o `pdf` (array o objeto con url/link, filename/name).

---

## 4. Carpeta `news/`

### 3.1 `news.js` – Listado de noticias

**Ubicación:** `resources/js/news/news.js`  
**Página:** `/novedades` (vista `novedades.blade.php`).

**Rutas API:**

- `GET /api/news?page={page}`  
  Parámetros: `page` (opcional). La API devuelve 6 noticias por página (fijado en el controlador).

**Controlador:** `App\Http\Controllers\Api\NewsController`

**Método usado:** `index(Request $request)`

```php
// Validación: lang (es|en), per_page, page
$query = News::published()->recent();
// Si lang === 'en' filtra por title_en y content_en no vacíos
$news = $query->paginate(6);  // 6 por página fijo
return NewsListResource::collection($news)->additional(['meta' => [...]]);
```

**Resource:** `NewsListResource` → cada ítem:

- `id`, `title`, `slug`, `excerpt` (250 caracteres sin HTML), `image_preview`, `published_at` (Y-m-d), `published_at_formatted` (d/m/Y).

**Respuesta típica del backend:**

```json
{
  "data": [
    {
      "id": 1,
      "title": "...",
      "slug": "...",
      "excerpt": "...",
      "image_preview": "https://...",
      "published_at": "2026-01-10",
      "published_at_formatted": "10/01/2026"
    }
  ],
  "meta": {
    "total": 20,
    "per_page": 6,
    "current_page": 1,
    "last_page": 4,
    "from": 1,
    "to": 6
  }
}
```

**Objeto global:** `window.newsManager`

**IDs del DOM:** `noticias-container`, `paginacion-container`, `news-card-template`.

**Funciones principales:**

| Función | Descripción |
|--------|-------------|
| `getApiBaseURL()` | Si existe `window.apiConfig.getBaseURL()` lo usa; si no, localhost:8000 o proyectoactea.com + `/api`. |
| `fetchFromAPI(endpoint, params)` | Construye URL con base + endpoint + params. Cache en memoria (TTL 5 min). Reintentos con backoff (2 reintentos, timeout 10 s). Devuelve `{ ok, data }` o `{ ok: false, error }`. |
| `normalizeListResponse(data)` | Normaliza varias formas de respuesta (array directo, `data`, `data.data`) a `{ list, meta }` con `meta.links` por defecto. |
| `fetchNews(page)` | Llama a `fetchFromAPI('/api/news', { page })`, normaliza con `normalizeListResponse`, luego `renderCards(list)` y `renderPagination(meta)`. Evita concurrencia con `isLoading`. |
| `ordenarPorFecha(newsItems)` | Ordena por `published_at` descendente. |
| `renderCards(newsItems)` | Vacía el contenedor. Ordena por fecha. Por cada noticia: clona template, asigna imagen (lazy, fallback a placeholder), título, extracto, fecha; enlace a `/novedades/{slug}` en botón y en click de la tarjeta. Si no hay noticias, mensaje de vacío. Opcionalmente inicia `initLazyLoadingObserver()` para `img[data-src]`. |
| `renderPagination(meta)` | Crea botones a partir de `meta.links` (Anterior/Siguiente en español). Al click cambia página y llama a `fetchNews(page)` y scroll al inicio. |
| `showError(message)` | Inserta un div de error en el contenedor. |
| `clearCache()` | Vacía `this.cache`. |
| `reload()` | Limpia caché y llama a `fetchNews(this.currentPage)`. |

---

### 3.2 `news-detail.js` – Detalle de una noticia

**Ubicación:** `resources/js/news/news-detail.js`  
**Página:** `/novedades/{slug}` (vista `noticia.blade.php`).

**Ruta API:** `GET /api/news/{slug}`

**Controlador:** `NewsController::show(Request $request, string $slug)`

- Busca por slug, publicado; si `lang === 'en'` exige título y contenido en inglés.
- Devuelve `new NewsDetailResource($news)` o 404/500.

**Resource:** `NewsDetailResource` → en la respuesta viene dentro de `data`:

- `id`, `title`, `slug`, `content` (HTML), `image` (url, preview_url, description), `pdf` (url, filename, size_formatted, size_bytes), `published_at`, `published_at_formatted`, `meta`.

**IDs del DOM:** `noticia-page` (con `data-slug`), `noticia-loading`, `noticia-detail`, `noticia-titulo`, `noticia-imagen`, `noticia-contenido`, `fecha-texto`, `noticia-tags`, `noticia-pdf-container`, `pdf-link-wrapper`.

**Flujo:** Al `DOMContentLoaded`, lee `slug` de `#noticia-page.dataset.slug`, hace `fetch(\`/api/news/${slug}\`)`. Si OK, llama a `render(json.data || json)`; si 404 muestra mensaje "No se encontró la noticia"; si otro error, mensaje genérico.

**Función `render(data)`:** Rellena título, imagen (con fallback a `newsManager.placeholderSvg`), contenido (DOMPurify si existe), fecha formateada. Oculta tags. Si hay `data.pdf` con url, muestra bloque de PDF con enlace "Descargar PDF". Oculta loading y muestra detail.

---

## 5. Carpeta `faq/`

**Archivo:** `resources/js/faq/faq.js`  
**Página:** Información / FAQs (donde exista `#faq-categories-container`).

**Ruta API:** `GET /api/faqs?lang=es|en`

**Controlador:** `App\Http\Controllers\Api\FaqController`

**Método:** `index(Request $request)`

- Valida `lang` (es|en).
- `Faq::published()->ordered()->get()`.
- Si `lang === 'en'` filtra por question_en, answer_en, category_en no vacíos.
- Agrupa por categoría (campo según idioma), ordena por `category_order`, devuelve array de grupos con `category`, `category_order`, `questions` (FaqResource por cada FAQ).

**Resource por ítem:** `FaqResource` → `id`, `question`, `answer`, `category`, `order`, `meta`.

**Estructura de respuesta:**

```json
{
  "data": [
    {
      "category": "Nombre Categoría",
      "category_order": 1,
      "questions": [
        {
          "id": 1,
          "question": "Pregunta...",
          "answer": "Respuesta...",
          "category": "...",
          "order": 1,
          "meta": { "locale": "es", ... }
        }
      ]
    }
  ],
  "meta": { "total_categories": 2, "total_faqs": 10, "locale": "es" }
}
```

**Objeto global:** `window.faqManager`

**IDs del DOM:** `faq-categories-container`, `faq-category-template`, `faq-item-template`.

**Funciones:**

| Función | Descripción |
|--------|-------------|
| `getApiBaseURL()` | Igual que en news/destinos: apiConfig o localhost/proyectoactea + `/api`. |
| `fetchFromAPI(endpoint, params)` | GET con timeout 10 s, 2 reintentos, backoff. Sin caché. Devuelve `{ ok, data }` o `{ ok: false, error }`. |
| `normalizeFaqResponse(data)` | Extrae array de categorías de `data`, `data.data` o `data.data.data`. Por categoría devuelve `{ category: name, items: category.items || category.questions }`. |
| `fetchFaq()` | Obtiene `lang` de `document.documentElement.lang`, llama a `fetchFromAPI('/api/faqs', { lang })`, normaliza y llama a `renderCategories(categories)`. |
| `renderCategories(categories)` | Vacía el contenedor. Por cada categoría: clona plantilla de categoría, asigna título (`.faq-category-title`), en `.faq-list` clona plantilla de ítem por cada `item`; rellena pregunta y respuesta con `sanitizeHtml`; configura click en `.faq-question` para expandir/contraer `.faq-answer` (max-h-0 / max-h-96) y rotar icono. |
| `sanitizeHtml(html)` | Elimina tags peligrosos (script, style, iframe, etc.) y atributos `on*` y `javascript:` en href/src. |

**Nota:** El backend también expone `GET /api/faqs/categories` (FaqController::categories); este script solo usa el listado completo agrupado.

---

## 6. Carpeta `destinos/`

Corresponde a **puntos de interés** (POI). Rutas API: prefijo `/api/points-of-interest`.

**Controlador:** `App\Http\Controllers\Api\PointOfInterestController`

### 5.1 `destinos.js` – Listado de destinos

**Ruta API:** `GET /api/points-of-interest?page={page}&per_page=9`

**Controlador – método `index(Request $request)`:**

- Valida: `lang` (es|en), `per_page` (1–50), `page`.
- `PointOfInterest::published()`, orden por `views_count` desc y `name` asc, paginado.
- Si `lang === 'en'` filtra por `description_en` no vacía.
- Devuelve `PointOfInterestResource::collection($paginated)->additional(['meta' => ...])`.

**Resource:** `PointOfInterestResource` → `id`, `name`, `slug`, `image_preview`, `description` (limitada 500 caracteres, sin HTML), `views_count`.

**Respuesta típica:** `data` (array de POIs), `meta` con paginación (total, per_page, current_page, last_page, links).

**Objeto global:** `window.destinosManager`

**IDs del DOM:** `destinos-container`, `destinos-paginacion`, `destino-card-template`.

**Funciones (resumen):** Misma idea que news: `getApiBaseURL()`, `fetchFromAPI()` con caché 5 min y reintentos, `normalizeListResponse()`, `fetchDestinos(page)` que llama a la API con `per_page: 9`, `renderCards(listaDestinos)`, `showError(message)`, `buildPaginationLinks(meta)` si la API no devuelve links, `renderPagination(meta)` con botones Anterior/Siguiente y navegación por página.

---

### 5.2 `destino-detail.js` – Detalle de un destino (POI)

**Ruta API:** `GET /api/points-of-interest/{slug}`

**Controlador – método `show(Request $request, string $slug)`:**

- Busca por slug, publicado, con relaciones `resources` y `routes.resources`.
- Si `lang === 'en'` exige descripción en inglés.
- Devuelve `new PointOfInterestDetailResource($pointOfInterest)` o 404/500.

**Resource:** `PointOfInterestDetailResource` → `id`, `name`, `slug`, `description`, `image` (url, preview_url), `latitude`, `longitude`, `youtube_url`, `audio_url`, `views_count`, `related_routes` (array de { id, name, slug, preview_image }), `meta`.

**IDs del DOM:** `destino-page` (data-slug), `destino-loading`, `destino-detail`, `destino-imagen`, `destino-titulo`, `destino-descripcion`, `destino-audio-wrap`, `destino-audio`, `destino-youtube-wrap`, `destino-youtube-embed`, `destino-map-wrap`, `destino-map`, `destino-rutas-list`, `destino-rutas-empty`, `destino-ruta-card-template`.

**Flujo:** `DOMContentLoaded` → lee slug → `fetch('/api/points-of-interest/' + slug)` → si OK, `render(json.data || json)`.

**Función `render(data)`:** Rellena imagen, título, descripción. Si hay `audio_url` muestra reproductor; si hay `youtube_url` extrae video ID y genera iframe de embed. Lista `related_routes` con tarjetas que enlazan a `/rutas/{slug}`. Si hay rutas y existe `window.mapaDestinoRutas.iniciar`, muestra el mapa y llama a `mapaDestinoRutas.iniciar('destino-map', routeIds)`. Oculta loading y muestra detail.

---

### 5.3 `mapaDestinoRutas.js` – Mapa de rutas asociadas al destino

**Ubicación:** `resources/js/destinos/mapaDestinoRutas.js`

**Rutas API:** `GET /api/routes/{id}/modal` (una petición por cada ID de ruta asociada).

**Controlador:** `RouteController::showModal(Request $request, int $id)` — devuelve nombre, slug, imagen, distancia, duración, dificultad, `gpx_url`, coordenadas de inicio.

**Qué hace:** En la página de detalle de un destino (`/destinos/{slug}`), si el POI tiene `related_routes`, destino-detail.js muestra el bloque del mapa y llama a `mapaDestinoRutas.iniciar('destino-map', routeIds)`. Este módulo:

- Crea un mapa Leaflet en `#destino-map` (centro Alto Campoo).
- Para cada ID en `routeIds` pide `GET /api/routes/{id}/modal` y cachea el resultado.
- Coloca un marcador en el inicio de cada ruta (color por dificultad: verde/rojo/negro).
- Al hacer click en un marcador: dibuja el track GPX de esa ruta en el mapa, hace `fitBounds` al track y muestra la tarjeta `#destino-ruta-tarjeta` (imagen, título, dificultad, duración, distancia, botón "Ver detalle completo" a `/rutas/{slug}`).
- El botón cerrar (#btn-cerrar-destino-tarjeta) quita la capa GPX y oculta la tarjeta.

**Objeto global:** `window.mapaDestinoRutas = { iniciar(containerId, routeIds) }`.

**IDs del DOM:** `destino-map`, `destino-ruta-tarjeta`, `destino-tarjeta-img`, `btn-cerrar-destino-tarjeta`, `destino-tarjeta-titulo`, `destino-tarjeta-dificultad`, `destino-tarjeta-duracion`, `destino-tarjeta-distancia`, `btn-ver-detalle-destino-ruta`.

**Dependencias:** Leaflet (`L`) y `L.GPX` cargados en el layout (igual que map.js y mapaDetalleRuta.js).

---

## 7. Carpeta `trails/`

Todo lo relacionado con **rutas de senderismo**: mapa de rutas, modal en marcador, página de detalle de ruta y mapa de detalle con GPX.

**Controlador:** `App\Http\Controllers\Api\RouteController`  
**Resources:** `RouteListResource`, `RouteModalResource`, `RouteDetailResource`, `PointOfInterestListResource` (para POIs embebidos).

### 6.1 `map.js` – Mapa de rutas (página /rutas)

**Rutas API:**

- `GET /api/routes` → listado para marcadores.
- `GET /api/routes/{id}/modal` → detalle para tarjeta y URL del GPX al hacer click en un marcador.

**Controlador – método `index()`:**

- Devuelve rutas publicadas con `RouteListResource`: `id`, `name`, `slug`, `start_latitude`, `start_longitude`, `difficulty`, `duration_minutes` (sin distance en listado).

**Controlador – método `showModal(Request $request, int $id)`:**

- Ruta por ID, con `resources` y `pointsOfInterest` (publicados, ordenados).  
- **Resource:** `RouteModalResource` → `id`, `name`, `slug`, `image_preview`, `distance_km`, `duration_minutes`, `difficulty`, `gpx_url`, `start_latitude`, `start_longitude`, `points_of_interest` (lista resumida), `meta`.

**IDs del DOM:** `map`, `ruta-tarjeta`, `tarjeta-titulo`, `tarjeta-img`, `tarjeta-dificultad`, `tarjeta-duracion`, `tarjeta-distancia`, `btn-cerrar-tarjeta`, `btn-ver-detalle-ruta`, `filtro-dificultad`, `filtro-duracion`, `btn-reset-filters`.

**Variables globales (módulo):** `mapa`, `arrRutasCompletas`, `objMarcadores`, `capaGpxActual`, variables para detectar arrastre (evitar cerrar tarjeta al arrastrar el mapa).

**Funciones:**

| Función | Descripción |
|--------|-------------|
| `iniciarMapa()` | Crea mapa Leaflet en `#map`, centro [43.033, -4.387], zoom 13, capa OpenStreetMap. |
| `cargarRutas()` | `fetch('/api/routes')` → rellena `arrRutasCompletas` con `json.data` y llama a `manejadorGlobalMarcadores(arrRutasCompletas)`. |
| `fetchModalRuta(id)` | `fetch(\`/api/routes/${id}/modal\`)` → devuelve `json.data` o null. |
| `formatearDuracion(minutos)` | Convierte minutos a "Xh Ym" o "Xh". |
| `manejadorGlobalMarcadores(arrRutas)` | Elimina marcadores anteriores. Por cada ruta con start_latitude/start_longitude crea marcador con color por dificultad (verde/rojo/negro). Click en marcador: pide modal, dibuja GPX con L.GPX si hay gpx_url, abre tarjeta con `abrirTarjetaRuta(modal, objRuta)`. |
| `abrirTarjetaRuta(modal, listItem)` | Rellena título, dificultad, duración, distancia, imagen y enlace "Ver detalle" a `/rutas/{slug}`. Muestra la tarjeta. |
| `cerrarTarjetaRuta()` | Oculta tarjeta y elimina capa GPX del mapa. |
| `aplicarFiltrosCliente()` | Lee valor de filtro dificultad y duración (corta/media/larga por minutos). Muestra/oculta marcadores sin nueva petición. |
| `reiniciarFiltros()` | Resetea selects y vuelve a añadir todos los marcadores al mapa. |
| `anadirUbicacionUsuario()` | Geolocalización: añade marcador azul "Tu ubicación" con popup (no se abre automáticamente). |
| `configurarEventosFiltros()` | Listeners: change en filtros → aplicarFiltrosCliente; click en cerrar → cerrarTarjetaRuta; click en mapa (sin arrastre) → cerrarTarjetaRuta; stopPropagation en la tarjeta. |

**Inicio:** En `DOMContentLoaded`, si existe `#map` ejecuta `iniciarMapa()`, `cargarRutas()`, `configurarEventosFiltros()`, `anadirUbicacionUsuario()`.

---

### 6.2 `route-detail.js` – Página de detalle de una ruta

**Ruta API:** `GET /api/routes/{slug}`

**Controlador – método `show(Request $request, string $slug)`:**

- Ruta por slug, publicada, con resources y pointsOfInterest.
- Devuelve `RouteDetailResource`: `id`, `name`, `slug`, `start_latitude`, `start_longitude`, `description`, `image` (url, preview_url), `distance_km`, `duration_minutes`, `difficulty`, `elevation_positive`, `elevation_negative`, `max_altitude`, `min_altitude`, `pdf_url`, `gpx_url`, `google_maps_url`, `views_count`, `points_of_interest` (lista con slug, name, image_preview), `meta`.

**IDs del DOM:** `ruta-page` (data-slug), `ruta-loading`, `ruta-detail`, `ruta-titulo`, `ruta-imagen`, `ruta-distancia`, `ruta-duracion`, `ruta-dificultad`, `ruta-elevacion-wrap`, `ruta-elevacion`, `ruta-descripcion`, `ruta-descargas`, `ruta-pdf-link`, `ruta-gpx-link`, `ruta-como-llegar`, `ruta-pois`, `ruta-pois-list`, `ruta-detail-map-wrap`, `ruta-detail-map`.

**Flujo:** Lee slug → `fetch(\`/api/routes/${slug}\`)` → si OK, `render(json.data || json)`.

**Función `render(data)`:** Rellena título, imagen, distancia, duración (con `formatDuration`), dificultad, elevación (si existe), descripción HTML, enlaces PDF y GPX (y muestra/oculta bloque descargas). Si hay `google_maps_url` o `start_latitude`/`start_longitude`, rellena el enlace **"Cómo llegar"** (`#ruta-como-llegar`) con esa URL o con `https://www.google.com/maps/dir/?api=1&destination=lat,lng` y muestra el botón. Pinta puntos de interés como enlaces a `/destinos/{slug}`. Oculta loading y muestra detail. Si hay `gpx_url` y `#ruta-detail-map-wrap`, muestra el mapa y llama a `iniciarMapaDetalleRuta(gpxUrl, startLatitude, startLongitude)` importado de `mapaDetalleRuta.js`.

---

### 6.3 `mapaDetalleRuta.js` – Mapa con track GPX y ubicación del usuario

**API:** No llama al backend Laravel. Recibe la URL del GPX (y opcionalmente lat/lng de inicio) desde quien lo invoca (p. ej. `route-detail.js`).

**Export:** `iniciarMapaDetalleRuta(gpxUrl, startLatitude, startLongitude)`.

**Dependencias:** Leaflet (`L`) y `L.GPX` en el layout. Espera a que `L.GPX` exista con un polling corto (máx. ~5 s).

**Comportamiento:**

- Crea mapa en `#ruta-detail-map` centrado en inicio de ruta o [43.033, -4.387], zoom 13.
- Carga el GPX con L.GPX (color #008071); al cargar hace `fitBounds`.
- Añade marcador de “usuario” con icono de flecha que rota según el rumbo (bearing) entre posición anterior y actual.
- Usa `getCurrentPosition` para posición inicial y `watchPosition` (maximumAge 200 ms) para actualizar posición y rotación de la flecha.

**Funciones internas:** `esperarLGPX()`, `obtenerBearing(lat1, lng1, lat2, lng2)`, `dibujarFlechaHTML(bearingDeg)`, `iniciarMapa(idContenedor, centro, zoom)`, `actualizarPosicionUsuario(lat, lng)`.

---

## Referencias Vite y mapas (evitar errores como “mapa faltante”)

### Diferencia entre los dos módulos de mapa

| Módulo | Ubicación | ¿Entry en vite.config? | Uso |
|--------|-----------|------------------------|-----|
| **mapaDetalleRuta.js** | `resources/js/trails/` | **No** (se empaqueta dentro de route-detail.js) | Página **/rutas/{slug}**: un solo track GPX + ubicación del usuario con flecha. Lo importa `route-detail.js` con `import { iniciarMapaDetalleRuta } from './mapaDetalleRuta.js'`. |
| **mapaDestinoRutas.js** | `resources/js/destinos/` | **Sí** (entry propio) | Página **/destinos/{slug}**: varias rutas del POI, marcadores, click → track GPX + tarjeta. Lo usa `destino-detail.js` vía `window.mapaDestinoRutas.iniciar()`. Debe cargarse **antes** que destino-detail.js en el Blade. |

Si en una vista usas `@vite(['...'])`, ese path debe existir como **entry** en `vite.config.js` (input del plugin Laravel). Los archivos que solo se importan desde otro JS (como mapaDetalleRuta.js) no van como entry.

### Tabla: vista → @vite() → entry en vite.config.js

| Vista (Blade) | @vite(...) | Entrada en vite.config.js |
|---------------|-------------|----------------------------|
| layouts/app.blade.php | app.css, app.js | ✅ resources/css/app.css, resources/js/app.js |
| pages/inicio.blade.php | carrousel-rutas.js | ✅ resources/js/carrousel-rutas.js |
| pages/rutas.blade.php | trails/map.js | ✅ resources/js/trails/map.js |
| pages/ruta-detalle.blade.php | trails/route-detail.js | ✅ resources/js/trails/route-detail.js (incluye mapaDetalleRuta.js) |
| pages/destinos.blade.php | destinos/destinos.js | ✅ resources/js/destinos/destinos.js |
| pages/destinos-detalle.blade.php | destinos/mapaDestinoRutas.js, destinos/destino-detail.js | ✅ ambos en vite.config (orden: mapaDestinoRutas primero) |
| pages/novedades.blade.php | news/news.js | ✅ resources/js/news/news.js |
| pages/noticia.blade.php | news/news.js, news/news-detail.js | ✅ news.js, news-detail.js |
| pages/informacion.blade.php | faq/faq.js | ✅ resources/js/faq/faq.js |
| pages/actividades.blade.php | activities/activities.js | ✅ resources/js/activities/activities.js |
| pages/actividad.blade.php | activities/activities.js | ✅ mismo entry |

Al añadir una nueva página que use `@vite([...])`, hay que añadir ese mismo path en el array `input` de `vite.config.js` para que el build y el manifest sean correctos.

---

## Resumen de rutas API y controladores

| JS / Página           | Ruta(s) API                          | Controlador (método)        |
|-----------------------|--------------------------------------|-----------------------------|
| activities.js listado | (ninguna; mocks)                     | —                           |
| activities.js detalle | `/api/activities/{slug}` (no existe)| — (fallback mocks)          |
| news.js               | GET /api/news?page                  | NewsController::index        |
| news-detail.js        | GET /api/news/{slug}                | NewsController::show         |
| faq.js                | GET /api/faqs?lang                  | FaqController::index        |
| destinos.js           | GET /api/points-of-interest?page&per_page | PointOfInterestController::index |
| destino-detail.js     | GET /api/points-of-interest/{slug}  | PointOfInterestController::show   |
| carrousel-rutas.js    | GET /api/routes/featured; POST /rutas/{slug}/view (web) | RouteController::featured; RouteViewController::incrementarVisitas |
| mapaDestinoRutas.js   | GET /api/routes/{id}/modal (por cada ruta) | RouteController::showModal  |
| map.js                | GET /api/routes, GET /api/routes/{id}/modal | RouteController::index, showModal |
| route-detail.js       | GET /api/routes/{slug}              | RouteController::show       |
| mapaDetalleRuta.js    | (no API; recibe gpx_url)            | —                           |

Con esta guía puedes seguir desde cada archivo JS qué endpoint usa, qué devuelve el controlador/Resource y qué hace cada función en el front.
