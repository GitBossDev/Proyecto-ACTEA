{{--
╔══════════════════════════════════════════════════════════════════════════════╗
║              PÁGINA: DETALLE DE DESTINO (PUNTO DE INTERÉS)                  ║
║  Vista de un punto de interés individual. El contenido se carga por        ║
║  JavaScript: destino-detail.js lee data-slug del contenedor #destino-page    ║
║  y llama a GET /api/points-of-interest/{slug}. Rellena los elementos        ║
║  con id destino-* (imagen, título, descripción, audio, vídeo, rutas        ║
║  asociadas). Si hay rutas asociadas, se muestra el mapa con esos tracks    ║
║  (módulo mapaDestinoRutas.js). El controlador solo devuelve esta vista      ║
║  con el slug; los datos vía API.                                            ║
╚══════════════════════════════════════════════════════════════════════════════╝
--}}

@extends('layouts.app')

@section('content')

<section class="container mx-auto px-4 md:px-8">

    {{--
    ═══════════════════════════════════════════════════════════════════════════════
    SECCIÓN 1: CONTENEDOR PRINCIPAL Y ESTADO DE CARGA
    ═══════════════════════════════════════════════════════════════════════════════

    Descripción: Contenedor con data-slug para que destino-detail.js sepa qué
    punto de interés pedir a la API. Mientras carga se muestra un spinner en
    #destino-loading; al recibir datos se oculta y se muestra #destino-detail.
    --}}
    <div id="destino-page" data-slug="{{ $slug }}" class="max-w-4xl mx-auto">
        <div id="destino-loading" class="text-center py-20">
            <div class="inline-block animate-spin rounded-full h-10 w-10 border-t-2 border-b-2 border-verde-bosque"></div>
        </div>

        {{--
        ═══════════════════════════════════════════════════════════════════════════════
        SECCIÓN 2: ARTÍCULO DE DETALLE (OCULTO HASTA TENER DATOS)
        ═══════════════════════════════════════════════════════════════════════════════

        Descripción: Bloque principal del destino. destino-detail.js rellena
        imagen (#destino-imagen), título (#destino-titulo), descripción
        (#destino-descripcion) y opcionalmente audio y vídeo YouTube.
        --}}
        <article id="destino-detail" class="hidden rounded-xl">
            <div class="relative w-full h-64 md:h-96 overflow-hidden rounded-xl">
                <img id="destino-imagen" src="" alt="" class="w-full h-full object-cover">
                <div class="absolute inset-0 bg-black/30"></div>
                <div class="absolute left-8 bottom-8 text-white">
                    <h1 id="destino-titulo" class="font-titulos text-4xl md:text-6xl font-bold uppercase tracking-tight drop-shadow-lg max-w-3xl leading-tight"></h1>
                </div>
            </div>

            <div class="p-6 md:p-10">
                {{-- Descripción del punto de interés (HTML desde la API). --}}
                <div id="destino-descripcion" class="prose max-w-none text-negro-profundo font-cuerpo leading-relaxed mb-8 text-base md:text-lg"></div>

                {{-- Bloque de audio: solo visible si la API devuelve audio_url. --}}
                <div id="destino-audio-wrap" class="hidden mb-8">
                    <h3 class="font-titulos font-bold text-3xl text-verde-bosque uppercase mb-2">Audio</h3>
                    <audio id="destino-audio" controls class="w-full max-w-md"></audio>
                </div>

                {{-- Bloque de vídeo YouTube: solo visible si la API devuelve youtube_url. --}}
                <div id="destino-youtube-wrap" class="hidden mb-8">
                    <h3 class="font-titulos font-bold text-3xl text-verde-bosque uppercase mb-2">Vídeo</h3>
                    <div id="destino-youtube-embed" class="aspect-video max-w-2xl rounded-xl overflow-hidden"></div>
                </div>

                {{--
                ═══════════════════════════════════════════════════════════════════════════════
                SECCIÓN 3: MAPA DE RUTAS QUE PASAN POR ESTE DESTINO
                ═══════════════════════════════════════════════════════════════════════════════

                Descripción: Título al mismo nivel que el resto de secciones; el marco (borde/sombra)
                solo envuelve el mapa. Mapa Leaflet por mapaDestinoRutas.js. Se muestra solo si hay rutas.
                IDs: destino-map-wrap, destino-map.
                --}}
                <div id="destino-map-wrap" class="relative z-0 hidden w-full my-8">
                    <h2 class="font-titulos font-bold text-3xl text-verde-bosque uppercase mb-4">Mapa de rutas</h2>
                    <div class="relative rounded-xl overflow-hidden shadow-lg border border-gray-200">
                        <div id="destino-map" class="w-full h-[400px] md:h-[500px]" aria-label="Mapa de rutas del destino"></div>
                        {{-- Tarjeta de preview de ruta: se muestra al hacer click en el marcador de inicio (mapaDestinoRutas.js). --}}
                        <div id="destino-ruta-tarjeta" class="absolute top-4 right-4 z-[1000] hidden w-72 max-w-[90vw]" aria-labelledby="destino-tarjeta-titulo" role="dialog" aria-modal="true">
                            <div class="overflow-hidden rounded-xl bg-white shadow-2xl border border-gray-200">
                                <div class="relative h-28 bg-gray-200">
                                    <img id="destino-tarjeta-img" src="" alt="" class="w-full h-full object-cover">
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent"></div>
                                    <button id="btn-cerrar-destino-tarjeta" type="button" class="absolute top-1.5 right-1.5 p-1.5 bg-white/90 hover:bg-white rounded-full text-gray-700 transition-colors cursor-pointer shadow" aria-label="Cerrar tarjeta">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                        </svg>
                                    </button>
                                    <h3 id="destino-tarjeta-titulo" class="absolute bottom-2 left-3 right-10 text-sm font-titulos font-bold text-white uppercase drop-shadow-md line-clamp-2"></h3>
                                </div>
                                <div class="px-3 py-3">
                                    <div class="flex justify-between items-center text-[11px] text-gray-600 mb-2 bg-gray-50 px-2 py-2 rounded-lg gap-1">
                                        <div class="flex flex-col items-center flex-1"><span id="destino-tarjeta-dificultad" class="font-bold uppercase tracking-wide"></span></div>
                                        <div class="w-px h-4 bg-gray-300"></div>
                                        <div class="flex flex-col items-center flex-1"><span id="destino-tarjeta-duracion" class="font-bold uppercase tracking-wide"></span></div>
                                        <div class="w-px h-4 bg-gray-300"></div>
                                        <div class="flex flex-col items-center flex-1"><span id="destino-tarjeta-distancia" class="font-bold uppercase tracking-wide"></span></div>
                                    </div>
                                    <a id="btn-ver-detalle-destino-ruta" href="#" class="block w-full bg-verde-bosque hover:bg-white hover:text-verde-bosque text-white font-bold py-2 px-3 rounded-lg transition-all text-center uppercase tracking-wider text-xs shadow-md hover:shadow-lg border-2 border-verde-bosque">Ver detalle completo</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{--
                ═══════════════════════════════════════════════════════════════════════════════
                SECCIÓN 4: LISTADO DE RUTAS ASOCIADAS
                ═══════════════════════════════════════════════════════════════════════════════

                Descripción: Tarjetas con las rutas que pasan por este destino.
                destino-detail.js inyecta las tarjetas en #destino-rutas-list usando
                el template #destino-ruta-card-template. Cada tarjeta enlaza a /rutas/{slug}.
                Si no hay rutas, se muestra #destino-rutas-empty.
                relative z-10: queda por encima del mapa al hacer scroll (Leaflet usa z-index altos).
                --}}
                <div id="destino-rutas-wrap" class="relative z-10 border-t pt-8 mt-8">
                    <h2 class="font-titulos font-bold text-3xl text-verde-bosque uppercase mb-4">Rutas que pasan por este destino</h2>
                    <div id="destino-rutas-list" class="grid grid-cols-1 md:grid-cols-2 gap-6"></div>
                    <p id="destino-rutas-empty" class="hidden text-gray-500">Ninguna ruta asociada por el momento.</p>
                </div>
            </div>
        </article>
    </div>

</section>

{{--
═══════════════════════════════════════════════════════════════════════════════
SECCIÓN 5: TEMPLATE DE TARJETA DE RUTA ASOCIADA
═══════════════════════════════════════════════════════════════════════════════

Descripción: Plantilla que destino-detail.js clona para cada ruta relacionada.
Muestra imagen, nombre y enlace a la página de la ruta (/rutas/{slug}).
CLASES que el JS rellena: .destino-ruta-img, .destino-ruta-name; el enlace .destino-ruta-card tiene href.
--}}
<template id="destino-ruta-card-template">
    <a href="#" class="destino-ruta-card block group bg-white rounded-xl shadow-lg overflow-hidden transition-all duration-300 hover:-translate-y-2 hover:shadow-2xl flex flex-col h-full">
        <div class="relative aspect-video overflow-hidden">
            <img class="destino-ruta-img w-full h-full object-cover transition-transform duration-700 group-hover:scale-110" src="" alt="">
        </div>
        <div class="p-6 flex flex-col flex-grow">
            <h3 class="destino-ruta-name font-titulos text-3xl font-bold text-verde-bosque mb-3 line-clamp-2"></h3>
            <div class="mt-auto">
                <span class="block w-full text-center bg-verde-bosque text-white font-bold py-3 px-6 rounded-full uppercase tracking-wide text-xs md:text-sm transition-all duration-300 shadow-md hover:shadow-lg border-2 border-verde-bosque hover:bg-white hover:text-verde-bosque">
                    Ver ruta completa
                </span>
            </div>
        </div>
    </a>
</template>

@endsection

{{--
Scripts de esta página: mapaDestinoRutas.js se carga primero para que el módulo
esté definido; destino-detail.js lee el slug, pide la API y rellena el detalle,
y si hay rutas asociadas inicializa el mapa.
--}}
@push('scripts')
@vite(['resources/js/destinos/mapaDestinoRutas.js', 'resources/js/destinos/destino-detail.js'])
@endpush