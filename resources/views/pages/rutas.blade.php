{{--
╔══════════════════════════════════════════════════════════════════════════════╗
║                    PÁGINA: MAPA DE RUTAS / SENDEROS                          ║
║  Vista principal del sistema de rutas de Alto Campoo. Incluye:                ║
║  - Hero con título, filtros por dificultad y duración, mapa Leaflet           ║
║  - Tarjeta de detalle de ruta (titulo, foto, descripcion, dificultad, etc.)  ║
║  Los datos del mapa se cargan por Fetch desde /api/trails/data (map.js).      ║
╚══════════════════════════════════════════════════════════════════════════════╝
--}}

@extends('layouts.app')

@section('content')

{{--
═══════════════════════════════════════════════════════════════════════════════
SECCIÓN 1: HERO DE LA PÁGINA
═══════════════════════════════════════════════════════════════════════════════

Descripción: Cabecera visual con imagen de fondo y título "Mapa de Rutas".
El texto está centrado y superpuesto sobre la imagen con sombra para legibilidad.

CLASES PRINCIPALES:
    - container mx-auto px-4 md:px-8 py-8: Contenedor centrado con padding responsive.
    - relative w-full h-64: Bloque de altura fija para el hero.
    - absolute inset-0 flex ... justify-center items-center: Centra el texto sobre la imagen.
    - brightness-75: Oscurece ligeramente la imagen para que el texto blanco destaque.
--}}
<section class="container mx-auto px-4 md:px-8 py-8">

    <div class="relative w-full h-64 rounded-xl overflow-hidden mb-8 shadow-lg">
        <img src="{{ asset('assets/img/herorutas.jpg') }}" alt="Imagen de fondo de rutas" class="w-full h-full object-cover brightness-75">
        <div class="absolute inset-0 flex flex-col justify-center items-center text-white">
            <h1 class="font-titulos text-4xl md:text-5xl font-bold uppercase tracking-wider drop-shadow-md">
                Mapa de Rutas
            </h1>
            <p class="mt-2 font-bold text-lg max-w-xl text-center">
                Explora Alto Campoo paso a paso
            </p>
        </div>
    </div>

    {{--
    ═══════════════════════════════════════════════════════════════════════════
    SECCIÓN 2: FILTROS DE RUTAS
    ═══════════════════════════════════════════════════════════════════════════

    Descripción: Dos selectores (Dificultad y Duración) y botón "Limpiar Filtros".
    El JavaScript (map.js) lee estos IDs y aplica el filtrado en el cliente:
    oculta o muestra marcadores en el mapa sin hacer otra petición al servidor.

    IDs IMPORTANTES (usados por map.js):
        - filtro-dificultad: <select> con valores todas|baja|media|alta
        - filtro-duracion: <select> con valores todas|corta|media|larga
        - btn-reset-filters: <button> que resetea los selectores y muestra todas las rutas
    --}}
    <div class="bg-white p-6 rounded-lg shadow-md mb-8 border border-gray-200">
        <h2 class="text-verde-bosque font-titulos text-2xl mb-4 uppercase font-bold border-b border-gray-200 pb-2">
            Filtrar Rutas
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <label class="block text-verde-bosque font-bold mb-2 text-sm uppercase tracking-wide" for="filtro-dificultad">Dificultad</label>
                <select id="filtro-dificultad" class="w-full border border-gray-300 bg-white rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-verde-claro transition-shadow cursor-pointer appearance-none">
                    <option value="todas">Todas</option>
                    <option value="baja">Baja</option>
                    <option value="media">Media</option>
                    <option value="alta">Alta</option>
                </select>
            </div>

            <div>
                <label class="block text-verde-bosque font-bold mb-2 text-sm uppercase tracking-wide" for="filtro-duracion">Duración</label>
                <select id="filtro-duracion" class="w-full border border-gray-300 bg-white rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-verde-claro transition-shadow cursor-pointer appearance-none">
                    <option value="todas">Todas</option>
                    <option value="corta">Menos de 2h</option>
                    <option value="media">Entre 2h y 4h</option>
                    <option value="larga">Más de 4h</option>
                </select>
            </div>

            <div class="flex items-end">
                <button id="btn-reset-filters" type="button" class="w-full bg-gray-100 hover:bg-verde-bosque hover:text-white text-verde-bosque font-bold py-3 px-4 rounded-lg transition-all uppercase border border-gray-300 shadow-sm active:transform active:scale-95">
                    Limpiar Filtros
                </button>
            </div>
        </div>
    </div>

    {{--
    ═══════════════════════════════════════════════════════════════════════════
    SECCIÓN 3: CONTENEDOR DEL MAPA LEAFLET
    ═══════════════════════════════════════════════════════════════════════════

    Descripción: Contenedor con altura fija (600px) donde se renderiza el mapa.
    El div con id="map" es el que Leaflet usa para inicializar el mapa (map.js).
    La etiqueta "Visor Interactivo" es decorativa y no interfiere con los eventos.

    ID CRÍTICO: "map" — si este div no existe, map.js no hace nada (evita errores en otras páginas).
    --}}
    <div class="relative rounded-xl overflow-hidden shadow-2xl border-4 border-white h-[600px]">
        <div class="absolute top-4 left-1/2 transform -translate-x-1/2 z-10 bg-white/95 backdrop-blur px-6 py-2 rounded-full shadow-lg border border-verde-claro/30 pointer-events-none">
            <h3 class="font-titulos text-xl text-verde-bosque font-bold uppercase tracking-widest">
                Visor Interactivo
            </h3>
        </div>

        <div id="map" class="w-full h-full z-10" aria-label="Mapa de rutas de Alto Campoo"></div>
    </div>

</section>

{{--
═══════════════════════════════════════════════════════════════════════════════
SECCIÓN 4: TARJETA DE DETALLE DE RUTA
═══════════════════════════════════════════════════════════════════════════════

Descripción: Tarjeta que se abre al hacer click en un marcador del mapa.
Muestra: imagen, título, dificultad, duración, distancia, descripción y botón
"Ver Detalle Completo". Se oculta con la clase "hidden" por defecto; map.js
quita esa clase y rellena los datos al hacer click en un marcador.

IDs USADOS POR MAP.JS:
    - ruta-tarjeta: Contenedor de la tarjeta (se quita "hidden" para mostrar).
    - tarjeta-fondo: Fondo oscuro; click cierra la tarjeta.
    - btn-cerrar-tarjeta: Botón X para cerrar.
    - tarjeta-titulo, tarjeta-descripcion, tarjeta-dificultad, tarjeta-duracion, tarjeta-distancia, tarjeta-img
--}}
<div id="ruta-tarjeta" class="fixed inset-0 z-[9999] hidden" aria-labelledby="tarjeta-titulo" role="dialog" aria-modal="true">

    <div class="fixed inset-0 bg-negro-profundo/80 transition-opacity backdrop-blur-sm" id="tarjeta-fondo"></div>

    <div class="flex min-h-full items-center justify-center p-4 text-center pointer-events-none">
        <div class="pointer-events-auto relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all w-full max-w-lg border border-gray-200">

            <div class="relative h-56 bg-gray-200">
                <img id="tarjeta-img" src="" alt="Imagen Ruta" class="w-full h-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent"></div>

                <button id="btn-cerrar-tarjeta" type="button" class="absolute top-4 left-4 p-2 bg-white/20 hover:bg-white/40 backdrop-blur rounded-full text-white transition-colors cursor-pointer" aria-label="Cerrar tarjeta">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>

                <h3 id="tarjeta-titulo" class="absolute bottom-4 left-6 text-3xl font-titulos font-bold text-white uppercase drop-shadow-md"></h3>
            </div>

            <div class="px-6 py-6">
                <div class="flex justify-between items-center text-sm text-gray-600 mb-6 bg-gray-50 p-4 rounded-xl">
                    <div class="flex flex-col items-center w-1/3">
                        <span class="text-verde-claro font-bold text-xl mb-1">
                            <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#1f1f1f"><path d="m136-240-56-56 296-298 160 160 208-206H640v-80h240v240h-80v-104L536-320 376-480 136-240Z"/></svg>
                        </span>
                        <span id="tarjeta-dificultad" class="font-bold uppercase text-xs tracking-wide"></span>
                    </div>
                    <div class="w-px h-8 bg-gray-300"></div>
                    <div class="flex flex-col items-center w-1/3">
                        <span class="text-verde-claro font-bold text-xl mb-1">
                            <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#1f1f1f"><path d="M480-120q-74 0-139.5-28.5T226-226q-49-49-77.5-114.5T120-480q0-44 10-85.5t29-78q19-36.5 45.5-68T264-768l272 272-56 56-216-216q-30 36-47 80.5T200-480q0 116 82 198t198 82q116 0 198-82t82-198q0-107-68.5-184.5T520-756v76h-80v-160h40q74 0 139.5 28.5T734-734q49 49 77.5 114.5T840-480q0 74-28.5 139.5T734-226q-49 49-114.5 77.5T480-120ZM280-440q-17 0-28.5-11.5T240-480q0-17 11.5-28.5T280-520q17 0 28.5 11.5T320-480q0 17-11.5 28.5T280-440Zm200 200q-17 0-28.5-11.5T440-280q0-17 11.5-28.5T480-320q17 0 28.5 11.5T520-280q0 17-11.5 28.5T480-240Zm200-200q-17 0-28.5-11.5T640-480q0-17 11.5-28.5T680-520q17 0 28.5 11.5T720-480q0 17-11.5 28.5T680-440Z"/></svg>
                        </span>
                        <span id="tarjeta-duracion" class="font-bold uppercase text-xs tracking-wide"></span>
                    </div>
                    <div class="w-px h-8 bg-gray-300"></div>
                    <div class="flex flex-col items-center w-1/3">
                        <span class="text-verde-claro font-bold text-xl mb-1">
                            <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#1f1f1f"><path d="M480-480q33 0 56.5-23.5T560-560q0-33-23.5-56.5T480-640q-33 0-56.5 23.5T400-560q0 33 23.5 56.5T480-480Zm0 294q122-112 181-203.5T720-552q0-109-69.5-178.5T480-800q-101 0-170.5 69.5T240-552q0 71 59 162.5T480-186Zm0 106Q319-217 239.5-334.5T160-552q0-150 96.5-239T480-880q127 0 223.5 89T800-552q0 100-79.5 217.5T480-80Zm0-480Z"/></svg>
                        </span>
                        <span id="tarjeta-distancia" class="font-bold uppercase text-xs tracking-wide"></span>
                    </div>
                </div>

                <p id="tarjeta-descripcion" class="text-gray-600 mb-6 text-sm leading-relaxed line-clamp-3"></p>

                <button type="button" class="w-full bg-verde-bosque hover:bg-verde-cerceta text-white font-bold py-4 px-4 rounded-xl transition-all transform active:scale-95 uppercase tracking-widest text-sm shadow-lg hover:shadow-xl flex justify-center items-center gap-2">
                    <span>Ver Detalle Completo</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"></path></svg>
                </button>
            </div>
        </div>
    </div>
</div>

{{--
Carga del módulo del mapa. Solo se ejecuta en esta página; el script comprueba
si existe #map antes de inicializar Leaflet, cargar rutas y configurar filtros.
--}}
@vite(['resources/js/trails/map.js'])

@endsection
