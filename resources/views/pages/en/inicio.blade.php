{{-- EN: Home page. Same structure as pages.inicio, English text. --}}
@extends('layouts.app')

@section('content')

<section id="hero" class="relative h-[80vh] w-full overflow-hidden">
    <div class="absolute inset-0">
        <img src="{{ asset('assets/img/herorutas.jpg') }}" alt="Alto Campoo landscape" class="w-full h-full object-cover">
        <div class="absolute inset-0 bg-black/70"></div>
    </div>

    <div class="relative z-10 container mx-auto px-4 h-full flex flex-col justify-center items-center text-center text-white">
        <span class="font-bold tracking-[0.2em] text-verde-claro mb-4 uppercase animate-fade-in-up">
            Cantabria Infinita
        </span>

        <h1 class="font-titulos text-5xl md:text-7xl lg:text-8xl font-bold mb-6 drop-shadow-md uppercase leading-tight animate-fade-in-up delay-100">
            Alto Campoo <br>
            <span class="text-verde-claro">All Year Round</span>
        </h1>

        <p class="text-lg md:text-xl max-w-2xl mb-10 text-gray-100 font-medium animate-fade-in-up delay-200">
            Discover the mountain beyond the snow. Hiking, nature, gastronomy and adventure in the heart of Cantabria.
        </p>

        <div class="flex flex-col md:flex-row gap-6 animate-fade-in-up delay-300 w-full md:w-auto">
            <a href="{{ route('en.rutas.index') }}"
                class="bg-verde-bosque text-white hover:bg-white hover:text-verde-bosque font-bold py-4 px-10 rounded-full transition-all transform hover:scale-105 shadow-xl flex items-center justify-center gap-2 uppercase tracking-wide border-2 border-verde-bosque">
                Explore Trails
            </a>

            <a href="#otras-actividades"
                class="bg-transparent border-2 border-white text-white hover:bg-white hover:text-verde-bosque font-bold py-4 px-10 rounded-full transition-all flex items-center justify-center gap-2 uppercase tracking-wide">
                Other Activities
            </a>
        </div>
    </div>
</section>

<section id="seccion-clima" class="py-12 bg-white border-b border-gray-100" data-iconos-clima="{{ asset('assets/weather-icons-2.0.0/production/fill/darksky') }}">
    <div class="container mx-auto px-4">
        <div id="tarjeta-clima" class="max-w-4xl mx-auto bg-white rounded-3xl p-8 shadow-xl border border-gray-100 flex flex-col md:flex-row items-center justify-between gap-8 transition-all duration-500 hover:shadow-2xl relative overflow-hidden">
            <div id="fondo-decorativo" class="absolute top-0 right-0 w-64 h-64 bg-gray-50 rounded-full blur-3xl -mr-16 -mt-16 opacity-50 transition-colors duration-500"></div>
            <div class="text-center md:text-left z-10">
                <h3 class="text-gray-400 font-bold text-sm tracking-widest uppercase mb-1">Live weather</h3>
                <h2 class="text-verde-bosque font-titulos font-bold text-3xl md:text-4xl uppercase mb-2">Alto Campoo</h2>
                <span class="inline-flex items-center justify-center md:justify-start gap-2 text-gray-500 font-medium bg-gray-50 px-4 py-2 rounded-full text-sm">
                    <svg class="w-4 h-4 text-verde-claro" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                    Altitude 1650m
                </span>
            </div>
            <div class="flex items-center gap-8 z-10">
                <div id="contenedor-icono-clima" class="w-24 h-24 flex items-center justify-center transition-transform duration-500 hover:scale-110">
                    <img id="icono-clima" src="" alt="Weather" class="w-full h-full object-contain drop-shadow-lg opacity-0 transition-opacity duration-700">
                </div>
                <div class="h-16 w-px bg-gray-200 hidden sm:block"></div>
                <div class="flex flex-col items-center md:items-start">
                    <div class="flex items-start">
                        <span id="clima-temperatura" class="text-6xl font-bold text-negro-profundo tracking-tighter">--</span>
                        <span class="text-2xl font-bold text-gray-400 mt-2">°C</span>
                    </div>
                    <span id="clima-texto" class="text-lg font-medium text-gray-500 capitalize">Loading...</span>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="carrusel-rutas" class="py-20 bg-white relative">
    <div class="container mx-auto px-4 text-center mb-12">
        <h2 class="text-4xl md:text-5xl font-titulos font-bold text-verde-bosque uppercase mb-2">
            Featured Trails
        </h2>
        <p class="text-gray-500 text-lg font-cuerpo max-w-2xl mx-auto">
            Our selection of trails for this season
        </p>
    </div>
    <div class="container mx-auto relative max-w-7xl px-0 md:px-16">
        <button id="btn-prev"
            class="absolute left-0 top-1/2 -translate-y-1/2 z-20 hidden md:flex items-center justify-center w-12 h-[90%] max-h-[420px] bg-white text-verde-bosque shadow-md hover:shadow-xl border border-gray-100 transition-all duration-300 ease-out opacity-100 disabled:opacity-30 hover:bg-verde-bosque hover:text-white focus:outline-none"
            aria-label="Previous trail">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
            </svg>
        </button>
        <div id="carousel-track" class="flex gap-6 overflow-x-auto snap-x snap-mandatory scroll-smooth py-8 px-4 scrollbar-hide"></div>
        <button id="btn-next"
            class="absolute right-0 top-1/2 -translate-y-1/2 z-20 hidden md:flex items-center justify-center w-12 h-[90%] max-h-[420px] bg-white text-verde-bosque shadow-md hover:shadow-xl border border-gray-100 transition-all duration-300 ease-out opacity-100 disabled:opacity-30 hover:bg-verde-bosque hover:text-white focus:outline-none"
            aria-label="Next trail">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
            </svg>
        </button>
    </div>
</section>

<template id="ruta-destacada-card-template">
    <div class="group relative flex flex-col w-full bg-white shadow-md hover:shadow-xl rounded-2xl overflow-hidden transition-all duration-300 transform hover:-translate-y-1 border border-gray-100 cursor-pointer ruta-destacada-card">
        <figure class="h-56 overflow-hidden relative">
            <img src="" alt="" class="ruta-destacada-img w-full h-full object-cover transition-transform duration-700 group-hover:scale-110">
            <div class="absolute top-3 right-3 bg-white/90 backdrop-blur-sm text-verde-bosque text-xs font-bold px-3 py-1 rounded-full shadow-sm flex items-center gap-1 border border-gray-100">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="currentColor" viewBox="0 -960 960 960">
                    <path d="M480-480q33 0 56.5-23.5T560-560q0-33-23.5-56.5T480-640q-33 0-56.5 23.5T400-560q0 33 23.5 56.5T480-480Zm0 294q122-112 181-203.5T720-552q0-109-69.5-178.5T480-800q-101 0-170.5 69.5T240-552q0 71 59 162.5T480-186Zm0 106Q319-217 239.5-334.5T160-552q0-150 96.5-239T480-880q127 0 223.5 89T800-552q0 100-79.5 217.5T480-80Zm0-480Z" />
                </svg>
                <span class="ruta-destacada-dificultad"></span>
            </div>
        </figure>
        <div class="p-6 flex flex-col flex-grow">
            <h2 class="font-titulos text-3xl font-bold mb-3 line-clamp-1 text-verde-bosque ruta-destacada-name"></h2>
            <div class="flex items-center gap-4 text-sm text-gray-500 mb-4">
                <div class="flex items-center gap-1.5 bg-gray-50 px-2 py-1 rounded-lg">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-verde-bosque" fill="currentColor" viewBox="0 -960 960 960">
                        <path d="M480-120q-74 0-139.5-28.5T226-226q-49-49-77.5-114.5T120-480q0-44 10-85.5t29-78q19-36.5 45.5-68T264-768l272 272-56 56-216-216q-30 36-47 80.5T200-480q0 116 82 198t198 82q116 0 198-82t82-198q0-107-68.5-184.5T520-756v76h-80v-160h40q74 0 139.5 28.5T734-734q49 49 77.5 114.5T840-480q0 74-28.5 139.5T734-226q-49 49-114.5 77.5T480-120Z" />
                    </svg>
                    <span class="font-medium ruta-destacada-duracion"></span>
                </div>
                <div class="w-px h-4 bg-gray-300"></div>
                <div class="flex items-center gap-1.5 bg-gray-50 px-2 py-1 rounded-lg">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-verde-bosque" fill="currentColor" viewBox="0 -960 960 960">
                        <path d="M480-480q33 0 56.5-23.5T560-560q0-33-23.5-56.5T480-640q-33 0-56.5 23.5T400-560q0 33 23.5 56.5T480-480Zm0 294q122-112 181-203.5T720-552q0-109-69.5-178.5T480-800q-101 0-170.5 69.5T240-552q0 71 59 162.5T480-186Zm0 106Q319-217 239.5-334.5T160-552q0-150 96.5-239T480-880q127 0 223.5 89T800-552q0 100-79.5 217.5T480-80Zm0-480Z" />
                    </svg>
                    <span class="font-medium ruta-destacada-distancia"></span>
                </div>
            </div>
            <div class="relative overflow-hidden max-h-20 md:max-h-24 mb-6 flex-grow">
                <p class="text-sm text-gray-500 line-clamp-2 mb-6 flex-grow leading-relaxed ruta-destacada-descripcion"></p>
                <div class="absolute inset-x-0 bottom-0 h-10 md:h-12 bg-gradient-to-t from-white/90 to-transparent pointer-events-none"></div>
            </div>
            <div class="mt-auto">
                <a href="#" class="ruta-destacada-link block w-full text-center bg-verde-bosque text-white font-bold py-3 px-6 rounded-full uppercase tracking-wide text-xs md:text-sm transition-all duration-300 shadow-md hover:shadow-lg hover:scale-[1.02] border-2 border-verde-bosque hover:bg-white hover:text-verde-bosque">
                    View Details
                </a>
            </div>
        </div>
    </div>
</template>

<section id="novedades" class="py-20 bg-gris-claro">
    <div class="container mx-auto px-4">
        <div class="container mx-auto px-4 text-center mb-12">
            <h2 class="text-4xl md:text-5xl font-titulos font-bold text-verde-bosque uppercase mb-2">
                Latest News
            </h2>
            <p class="text-gray-500 text-lg font-cuerpo max-w-2xl mx-auto">
                Stay informed about the latest news from Alto Campoo
            </p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            @if($noticiasRecientes->isNotEmpty())
            @php($noticiaPrincipal = $noticiasRecientes->first())
            <article class="md:col-span-2 group relative h-full rounded-2xl overflow-hidden shadow-lg cursor-pointer" onclick="window.location.href='{{ route('en.novedades.show', $noticiaPrincipal->slug) }}'">
                <img src="{{ $noticiaPrincipal->main_image_url ? $noticiaPrincipal->main_image_url : 'https://placehold.co/800x600/004441/FFF?text=Actea+News' }}" class="w-full h-full object-cover transition duration-700 group-hover:scale-110" alt="{{ $noticiaPrincipal->title_en ?? $noticiaPrincipal->title }}">
                <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/20 to-transparent p-8 flex flex-col justify-end">
                    <h3 class="font-titulos text-4xl font-bold text-white mb-2 line-clamp-2 group-hover:text-verde-claro transition-colors leading-tight">{{ $noticiaPrincipal->title_en ?? $noticiaPrincipal->title }}</h3>
                    <div class="flex items-center gap-1 bg-gray-50/90 px-2 py-1 rounded-lg text-xs text-gray-700 mb-3 w-fit">
                        <svg class="w-3 h-3 text-verde-bosque" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" stroke-width="2" />
                        </svg>
                        <span class="font-medium">{{ $noticiaPrincipal->published_at?->format('d M Y') }}</span>
                    </div>
                    <p class="text-gray-200 text-sm text-justify leading-relaxed line-clamp-2">{{ \Illuminate\Support\Str::limit(strip_tags($noticiaPrincipal->content_en ?? $noticiaPrincipal->content ?? ''), 140) }}</p>
                </div>
            </article>
            @endif
            <div class="flex flex-col gap-4">
                @foreach($noticiasRecientes->slice(1) as $noticia)
                <article class="group bg-white rounded-xl shadow-lg overflow-hidden transition-all duration-300 hover:-translate-y-1 hover:shadow-2xl cursor-pointer flex flex-col h-full" onclick="window.location.href='{{ route('en.novedades.show', $noticia->slug) }}'">
                    <div class="relative h-32 overflow-hidden">
                        <img class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110"
                            src="{{ $noticia->main_image_url ?? $noticia->main_image_preview_url ?? 'https://placehold.co/600x400/f3f4f6/9ca3af?text=No+image' }}"
                            alt="{{ $noticia->title_en ?? $noticia->title }}" loading="lazy">
                    </div>
                    <div class="p-4 flex flex-col flex-grow">
                        <h3 class="font-titulos text-4xl font-bold text-gray-800 mb-2 line-clamp-1 group-hover:text-verde-bosque transition-colors leading-tight">
                            {{ $noticia->title_en ?? $noticia->title }}
                        </h3>
                        <div class="flex items-center gap-1 bg-gray-50 px-2 py-1 rounded-lg text-xs text-gray-500 mb-3 w-fit">
                            <svg class="w-3 h-3 text-verde-bosque" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" stroke-width="2" />
                            </svg>
                            <span class="font-medium">{{ $noticia->published_at?->format('d M Y') }}</span>
                        </div>
                        <div class="mt-auto">
                            <a href="{{ route('en.novedades.show', $noticia->slug) }}"
                                class="block w-full text-center bg-verde-bosque text-white font-bold py-2 px-4 rounded-full uppercase tracking-wide text-xs transition-all duration-300 shadow-md hover:shadow-lg hover:scale-[1.02] border-2 border-verde-bosque hover:bg-white hover:text-verde-bosque">
                                View Details
                            </a>
                        </div>
                    </div>
                </article>
                @endforeach
            </div>
        </div>
    </div>
</section>

<section id="newsletter" class="py-20 bg-verde-bosque text-white relative overflow-hidden" aria-labelledby="newsletter-heading">
    <svg class="absolute top-0 left-0 w-full h-full text-white opacity-5" fill="currentColor" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 100 C 20 0 50 0 100 100 Z"></path>
    </svg>
    <div class="container mx-auto px-4 relative z-10 flex flex-col md:flex-row items-center justify-center gap-12 text-center md:text-left">
        <div class="md:w-1/2 max-w-lg">
            <h2 id="newsletter-heading" class="text-3xl font-titulos font-bold mb-3">Stay informed</h2>
            <p class="text-gray-100">
                Subscribe to receive piste status alerts, gastronomic events and new trails directly to your email.
            </p>
        </div>
        <div class="md:w-1/2 w-full max-w-md">
            <form class="flex flex-col gap-4" aria-label="Newsletter subscription form">
                <div class="flex flex-col gap-2">
                    <label for="newsletter-email" class="text-sm font-medium text-white text-left">Email address</label>
                    <input type="email" id="newsletter-email" name="email" placeholder="example@email.com" required aria-required="true" aria-describedby="newsletter-privacy"
                        class="w-full px-6 py-4 rounded-lg bg-white text-negro-profundo placeholder-gray-500 border-2 border-white/30 focus:border-verde-claro focus:outline-none focus:ring-4 focus:ring-verde-claro/50 transition">
                </div>
                <button type="submit" class="w-full bg-transparent border-2 border-white text-white hover:bg-white hover:text-verde-bosque font-bold py-4 px-10 rounded-full transition-all flex items-center justify-center gap-2 uppercase tracking-wide">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                    </svg>
                    Subscribe
                </button>
            </form>
            <p id="newsletter-privacy" class="text-sm text-white/90 mt-4 text-center">*We respect your privacy. No spam.</p>
        </div>
    </div>
</section>

<section id="otras-actividades" class="py-20 bg-white">
    <div class="container mx-auto px-4 text-center">
        <div class="container mx-auto px-4 text-center mb-12">
            <h2 class="text-4xl md:text-5xl font-titulos font-bold text-verde-bosque uppercase mb-2">
                Rural tourism activities
            </h2>
            <p class="text-gray-500 text-lg font-cuerpo max-w-2xl mx-auto">
                Discover activities and experiences in the Alto Campoo area
            </p>
        </div>
        <div id="inicio-actividades-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="col-span-full text-center py-20" id="inicio-actividades-loading">
                <div class="inline-block animate-spin rounded-full h-10 w-10 border-t-2 border-b-2 border-verde-bosque"></div>
                <p class="mt-4 text-gray-600">Loading categories...</p>
            </div>
        </div>
    </div>
</section>

@endsection

{{--
===============================================================================
SCRIPTS ESPECIFICOS DE LA HOME EN INGLES
===============================================================================

Aunque esta vista pinta textos en ingles, se conserva la misma estrategia tecnica
que en la home en español para simplificar mantenimiento.

Estrategia:
    - la vista define su contenido principal
    - los scripts concretos de la pantalla se envian a la pila de scripts
    - el layout comun los renderiza al final del documento

Scripts incluidos:
    1) carrousel-rutas.js
       Obtiene rutas destacadas y construye tarjetas del carrusel.

    2) activities.js
       Obtiene categorias de actividades y renderiza el bloque dinamico.

Ventajas:
    - coherencia entre versiones de idioma
    - menos duplicacion de codigo
    - menor riesgo de comportamientos diferentes entre ES y EN
--}}
@push('scripts')
    @vite(['resources/js/carrousel-rutas.js', 'resources/js/activities/activities.js'])
@endpush