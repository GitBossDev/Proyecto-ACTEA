# 📋 Hoja de Ruta Frontend - Proyecto ACTEA

**Fecha de elaboración:** 2 de febrero de 2026  
**Propósito:** Informe de estado general de la aplicación y plan de acción para poner en marcha el sistema de rutas correctamente.

---

## 1. Estado General de la Aplicación

### Resumen Ejecutivo

ACTEA es un sistema de gestión de contenido para turismo y senderismo en Alto Campoo. El backend (Laravel 12 + Filament 3) está bastante avanzado, con noticias, usuarios, API REST y almacenamiento en MinIO funcionando. El frontend público tiene estructura base pero varias piezas incompletas o desalineadas.

---

## 2. Lo que está BIEN ✅

| Componente | Estado | Detalle |
|------------|--------|---------|
| **Backend Laravel** | ✅ Sólido | Laravel 12, estructura MVC clara, migraciones organizadas |
| **Panel Admin (Filament)** | ✅ Funcional | NewsResource, UserResource, roles admin/editor, traducción automática |
| **API de Noticias** | ✅ Completa | `GET /api/news`, `/api/news/{slug}`, `/api/news/latest/{n}` con multiidioma |
| **Sistema de Rutas (Backend)** | ✅ Implementado | Modelo `Ruta`, `RutaController`, `ServicioRuta` (análisis GPX), tabla `rutas` |
| **Endpoint /api/rutas/datos** | ✅ Existe | Devuelve JSON con rutas para el mapa, con filtros opcionales |
| **Frontend del mapa** | ✅ Código listo | `map.js` con Leaflet, marcadores, filtros, tarjeta de detalle, GPX en hover |
| **Vista de rutas** | ✅ Completa | `rutas.blade.php` con hero, filtros, mapa, tarjeta modal |
| **Recursos estáticos** | ✅ Disponibles | Leaflet, plugin GPX, archivo GPX de ejemplo, imágenes |
| **Tests** | ✅ Presentes | `RutaControllerTest`, `ServicioRutaTest` |

---

## 3. Lo que está MAL o INCOMPLETO ❌

### 3.1 Rutas de senderismo NO funcionan por falta de datos

- **Problema:** La tabla `rutas` está vacía. `RutaSeeder` existe pero **no se llama** en `DatabaseSeeder`.
- **Consecuencia:** Al entrar en `/rutas`, el mapa carga pero no muestra ningún marcador porque no hay datos.
- **Ubicación:** `database/seeders/DatabaseSeeder.php` no incluye `RutaSeeder::class`.

### 3.2 Páginas rotas: Actividades e Información

- **Problema:** `web.php` define rutas para `/actividades` y `/informacion` que devuelven vistas que **no existen**.
- **Archivos faltantes:** `resources/views/pages/actividades.blade.php`, `resources/views/pages/informacion.blade.php`
- **Consecuencia:** Error 500 (ViewNotFoundException) al hacer clic en "Actividades" o "Información" en el menú.

### 3.3 Novedades no consume la API

- **Problema:** La página `novedades.blade.php` muestra un placeholder genérico en lugar de listar noticias desde `GET /api/news`.
- **Consecuencia:** Aunque la API de noticias funciona, el frontend no la usa.

### 3.4 Inicio sin contenido real

- **Problema:** `inicio.blade.php` muestra solo un mensaje de prueba ("La página ha cargado correctamente").
- **Consecuencia:** La página principal no tiene contenido comercial.

### 3.5 Duplicidad de esquemas: `rutas` vs `routes`

- **Problema:** Hay dos sistemas de rutas en la base de datos:
  - **Tabla `rutas`:** Simple, usada por el mapa actual (RutaController, map.js). Campos: `dificultad` (baja/media/alta), etc.
  - **Tabla `routes`:** Más compleja, pensada para Filament. Campos: `difficulty` (facil/moderada/dificil), slug, status, relaciones con tipos, temporadas, actividades.
- **Consecuencia:** Posible confusión futura. El frontend actual usa solo `rutas`.

### 3.6 Botón "Ver Detalle Completo" sin funcionalidad

- **Problema:** En la tarjeta de detalle de ruta hay un botón "Ver Detalle Completo" que no tiene `href` ni manejador de eventos.
- **Consecuencia:** El usuario no puede ir a una página de detalle de ruta individual.

### 3.7 Upload de imágenes (producción)

- **Problema:** Según `PROXIMOS_PASOS.md`, hay un error 500 en el upload de archivos en producción (Nginx/PHP-FPM).
- **Consecuencia:** Posibles problemas al subir imágenes de noticias en Coolify.

---

## 4. Plan de Acción: Qué hacer a partir de mañana

### FASE 1: Poner en marcha el mapa de rutas (PRIORIDAD ALTA)

| # | Tarea | Acción | Archivo(s) |
|---|-------|--------|------------|
| 1 | **Ejecutar RutaSeeder** | Añadir `RutaSeeder::class` al array de seeders en `DatabaseSeeder` | `database/seeders/DatabaseSeeder.php` |
| 2 | **Ejecutar migraciones y seed** | Ejecutar `php artisan migrate` (o `migrate:fresh --seed` si es entorno limpio) | Terminal |
| 3 | **Verificar endpoint** | Probar `GET /api/rutas/datos` en navegador o Postman y confirmar que devuelve JSON con rutas | - |
| 4 | **Probar mapa en local** | Entrar en `/rutas`, comprobar que se ven marcadores y que al hacer hover se dibuja el GPX | - |
| 5 | **Corregir comentario en Blade** | El comentario en `rutas.blade.php` dice `/api/trails/data` pero la ruta real es `/api/rutas/datos` | `resources/views/pages/rutas.blade.php` |

**Comando concreto para el seeder:**

```php
// En DatabaseSeeder.php, añadir:
$this->call([
    AdminUserSeeder::class,
    RutaSeeder::class,  // <-- AÑADIR
]);
```

```bash
php artisan migrate:fresh --seed
# o, si ya tienes datos que no quieres perder:
php artisan db:seed --class=RutaSeeder
```

---

### FASE 2: Reparar páginas rotas (PRIORIDAD ALTA)

| # | Tarea | Acción |
|---|-------|--------|
| 6 | **Crear vista Actividades** | Crear `resources/views/pages/actividades.blade.php` con estructura básica (hero, placeholder o contenido futuro) |
| 7 | **Crear vista Información** | Crear `resources/views/pages/informacion.blade.php` con estructura básica |
| 8 | **Evitar errores 500** | Alternativa rápida: cambiar temporalmente las rutas para redirigir a inicio hasta tener contenido real |

---

### FASE 3: Integrar Novedades con la API (PRIORIDAD MEDIA)

| # | Tarea | Acción |
|---|-------|--------|
| 9 | **Consumir API de noticias** | En `novedades.blade.php`, añadir JavaScript (o Alpine/Livewire) que haga `fetch('/api/news')` y renderice las noticias |
| 10 | **Paginación** | Usar los links y meta que devuelve la API para paginar |
| 11 | **Multiidioma** | Pasar `?lang=es` o `?lang=en` según el selector de idioma del header |

---

### FASE 4: Página de detalle de ruta (PRIORIDAD MEDIA)

| # | Tarea | Acción |
|---|-------|--------|
| 12 | **Ruta y controlador** | Crear `GET /rutas/{id}` o `GET /rutas/{slug}` y método en RutaController |
| 13 | **Vista de detalle** | Crear `resources/views/pages/ruta-detalle.blade.php` con mapa, descripción completa, GPX visible, etc. |
| 14 | **Enlazar botón** | En `map.js`, al hacer click en "Ver Detalle Completo", redirigir a `/rutas/{id}` o abrir en nueva pestaña |

---

### FASE 5: Mejoras y consolidación (PRIORIDAD BAJA)

| # | Tarea | Acción |
|---|-------|--------|
| 15 | **Decidir esquema de rutas** | Unificar o documentar claramente: ¿se usa solo `rutas` o se migrará a `routes` con Filament? |
| 16 | **Panel admin de rutas** | Crear `RutaResource` en Filament para gestionar rutas desde el panel (CRUD, subida GPX, imágenes) |
| 17 | **Geolocalización en producción** | Recordar que la geolocalización del mapa requiere HTTPS en producción |
| 18 | **Inicio con contenido** | Diseñar y maquetar la página de inicio con bloques de novedades destacadas, rutas destacadas, etc. |

---

## 5. Checklist rápido para mañana

```
[ ] 1. Editar DatabaseSeeder y añadir RutaSeeder
[ ] 2. Ejecutar: php artisan db:seed --class=RutaSeeder (o migrate:fresh --seed)
[ ] 3. Probar GET /api/rutas/datos → debe devolver 2 rutas
[ ] 4. Probar /rutas → mapa con 2 marcadores
[ ] 5. Crear actividades.blade.php e informacion.blade.php (aunque sea placeholder)
[ ] 6. Verificar que Actividades e Información no dan error 500
```

---

## 6. Resumen de archivos clave

| Función | Archivo |
|---------|---------|
| Seed de rutas | `database/seeders/RutaSeeder.php` |
| Modelo de rutas | `app/Models/Ruta.php` |
| Controlador de rutas | `app/Http/Controllers/RutaController.php` |
| API de rutas | `GET /api/rutas/datos` (definido en `routes/web.php`) |
| Mapa JavaScript | `resources/js/trails/map.js` |
| Vista del mapa | `resources/views/pages/rutas.blade.php` |
| Servicio GPX | `app/Services/ServicioRuta.php` |
| GPX de ejemplo | `public/assets/gpx/circular-alto-campoo.gpx` |

---

## 7. Notas adicionales

- **Leaflet y L.GPX:** Se cargan en `layouts/app.blade.php`. Si el mapa no dibuja el track GPX, revisar que `gpx.js` esté correctamente referenciado y que `L.GPX` exista.
- **Colores en marcadores:** `map.js` usa `bg-verde-bosque`, `bg-red-500`, `bg-negro-profundo`. Están definidos en `tailwind.config.js` y se escanean desde `resources/js/`.
- **Tests:** `php artisan test` ejecuta los tests de RutaController y ServicioRuta. Útil para validar cambios.

---

**Última actualización:** 2 de febrero de 2026
