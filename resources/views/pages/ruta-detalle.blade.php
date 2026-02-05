{{--
╔══════════════════════════════════════════════════════════════════════════════╗
║                    PÁGINA: DETALLE DE UNA RUTA (por slug)                    ║
║  Vista de una ruta individual. El contenido se carga por JavaScript:         ║
║  route-detail.js lee data-slug del contenedor #ruta-page y llama a           ║
║  GET /api/routes/{slug}, luego rellena los elementos con id ruta-*.          ║
<<<<<<< HEAD
║  Si hay gpx_url se muestra el mapa de detalle (solo esta ruta + flecha       ║
║  de ubicación con watchPosition) y los botones PDF/GPX debajo del mapa.     ║
║  El controlador solo devuelve esta vista con el slug; los datos vía API.     ║
=======
║  El controlador RutaController::show($slug) solo devuelve esta vista con     ║
║  el slug; no pasa datos de la ruta (todo vía API en el front).               ║
>>>>>>> 42fe186395af32faf9ca41af73df87becc805d42
╚══════════════════════════════════════════════════════════════════════════════╝
--}}

@extends('layouts.app')

@section('content')

<section class="container mx-auto px-4 md:px-8">

    {{-- Contenedor principal: data-slug es leído por route-detail.js para la petición a la API. --}}
    <div id="ruta-page" data-slug="{{ $slug }}" class="max-w-4xl mx-auto">
        <div id="ruta-loading" class="text-center py-20">
            <div class="inline-block animate-spin rounded-full h-10 w-10 border-t-2 border-b-2 border-verde-bosque"></div>
        </div>

        {{-- Artículo de detalle: oculto hasta que route-detail.js reciba datos y llame a render(); entonces se muestra y se oculta #ruta-loading. --}}
        <article id="ruta-detail" class="hidden rounded-xl">
            <div class="relative w-full h-64 md:h-96 overflow-hidden">
                <img id="ruta-imagen" src="" alt="" class="w-full h-full object-cover">
                <div class="absolute inset-0 bg-black/20"></div>
                <div class="absolute left-8 bottom-8 text-white">
                    <h1 id="ruta-titulo" class="font-titulos text-4xl md:text-6xl lg:text-7xl font-bold uppercase tracking-tight drop-shadow-lg max-w-3xl leading-tight"></h1>
                </div>
            </div>

<<<<<<< HEAD
            {{-- Mapa de la ruta (solo esta ruta + flecha de ubicación). Se muestra cuando la API devuelve gpx_url. --}}
            <div id="ruta-detail-map-wrap" class="hidden w-full rounded-xl overflow-hidden shadow-lg border border-gray-200 my-6">
                <div id="ruta-detail-map" class="w-full h-[400px] md:h-[500px]" aria-label="Mapa de la ruta"></div>
            </div>

            <div class="p-6 md:p-10">
                <div id="ruta-descargas" class="hidden border-b pb-8 flex flex-wrap gap-4 mb-8">
                    <a id="ruta-pdf-link" href="#" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 bg-verde-bosque text-white font-bold py-3 px-6 rounded-xl hover:bg-verde-cerceta transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        Descargar PDF
                    </a>
                    <a id="ruta-gpx-link" href="#" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 bg-gray-700 text-white font-bold py-3 px-6 rounded-xl hover:bg-gray-800 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"></path></svg>
                        Descargar GPX
                    </a>
                </div>

=======
            <div class="p-6 md:p-10">
>>>>>>> 42fe186395af32faf9ca41af73df87becc805d42
                <div id="ruta-stats" class="flex flex-wrap gap-6 justify-between mb-8 p-6 bg-gray-50 rounded-xl border border-gray-100">
                    <div class="flex flex-col items-center">
                        <span class="text-verde-bosque font-bold text-2xl mb-1" id="ruta-distancia">-- km</span>
                        <span class="text-gray-500 text-sm uppercase">Distancia</span>
                    </div>
                    <div class="flex flex-col items-center">
                        <span class="text-verde-bosque font-bold text-2xl mb-1" id="ruta-duracion">--</span>
                        <span class="text-gray-500 text-sm uppercase">Duración</span>
                    </div>
                    <div class="flex flex-col items-center">
                        <span class="text-verde-bosque font-bold text-2xl mb-1 uppercase" id="ruta-dificultad">--</span>
                        <span class="text-gray-500 text-sm uppercase">Dificultad</span>
                    </div>
                    <div class="flex flex-col items-center" id="ruta-elevacion-wrap">
                        <span class="text-verde-bosque font-bold text-2xl mb-1" id="ruta-elevacion">-- m</span>
                        <span class="text-gray-500 text-sm uppercase">Desnivel +</span>
                    </div>
                </div>

                <div id="ruta-descripcion" class="prose max-w-none text-negro-profundo font-cuerpo leading-relaxed mb-12 text-base md:text-lg"></div>

<<<<<<< HEAD
=======
                <div id="ruta-descargas" class="hidden border-t pt-8 flex flex-wrap gap-4">
                    <a id="ruta-pdf-link" href="#" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 bg-verde-bosque text-white font-bold py-3 px-6 rounded-xl hover:bg-verde-cerceta transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        Descargar PDF
                    </a>
                    <a id="ruta-gpx-link" href="#" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 bg-gray-700 text-white font-bold py-3 px-6 rounded-xl hover:bg-gray-800 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"></path></svg>
                        Descargar GPX
                    </a>
                </div>

>>>>>>> 42fe186395af32faf9ca41af73df87becc805d42
                <div id="ruta-pois" class="hidden border-t pt-8 mt-8">
                    <h2 class="font-titulos text-2xl text-verde-bosque uppercase mb-4">Puntos de interés</h2>
                    <div id="ruta-pois-list" class="grid grid-cols-1 md:grid-cols-2 gap-4"></div>
                </div>
            </div>
        </article>
    </div>

</section>

@endsection

{{-- Script solo para esta página: obtiene el slug de #ruta-page, llama a GET /api/routes/{slug} y rellena los elementos con id ruta-* (titulo, imagen, stats, descripción, enlaces PDF/GPX, POIs). --}}
@push('scripts')
@vite(['resources/js/trails/route-detail.js'])
@endpush
