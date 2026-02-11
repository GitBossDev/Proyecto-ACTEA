{{-- EN: Destination (point of interest) detail. Content from API with lang=en via destino-detail.js. --}}
@extends('layouts.app')

@section('content')

<section class="container mx-auto px-4 md:px-8">

    <div id="destino-page" data-slug="{{ $slug }}" class="max-w-4xl mx-auto">
        <div id="destino-loading" class="text-center py-20">
            <div class="inline-block animate-spin rounded-full h-10 w-10 border-t-2 border-b-2 border-verde-bosque"></div>
        </div>

        <article id="destino-detail" class="hidden rounded-xl">
            <div class="relative w-full h-64 md:h-96 overflow-hidden rounded-xl">
                <img id="destino-imagen" src="" alt="" class="w-full h-full object-cover">
                <div class="absolute inset-0 bg-black/30"></div>
                <div class="absolute left-8 bottom-8 text-white">
                    <h1 id="destino-titulo" class="font-titulos text-4xl md:text-6xl font-bold uppercase tracking-tight drop-shadow-lg max-w-3xl leading-tight"></h1>
                </div>
            </div>

            <div class="p-6 md:p-10">
                <div id="destino-descripcion" class="prose max-w-none text-negro-profundo font-cuerpo leading-relaxed mb-8 text-base md:text-lg"></div>

                <div id="destino-audio-wrap" class="hidden mb-8">
                    <h3 class="font-titulos font-bold text-3xl text-verde-bosque uppercase mb-2">Audio</h3>
                    <audio id="destino-audio" controls class="w-full max-w-md"></audio>
                </div>

                <div id="destino-youtube-wrap" class="hidden mb-8">
                    <h3 class="font-titulos font-bold text-3xl text-verde-bosque uppercase mb-2">Video</h3>
                    <div id="destino-youtube-embed" class="aspect-video max-w-2xl rounded-xl overflow-hidden"></div>
                </div>

                <div id="destino-map-wrap" class="relative z-0 hidden w-full my-8">
                    <h2 class="font-titulos font-bold text-3xl text-verde-bosque uppercase mb-4">Trails map</h2>
                    <div class="relative rounded-xl overflow-hidden shadow-lg border border-gray-200">
                        <div id="destino-map" class="w-full h-[400px] md:h-[500px]" aria-label="Destination trails map"></div>
                        <div id="destino-ruta-tarjeta" class="absolute top-4 right-4 z-[1000] hidden w-72 max-w-[90vw]" aria-labelledby="destino-tarjeta-titulo" role="dialog" aria-modal="true">
                            <div class="overflow-hidden rounded-xl bg-white shadow-2xl border border-gray-200">
                                <div class="relative h-28 bg-gray-200">
                                    <img id="destino-tarjeta-img" src="" alt="" class="w-full h-full object-cover">
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent"></div>
                                    <button id="btn-cerrar-destino-tarjeta" type="button" class="absolute top-1.5 right-1.5 p-1.5 bg-white/90 hover:bg-white rounded-full text-gray-700 transition-colors cursor-pointer shadow" aria-label="Close card">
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
                                    <a id="btn-ver-detalle-destino-ruta" href="#" class="block w-full bg-verde-bosque hover:bg-white hover:text-verde-bosque text-white font-bold py-2 px-3 rounded-lg transition-all text-center uppercase tracking-wider text-xs shadow-md hover:shadow-lg border-2 border-verde-bosque">View full details</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="destino-rutas-wrap" class="relative z-10 border-t pt-8 mt-8">
                    <h2 class="font-titulos font-bold text-3xl text-verde-bosque uppercase mb-4">Trails passing through this destination</h2>
                    <div id="destino-rutas-list" class="grid grid-cols-1 md:grid-cols-2 gap-6"></div>
                    <p id="destino-rutas-empty" class="hidden text-gray-500">No associated trails at the moment.</p>
                </div>
            </div>
        </article>
    </div>

</section>

<template id="destino-ruta-card-template">
    <a href="#" class="destino-ruta-card block group bg-white rounded-xl shadow-lg overflow-hidden transition-all duration-300 hover:-translate-y-2 hover:shadow-2xl flex flex-col h-full">
        <div class="relative aspect-video overflow-hidden">
            <img class="destino-ruta-img w-full h-full object-cover transition-transform duration-700 group-hover:scale-110" src="" alt="">
        </div>
        <div class="p-6 flex flex-col flex-grow">
            <h3 class="destino-ruta-name font-titulos text-3xl font-bold text-verde-bosque mb-3 line-clamp-2"></h3>
            <div class="mt-auto">
                <span class="block w-full text-center bg-verde-bosque text-white font-bold py-3 px-6 rounded-full uppercase tracking-wide text-xs md:text-sm transition-all duration-300 shadow-md hover:shadow-lg border-2 border-verde-bosque hover:bg-white hover:text-verde-bosque">
                    View full trail
                </span>
            </div>
        </div>
    </a>
</template>

@endsection

@push('scripts')
@vite(['resources/js/destinos/mapaDestinoRutas.js', 'resources/js/destinos/destino-detail.js'])
@endpush