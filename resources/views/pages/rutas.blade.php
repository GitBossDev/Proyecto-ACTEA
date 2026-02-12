{{--
╔══════════════════════════════════════════════════════════════════════════════╗
║                    PÁGINA: MAPA DE RUTAS / SENDEROS                          ║
║  Vista principal del sistema de rutas de Alto Campoo. Incluye:                ║
║  - Hero con título, filtros por dificultad y duración, mapa Leaflet           ║
║  - Tarjeta de detalle de ruta (titulo, foto, descripcion, dificultad, etc.)  ║
║  Los datos del mapa se cargan por Fetch desde GET /api/routes (map.js).      ║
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
    - relative w-full h-96: Bloque de altura fija para el hero.
    - absolute inset-0 flex ... justify-center items-center: Centra el texto sobre la imagen.
    - brightness-75: Oscurece ligeramente la imagen para que el texto blanco destaque.
--}}
<section class="container mx-auto px-4 md:px-8 py-8 pb-16">

    <div class="relative w-full h-96 rounded-xl overflow-hidden mb-8 shadow-lg">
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
        - filtro-dificultad: <select> con valores todas|facil|moderada|dificil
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
                    <option value="facil">Baja</option>
                    <option value="moderada">Media</option>
                    <option value="dificil">Alta</option>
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

        {{--
        Tarjeta de detalle de ruta: se muestra al hacer click en un marcador (map.js la rellena
        con datos de GET /api/routes/{id}/modal). Posición: esquina superior derecha, compacta.
        IDs que map.js usa: #ruta-tarjeta, #tarjeta-titulo, #tarjeta-img, #tarjeta-dificultad,
        #tarjeta-duracion, #tarjeta-distancia, #tarjeta-descripcion, #btn-cerrar-tarjeta,
        #btn-ver-detalle-ruta (href a /rutas/{slug}).
        --}}
        <div id="ruta-tarjeta" class="absolute top-4 right-4 z-[1000] hidden w-72 md:w-80 lg:w-96 max-w-[90vw]" aria-labelledby="tarjeta-titulo" role="dialog" aria-modal="true">
            <div class="overflow-hidden rounded-xl bg-white shadow-2xl border border-gray-200">
                <div class="relative h-28 bg-gray-200">
                    <img id="tarjeta-img" src="" alt="Imagen Ruta" class="w-full h-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent"></div>
                    <button id="btn-cerrar-tarjeta" type="button" class="absolute top-1.5 right-1.5 p-1.5 bg-white/90 hover:bg-white rounded-full text-gray-700 transition-colors cursor-pointer shadow" aria-label="Cerrar tarjeta">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                    <h3 id="tarjeta-titulo" class="absolute bottom-2 left-3 right-10 text-base md:text-lg lg:text-xl font-titulos font-bold text-white uppercase drop-shadow-md line-clamp-2"></h3>
                </div>
                <div class="px-3 py-3">
                    <div class="flex justify-between items-center text-[12px] text-gray-600 mb-2 bg-gray-50 px-2 py-2 rounded-lg gap-1">
                        <div class="flex flex-col items-center flex-1">
                            <span id="tarjeta-dificultad" class="font-bold uppercase tracking-wide"></span>
                        </div>
                        <div class="w-px h-4 bg-gray-300"></div>
                        <div class="flex flex-col items-center flex-1">
                            <span id="tarjeta-duracion" class="font-bold uppercase tracking-wide"></span>
                        </div>
                        <div class="w-px h-4 bg-gray-300"></div>
                        <div class="flex flex-col items-center flex-1">
                            <span id="tarjeta-distancia" class="font-bold uppercase tracking-wide"></span>
                        </div>
                    </div>
                    <p id="tarjeta-descripcion" class="text-gray-500 mb-2 text-[12px] leading-snug line-clamp-1"></p>
                    <a id="btn-ver-detalle-ruta" href="#" class="block w-full bg-verde-bosque hover:bg-white hover:text-verde-bosque text-white font-bold py-2 px-3 rounded-lg transition-all text-center uppercase tracking-wider text-xs shadow-md hover:shadow-lg border-2 border-verde-bosque">
                        Ver Detalle Completo
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{--
    ═══════════════════════════════════════════════════════════════════════════
    SECCIÓN 4: LEYENDA DE DIFICULTAD
    ═══════════════════════════════════════════════════════════════════════════

    Descripción: Leyenda que explica los colores de las rutas según su dificultad.
    --}}
    <div class="mt-6 bg-white p-4 rounded-lg shadow-md border border-gray-200">
        <h2 class="text-verde-bosque font-titulos text-2xl mb-4 uppercase font-bold border-b border-gray-200 pb-2">
            Leyenda de Dificultad
        </h2>
        <div class="flex flex-wrap gap-6 justify-center md:justify-start p-4 rounded-lg">
            <div class="flex items-center gap-2">
                <!-- En un primer momento, los círculos de la leyenda tenían el borde en blanco para asemejarse a los de el mapa de Rutas
                 sin embargo, no resultaba especialmente fácil de comprender debido al fonod así que dejo las líneas libres comentadas -->
                <!-- <div class="w-8 h-8 rounded-full bg-verde-montania border-2 border-white shadow-lg"></div> -->
                <div class="w-8 h-8 rounded-full bg-verde-montania"></div>
                <span class="block text-verde-bosque font-bold text-sm uppercase tracking-wide">Fácil</span>
            </div>
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-full bg-yellow-500"></div>
                <span class="block text-verde-bosque font-bold text-sm uppercase tracking-wide">Normal</span>
            </div>
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-full bg-red-500"></div>
                <span class="block text-verde-bosque font-bold text-sm uppercase tracking-wide">Difícil</span>
            </div>
        </div>
    </div>

</section>

{{--
Carga del módulo del mapa. Solo se ejecuta en esta página; el script comprueba
si existe #map antes de inicializar Leaflet, cargar rutas y configurar filtros.
--}}
@vite(['resources/js/trails/map.js'])

@endsection