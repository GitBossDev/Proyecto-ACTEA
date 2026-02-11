# Guia completa del cambio de idioma ES/EN

## Objetivo de esta guia

Este documento explica, en profundidad, como funciona el cambio de idioma entre español e ingles en la web publica del proyecto, que piezas participan, como se relacionan, que archivos hay que tocar para modificar comportamiento, y como evitar romper navegacion, rutas o carga de datos.

La implementacion actual esta basada en un principio simple:

- el idioma activo se determina por la URL
- español usa rutas sin prefijo
- ingles usa rutas con prefijo `/en`

No se usa sesion de idioma ni almacenamiento local para decidir idioma principal. La URL manda.

---

## Resumen rapido de arquitectura

1. El archivo de rutas define dos mundos:
   - ES: `/`, `/rutas`, `/novedades`, etc.
   - EN: `/en`, `/en/rutas`, `/en/novedades`, etc.
2. El layout detecta idioma por la ruta actual.
3. El layout calcula:
   - `locale` (`es` o `en`)
   - `basePath` (`''` o `'/en'`)
4. El layout inyecta variables globales JS:
   - `window.appLocale`
   - `window.appBasePath`
5. Header y footer reciben `basePath` y construyen enlaces correctos.
6. El selector ES/EN redirige a la URL equivalente del otro idioma.
7. Los modulos JS usan `appLocale` y `appBasePath` para:
   - pedir datos en idioma correcto a la API
   - construir enlaces al detalle sin perder idioma

---

## Flujo completo: que pasa cuando un usuario cambia idioma

### Paso 1: render de pagina

Al cargar una pagina, el layout principal (`resources/views/layouts/app.blade.php`) evalua la URL actual:

- si es `en` o empieza por `en/`, marca idioma ingles
- en cualquier otro caso, marca idioma español

Resultado:

- `locale = 'en'` o `locale = 'es'`
- `basePath = '/en'` o `basePath = ''`

### Paso 2: layout y componentes

Con esos valores:

- el atributo `lang` del html se pone dinamico
- se pasan props a componentes:
  - `<x-header :basePath="$basePath" />`
  - `<x-footer :basePath="$basePath" />`

Con esto, los enlaces del menu y footer no cambian accidentalmente de idioma.

### Paso 3: exposicion a JavaScript

El layout define:

- `window.appLocale`
- `window.appBasePath`

Eso lo consumen scripts de rutas, noticias, destinos, actividades, etc.

### Paso 4: selector de idioma

El script del layout:

1. Lee el `select` con id `idioma`.
2. Lo sincroniza con el idioma activo (`es` o `en`).
3. Al cambiar:
   - si va a ingles, añade prefijo `/en`
   - si va a español, quita prefijo `/en`
4. Conserva el resto del path para no mandar siempre a home.

Ejemplos:

- `/rutas` -> cambiar a EN -> `/en/rutas`
- `/en/novedades/noticia-1` -> cambiar a ES -> `/novedades/noticia-1`

---

## Archivos clave y responsabilidad de cada uno

## 1) `routes/web.php`

### Rol

Define el enrutado publico.

### Puntos importantes

- Rutas ES sin prefijo.
- Grupo EN bajo `prefix('en')`.
- Nombres de ruta EN con prefijo `en.` (`en.home`, `en.rutas.index`, etc.).

### Cuando tocar este archivo

- Si anades una nueva pagina publica y quieres soporte bilingue.
- Si cambias estructura de URLs.
- Si quieres traducir slugs de ruta (por ejemplo `/informacion` vs `/information`).

### Regla de mantenimiento

Toda ruta ES nueva deberia tener su equivalente EN (salvo que sea intencional).

---

## 2) `resources/views/layouts/app.blade.php`

### Rol

Es el centro del sistema de idioma en frontend.

### Contiene

- Deteccion de idioma por URL.
- Calculo de `basePath`.
- `lang` dinamico del documento.
- Variables globales JS (`appLocale`, `appBasePath`).
- Script de redireccion del selector de idioma.
- Paso de `basePath` a header y footer.

### Cuando tocar este archivo

- Si cambias la regla de deteccion de idioma.
- Si anades un tercer idioma.
- Si modificas comportamiento del selector.
- Si renombraras variables globales de JS.

### Riesgos comunes si se toca mal

- Selector cambia visualmente pero no redirige.
- Enlaces vuelven siempre a español.
- Scripts construyen links sin prefijo EN.
- Peticiones API salen con `lang` incorrecto.

---

## 3) `resources/views/components/header.blade.php`

### Rol

Navegacion principal y selector de idioma.

### Dependencia clave

Recibe `basePath` como prop. Si no lo recibe, sus enlaces salen sin `/en`.

### Cuando tocar este archivo

- Si anades/quitas items de menu.
- Si cambias textos ES/EN del menu.
- Si cambias id o estructura del selector de idioma.

### Atencion especial

El script del layout espera encontrar `id="idioma"`.
Si cambias ese id, hay que cambiar tambien el script del layout.

---

## 4) `resources/views/components/footer.blade.php`

### Rol

Enlaces secundarios y contacto.

### Dependencia clave

Igual que header, usa `basePath` para mantener idioma en enlaces.

### Cuando tocar este archivo

- Si cambias estructura de links.
- Si anades secciones nuevas al footer.

---

## 5) Vistas ES/EN de pagina

Archivos relevantes:

- `resources/views/pages/inicio.blade.php`
- `resources/views/pages/en/inicio.blade.php`
- y el resto de pares ES/EN (`rutas`, `destinos`, `novedades`, etc.)

### Rol

Representar contenido de cada idioma.

### Patron actual

Cada vista puede empujar scripts propios con pila `scripts`.
Esto desacopla layout comun de logica de cada pantalla.

---

## 6) JavaScript que depende del idioma

Varios modulos consumen:

- `window.appLocale` para `lang` en peticiones
- `window.appBasePath` para construir links EN/ES correctamente

Archivos donde aparece este patron (entre otros):

- `resources/js/carrousel-rutas.js`
- `resources/js/news/news.js`
- `resources/js/news/news-detail.js`
- `resources/js/destinos/destinos.js`
- `resources/js/destinos/destino-detail.js`
- `resources/js/destinos/mapaDestinoRutas.js`
- `resources/js/trails/map.js`
- `resources/js/trails/route-detail.js`
- `resources/js/activities/activities.js`

### Consecuencia

Si se rompe inyeccion de `appLocale` o `appBasePath` en layout, estos modulos degradan a defaults (`es` o sin prefijo), y aparenta que "el ingles no funciona".

---

## Logica detallada del selector

Resumen del algoritmo:

1. Leer path actual (`window.location.pathname`).
2. Calcular ruta logica:
   - si empieza por `/en`, quitar ese prefijo
   - si no, dejarla como esta
3. Construir nueva ruta:
   - si destino es ingles: `/en` + ruta logica (salvo raiz)
   - si destino es español: ruta logica sin `/en`
4. Redirigir con `window.location.href`.

Casos borde cubiertos:

- raiz (`/` <-> `/en`)
- rutas profundas (`/en/actividades/cat/slug` <-> `/actividades/cat/slug`)
- vistas donde selector no exista (salida segura sin error)

---

## Como modificar el sistema sin romperlo

## Caso A: anadir una nueva pagina bilingue

Checklist:

1. Crear vista ES en `resources/views/pages/...`
2. Crear vista EN equivalente en `resources/views/pages/en/...`
3. Anadir ruta ES en `routes/web.php`
4. Anadir ruta EN dentro del grupo `prefix('en')`
5. Si sale en menu/footer, anadir links en header/footer con `basePath`
6. Si usa JS con enlaces dinamicos, usar `window.appBasePath`
7. Si consume API traducible, enviar `lang` usando `window.appLocale`

---

## Caso B: cambiar slugs de URL EN

Ejemplo: querer `/en/information` en vez de `/en/informacion`.

Pasos:

1. Cambiar ruta EN en `routes/web.php`.
2. Cambiar validaciones de estado activo en header (request is).
3. Cambiar enlaces manuales que apunten a ese path.
4. Revisar script de selector:
   - ahora conserva path literal, no traduce segmentos.
   - si quieres traduccion de segmentos, hay que meter mapa ES<->EN.

Nota importante:
Con la implementacion actual, el selector conserva path, no traduce nombre del segmento.
Funciona perfecto cuando EN y ES comparten mismos segmentos (`informacion` en ambos).

---

## Caso C: anadir tercer idioma (ejemplo FR)

Cambios necesarios:

1. Rutas:
   - crear grupo con prefijo `fr`.
2. Layout:
   - extender deteccion de idioma para `fr`.
   - calcular `basePath = '/fr'` cuando proceda.
   - exponer `appLocale = 'fr'`.
3. Selector:
   - pasar de binario ES/EN a multiple opcion.
   - logica de redireccion por prefijo para 3 idiomas.
4. Header/footer:
   - textos y opciones del selector.
5. JS:
   - endpoints y traducciones FR donde aplique.

---

## Problemas tipicos y como diagnosticarlos

## Sintoma: el selector cambia visualmente pero la pagina no cambia

Revisar:

1. Existe `id="idioma"` en header
2. El script del selector esta en layout
3. No hay error JS en consola
4. La ruta EN equivalente existe en `web.php`

---

## Sintoma: cambia a EN pero los links del menu siguen en ES

Revisar:

1. Layout pasa `basePath` a header/footer
2. Header/footer usan `basePath` en href

---

## Sintoma: tarjetas dinamicas llevan a detalle en ES estando en EN

Revisar:

1. Modulo JS usa `window.appBasePath`
2. `appBasePath` se inyecta correctamente en layout

---

## Sintoma: API devuelve contenido en ES estando en EN

Revisar:

1. Modulo JS envia `lang` usando `window.appLocale`
2. Backend soporta `lang=en` en ese endpoint

---

## Buenas practicas recomendadas

- Mantener siempre pares de rutas ES/EN.
- No hardcodear `/en` en 20 sitios: usar `basePath`.
- No hardcodear idioma en JS: usar `appLocale`.
- Documentar cualquier cambio de estrategia de URL en este documento.
- Al cambiar selector o ids, actualizar layout y header juntos.

---

## Lista de verificacion final despues de tocar idioma

1. `/` carga ES.
2. Selector a EN redirige a `/en`.
3. `/rutas` a EN redirige a `/en/rutas`.
4. `/en/rutas` a ES redirige a `/rutas`.
5. Menu y footer mantienen idioma en todos los links.
6. Cards dinamicas enlazan al idioma correcto.
7. API responde contenido del idioma esperado.
8. No hay errores de Blade ni JS en consola.

---

## Archivo fuente principal para entender todo

Si solo puedes mirar un archivo para entender el sistema completo, empieza por:

- `resources/views/layouts/app.blade.php`

Despues sigue por:

- `routes/web.php`
- `resources/views/components/header.blade.php`
- `resources/views/components/footer.blade.php`
- modulos JS que consumen `appLocale` y `appBasePath`

---

## Nota final de mantenimiento

El sistema actual es robusto siempre que se respete este contrato:

- URL determina idioma
- layout transforma URL en contexto (`locale`, `basePath`)
- componentes y JS consumen ese contexto

Si se rompe cualquiera de esos tres pasos, aparecen errores de "idioma no cambia" o "links saltan a español".

