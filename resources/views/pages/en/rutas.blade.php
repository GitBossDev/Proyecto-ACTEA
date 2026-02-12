{{-- EN: Trails map page. Same structure as pages.rutas, English text. --}}
@extends('layouts.app')

@section('content')

<section class="container mx-auto px-4 md:px-8 py-8 pb-16">

    <div class="relative w-full h-96 rounded-xl overflow-hidden mb-8 shadow-lg">
        <img src="{{ asset('assets/img/herorutas.jpg') }}" alt="Trails background" class="w-full h-full object-cover brightness-75">
        <div class="absolute inset-0 flex flex-col justify-center items-center text-white">
            <h1 class="font-titulos text-4xl md:text-5xl font-bold uppercase tracking-wider drop-shadow-md">
                Trail Map
            </h1>
            <p class="mt-2 font-bold text-lg max-w-xl text-center">
                Explore Alto Campoo step by step
            </p>
        </div>
    </div>

    <div class="bg-white p-6 rounded-lg shadow-md mb-8 border border-gray-200">
        <h2 class="text-verde-bosque font-titulos text-2xl mb-4 uppercase font-bold border-b border-gray-200 pb-2">
            Filter Trails
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <label class="block text-verde-bosque font-bold mb-2 text-sm uppercase tracking-wide" for="filtro-dificultad">Difficulty</label>
                <select id="filtro-dificultad" class="w-full border border-gray-300 bg-white rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-verde-claro transition-shadow cursor-pointer appearance-none">
                    <option value="todas">All</option>
                    <option value="facil">Easy</option>
                    <option value="moderada">Moderate</option>
                    <option value="dificil">Hard</option>
                </select>
            </div>
            <div>
                <label class="block text-verde-bosque font-bold mb-2 text-sm uppercase tracking-wide" for="filtro-duracion">Duration</label>
                <select id="filtro-duracion" class="w-full border border-gray-300 bg-white rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-verde-claro transition-shadow cursor-pointer appearance-none">
                    <option value="todas">All</option>
                    <option value="corta">Under 2h</option>
                    <option value="media">2h to 4h</option>
                    <option value="larga">Over 4h</option>
                </select>
            </div>
            <div class="flex items-end">
                <button id="btn-reset-filters" type="button" class="w-full bg-gray-100 hover:bg-verde-bosque hover:text-white text-verde-bosque font-bold py-3 px-4 rounded-lg transition-all uppercase border border-gray-300 shadow-sm active:transform active:scale-95">
                    Clear Filters
                </button>
            </div>
        </div>
    </div>

    <div class="relative rounded-xl overflow-hidden shadow-2xl border-4 border-white h-[600px]">
        <div class="absolute top-4 left-1/2 transform -translate-x-1/2 z-10 bg-white/95 backdrop-blur px-6 py-2 rounded-full shadow-lg border border-verde-claro/30 pointer-events-none">
            <h3 class="font-titulos text-xl text-verde-bosque font-bold uppercase tracking-widest">Interactive Viewer</h3>
        </div>
        <div id="map" class="w-full h-full z-10" aria-label="Alto Campoo trails map"></div>
        <div id="ruta-tarjeta" class="absolute top-4 right-4 z-[1000] hidden w-72 md:w-80 lg:w-96 max-w-[90vw]" aria-labelledby="tarjeta-titulo" role="dialog" aria-modal="true">
            <div class="overflow-hidden rounded-xl bg-white shadow-2xl border border-gray-200">
                <div class="relative h-28 bg-gray-200">
                    <img id="tarjeta-img" src="" alt="Trail image" class="w-full h-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent"></div>
                    <button id="btn-cerrar-tarjeta" type="button" class="absolute top-1.5 right-1.5 p-1.5 bg-white/90 hover:bg-white rounded-full text-gray-700 transition-colors cursor-pointer shadow" aria-label="Close card">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                    <h3 id="tarjeta-titulo" class="absolute bottom-2 left-3 right-10 text-base md:text-lg lg:text-xl font-titulos font-bold text-white uppercase drop-shadow-md line-clamp-2"></h3>
                </div>
                <div class="px-3 py-3">
                    <div class="flex justify-between items-center text-[12px] text-gray-600 mb-2 bg-gray-50 px-2 py-2 rounded-lg gap-1">
                        <div class="flex flex-col items-center flex-1"><span id="tarjeta-dificultad" class="font-bold uppercase tracking-wide"></span></div>
                        <div class="w-px h-4 bg-gray-300"></div>
                        <div class="flex flex-col items-center flex-1"><span id="tarjeta-duracion" class="font-bold uppercase tracking-wide"></span></div>
                        <div class="w-px h-4 bg-gray-300"></div>
                        <div class="flex flex-col items-center flex-1"><span id="tarjeta-distancia" class="font-bold uppercase tracking-wide"></span></div>
                    </div>
                    <p id="tarjeta-descripcion" class="text-gray-500 mb-2 text-[12px] leading-snug line-clamp-1"></p>
                    <a id="btn-ver-detalle-ruta" href="#" class="block w-full bg-verde-bosque hover:bg-white hover:text-verde-bosque text-white font-bold py-2 px-3 rounded-lg transition-all text-center uppercase tracking-wider text-xs shadow-md hover:shadow-lg border-2 border-verde-bosque">View Full Details</a>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-6 bg-white p-4 rounded-lg shadow-md border border-gray-200">
        <h2 class="text-verde-bosque font-titulos text-2xl mb-4 uppercase font-bold border-b border-gray-200 pb-2">
            Difficulty Legend
        </h2>
        <div class="flex flex-wrap gap-6 justify-center md:justify-start p-4 rounded-lg">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-full bg-verde-montania"></div>
                <span class="block text-verde-bosque font-bold text-sm uppercase tracking-wide">Easy</span>
            </div>
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-full bg-yellow-500"></div>
                <span class="block text-verde-bosque font-bold text-sm uppercase tracking-wide">Moderate</span>
            </div>
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-full bg-red-500"></div>
                <span class="block text-verde-bosque font-bold text-sm uppercase tracking-wide">Hard</span>
            </div>
        </div>
    </div>

</section>

@vite(['resources/js/trails/map.js'])

@endsection