{{--
╔══════════════════════════════════════════════════════════════════════════════╗
║                         PÁGINA: INICIO (HOME)                                ║
║  Contenido: hero con imagen y CTA, tiempo actual (clima.js, iconos locales  ║
║  weather-icons-2.0.0), carrusel                                             ║
║  "Rutas Destacadas" (datos desde HomeController + componente cartaRuta),     ║
║  novedades, newsletter y enlaces a otras secciones.                         ║
║  Estilos del hero (animate-fade-in-up, delay-*) y del carrusel (scrollbar-  ║
║  hide) están en resources/css/app.css; el carrusel usa carrousel.js.        ║
╚══════════════════════════════════════════════════════════════════════════════╝
--}}

@extends('layouts.app')

@section('content')

{{-- Hero: imagen de fondo, título "Alto Campoo Todo el Año", textos con animación fadeInUp y retrasos (clases en app.css). --}}
<section id="hero" class="relative h-[80vh] w-full overflow-hidden">
    <div class="absolute inset-0">
        <img src="{{ asset('assets/img/herorutas.jpg') }}" alt="Paisaje de Alto Campoo" class="w-full h-full object-cover">
        <div class="absolute inset-0 bg-black/70"></div>
    </div>

    <div class="relative z-10 container mx-auto px-4 h-full flex flex-col justify-center items-center text-center text-white">
        <span class="font-bold tracking-[0.2em] text-verde-claro mb-4 uppercase animate-fade-in-up">
            Cantabria Infinita
        </span>

        <h1 class="font-titulos text-5xl md:text-7xl lg:text-8xl font-bold mb-6 drop-shadow-md uppercase leading-tight animate-fade-in-up delay-100">
            Alto Campoo <br>
            <span class="text-verde-claro">Todo el Año</span>
        </h1>

        <p class="text-lg md:text-xl max-w-2xl mb-10 text-gray-100 font-medium animate-fade-in-up delay-200">
            Descubre la montaña más allá de la nieve. Senderismo, naturaleza, gastronomía y aventura en el corazón de Cantabria.
        </p>

        <div class="flex flex-col md:flex-row gap-6 animate-fade-in-up delay-300 w-full md:w-auto">
            <a href="{{ route('rutas.index') }}"
                class="bg-verde-bosque text-white hover:bg-white hover:text-verde-bosque font-bold py-4 px-10 rounded-full transition-all transform hover:scale-105 shadow-xl flex items-center justify-center gap-2 uppercase tracking-wide border-2 border-verde-bosque">
                Explorar Rutas
            </a>

            <a href="#otras-actividades"
                class="bg-transparent border-2 border-white text-white hover:bg-white hover:text-verde-bosque font-bold py-4 px-10 rounded-full transition-all flex items-center justify-center gap-2 uppercase tracking-wide">
                Otras Actividades
            </a>
        </div>
    </div>

    {{--  Flecha animada para el hero, comentada debido a problemas 
    <div class="hidden sm:block absolute bottom-10 left-1/2 transform -translate-x-1/2 animate-bounce text-white">
        <svg class="w-8 h-8 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path>
        </svg>
    </div>
    --}}
</section>
<section id="seccion-clima" class="py-12 bg-white border-b border-gray-100" data-iconos-clima="{{ asset('assets/weather-icons-2.0.0/production/fill/darksky') }}">
    <div class="container mx-auto px-4">
        <div id="tarjeta-clima" class="max-w-4xl mx-auto bg-white rounded-3xl p-8 shadow-xl border border-gray-100 flex flex-col md:flex-row items-center justify-between gap-8 transition-all duration-500 hover:shadow-2xl relative overflow-hidden">

            <div id="fondo-decorativo" class="absolute top-0 right-0 w-64 h-64 bg-gray-50 rounded-full blur-3xl -mr-16 -mt-16 opacity-50 transition-colors duration-500"></div>

            <div class="text-center md:text-left z-10">
                <h3 class="text-gray-400 font-bold text-sm tracking-widest uppercase mb-1">Tiempo en directo</h3>
                <h2 class="text-verde-bosque font-titulos font-bold text-3xl md:text-4xl uppercase mb-2">Alto Campoo</h2>

                <span class="inline-flex items-center justify-center md:justify-start gap-2 text-gray-500 font-medium bg-gray-50 px-4 py-2 rounded-full text-sm">
                    <svg class="w-4 h-4 text-verde-claro" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                    Altura 1650m
                </span>
            </div>

            <div class="flex items-center gap-8 z-10">

                <div id="contenedor-icono-clima" class="w-24 h-24 flex items-center justify-center transition-transform duration-500 hover:scale-110">
                    <img id="icono-clima" src="" alt="Estado del clima" class="w-full h-full object-contain drop-shadow-lg opacity-0 transition-opacity duration-700">
                </div>

                <div class="h-16 w-px bg-gray-200 hidden sm:block"></div>

                <div class="flex flex-col items-center md:items-start">
                    <div class="flex items-start">
                        <span id="clima-temperatura" class="text-6xl font-bold text-negro-profundo tracking-tighter">--</span>
                        <span class="text-2xl font-bold text-gray-400 mt-2">°C</span>
                    </div>
                    <span id="clima-texto" class="text-lg font-medium text-gray-500 capitalize">Cargando...</span>
                </div>
            </div>
        </div>
    </div>
</section>

{{--
═══════════════════════════════════════════════════════════════════════════════
SECCIÓN: RUTAS DESTACADAS (carrusel horizontal)
═══════════════════════════════════════════════════════════════════════════════
Las rutas se cargan por JS desde GET /api/routes/featured (carrousel-rutas.js).
El track se rellena clonando #ruta-destacada-card-template. Scroll: scrollbar-hide
(app.css); botones btn-prev/btn-next manejados por carrousel.js.
--}}
<section id="carrusel-rutas" class="py-20 bg-white relative">

    <div class="container mx-auto px-4 text-center mb-12">
        <h2 class="text-4xl md:text-5xl font-titulos font-bold text-verde-bosque uppercase mb-2">
            Rutas Destacadas
        </h2>
        <p class="text-gray-500 text-lg font-cuerpo max-w-2xl mx-auto">
            Nuestra selección de senderos para esta temporada
        </p>
    </div>

    <div class="container mx-auto relative max-w-7xl px-0 md:px-16">

        <button id="btn-prev"
            class="absolute left-0 top-1/2 -translate-y-1/2 z-20 
                       hidden md:flex items-center justify-center
                       w-12 h-[90%] max-h-[420px]
                       bg-white text-verde-bosque shadow-md hover:shadow-xl
                       border border-gray-100
                       transition-all duration-300 ease-out
                       opacity-100 disabled:opacity-30
                       hover:bg-verde-bosque hover:text-white
                       focus:outline-none"
            aria-label="Ruta anterior">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
            </svg>
        </button>

        <div id="carousel-track" class="flex gap-6 overflow-x-auto snap-x snap-mandatory scroll-smooth py-8 px-4 scrollbar-hide">
            {{-- Las tarjetas se inyectan por carrousel-rutas.js --}}
        </div>

        <button id="btn-next"
            class="absolute right-0 top-1/2 -translate-y-1/2 z-20 
                       hidden md:flex items-center justify-center
                       w-12 h-[90%] max-h-[420px]
                       bg-white text-verde-bosque shadow-md hover:shadow-xl
                       border border-gray-100
                       transition-all duration-300 ease-out
                       opacity-100 disabled:opacity-30
                       hover:bg-verde-bosque hover:text-white
                       focus:outline-none"
            aria-label="Ruta siguiente">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
            </svg>
        </button>

    </div>
</section>

{{-- Template para cada carta del carrusel (misma estructura/clases que el antiguo componente cartaRuta). --}}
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
                        <path d="M480-120q-74 0-139.5-28.5T226-226q-49-49-77.5-114.5T120-480q0-44 10-85.5t29-78q19-36.5 45.5-68T264-768l272 272-56 56-216-216q-30 36-47 80.5T200-480q0 116 82 198t198 82q116 0 198-82t82-198q0-107-68.5-184.5T520-756v76h-80v-160h40q74 0 139.5 28.5T734-734q49 49 77.5 114.5T840-480q0 74-28.5 139.5T734-226q-49 49-114.5 77.5T480-120ZM280-440q-17 0-28.5-11.5T240-480q0-17 11.5-28.5T280-520q17 0 28.5 11.5T320-480q0 17-11.5 28.5T280-440Zm200 200q-17 0-28.5-11.5T440-280q0-17 11.5-28.5T480-320q17 0 28.5 11.5T520-280q0 17-11.5 28.5T480-240Zm200-200q-17 0-28.5-11.5T640-480q0-17 11.5-28.5T680-520q17 0 28.5 11.5T720-480q0 17-11.5 28.5T680-440Z" />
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
                    Ver Detalles
                </a>
            </div>
        </div>
    </div>
</template>

{{--
═══════════════════════════════════════════════════════════════════════════════
SECCION: NOVEDADES (VERSIÓN ANTIGUA - COMENTADA)
═══════════════════════════════════════════════════════════════════════════════
Datos desde HomeController: $noticiasRecientes (coleccion News).
- Muestra las tres noticias más recientes
- La primera noticia se muestra como destacada (col-span-2).
- Las otras dos se muestran en tarjetas compactas.
--}}
<section id="novedades" class="py-20 bg-gris-claro">
    <div class="container mx-auto px-4">
        <div class="container mx-auto px-4 text-center mb-12">
            <h2 class="text-4xl md:text-5xl font-titulos font-bold text-verde-bosque uppercase mb-2">
                Últimas Novedades
            </h2>
            <p class="text-gray-500 text-lg font-cuerpo max-w-2xl mx-auto">
                Mantente informado sobre las últimas noticias de Alto Campoo 
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            @if($noticiasRecientes->isNotEmpty())
            @php($noticiaPrincipal = $noticiasRecientes->first())
            <article class="md:col-span-2 group relative h-full rounded-2xl overflow-hidden shadow-lg cursor-pointer" onclick="window.location.href='{{ route('novedades.show', $noticiaPrincipal->slug) }}'">
                <img src="{{ $noticiaPrincipal->main_image_url ? $noticiaPrincipal->main_image_url : 'https://placehold.co/800x600/004441/FFF?text=Actea+News' }}" class="w-full h-full object-cover transition duration-700 group-hover:scale-110" alt="{{ $noticiaPrincipal->title }}">
                <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/20 to-transparent p-8 flex flex-col justify-end">
                    <h3 class="font-titulos text-4xl font-bold text-white mb-2 line-clamp-2 group-hover:text-verde-claro transition-colors leading-tight">{{ $noticiaPrincipal->title }}</h3>
                    
                    <div class="flex items-center gap-1 bg-gray-50/90 px-2 py-1 rounded-lg text-xs text-gray-700 mb-3 w-fit">
                        <svg class="w-3 h-3 text-verde-bosque" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" stroke-width="2" />
                        </svg>
                        <span class="font-medium">{{ $noticiaPrincipal->published_at?->format('d M Y') }}</span>
                    </div>
                    
                    <p class="text-gray-200 text-sm text-justify leading-relaxed line-clamp-2">{{ \Illuminate\Support\Str::limit(strip_tags($noticiaPrincipal->content), 140) }}</p>
                </div>
            </article>
            @endif

            <div class="flex flex-col gap-4">
                @foreach($noticiasRecientes->slice(1) as $noticia)
                <article class="group bg-white rounded-xl shadow-lg overflow-hidden transition-all duration-300 hover:-translate-y-1 hover:shadow-2xl cursor-pointer flex flex-col h-full" onclick="window.location.href='{{ route('novedades.show', $noticia->slug) }}'">
                    <div class="relative h-32 overflow-hidden">
                        <img class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110" 
                             src="{{ $noticia->main_image_url ?? $noticia->main_image_preview_url ?? 'https://placehold.co/600x400/f3f4f6/9ca3af?text=Sin+imagen' }}" 
                             alt="{{ $noticia->title }}"
                             loading="lazy">
                    </div>

                    <div class="p-4 flex flex-col flex-grow">
                        <h3 class="font-titulos text-4xl font-bold text-gray-800 mb-2 line-clamp-2 group-hover:text-verde-bosque transition-colors leading-tight">
                            {{ $noticia->title }}
                        </h3>
                        
                        <div class="flex items-center gap-1 bg-gray-50 px-2 py-1 rounded-lg text-xs text-gray-500 mb-3 w-fit">
                            <svg class="w-3 h-3 text-verde-bosque" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" stroke-width="2" />
                            </svg>
                            <span class="font-medium">{{ $noticia->published_at?->format('d M Y') }}</span>
                        </div>
                        
                        <div class="relative overflow-hidden max-h-12 mb-3">
                            <p class="text-negro-profundo font-cuerpo text-lg text-justify leading-relaxed">
                                {{ \Illuminate\Support\Str::limit(strip_tags($noticia->content ?? $noticia->excerpt ?? ''), 80) }}
                            </p>
                            <div class="absolute inset-x-0 bottom-0 h-6 bg-gradient-to-t from-white/90 to-transparent pointer-events-none"></div>
                        </div>
 
                        <div class="mt-auto">
                            <a href="{{ route('novedades.show', $noticia->slug) }}" 
                               class="block w-full text-center bg-verde-bosque text-white font-bold py-2 px-4 rounded-full uppercase tracking-wide text-xs transition-all duration-300 shadow-md hover:shadow-lg hover:scale-[1.02] border-2 border-verde-bosque hover:bg-white hover:text-verde-bosque">
                                Ver Detalles
                            </a>
                        </div>
                    </div>
                </article>
                @endforeach
            </div>
        </div>
    </div>
</section>
{{--
═══════════════════════════════════════════════════════════════════════════════
SECCION: NOVEDADES (CARRUSEL HORIZONTAL)
═══════════════════════════════════════════════════════════════════════════════
Datos desde HomeController: $noticiasRecientes (coleccion News, 5 noticias).
Carrusel horizontal similar al de rutas destacadas, con diseño de tarjetas
idéntico a novedades.blade.php. Los botones prev/next usan IDs únicos
(btn-news-prev, btn-news-next) y el track usa carousel-news-track.
<section id="carrusel-novedades" class="py-20 bg-gris-claro relative">

    <div class="container mx-auto px-4 text-center mb-12">
        <h2 class="text-4xl md:text-5xl font-titulos font-bold text-verde-bosque uppercase mb-2">
            Últimas Novedades
        </h2>
        <p class="text-gray-500 text-lg font-cuerpo max-w-2xl mx-auto">
            Mantente informado sobre las últimas noticias de Alto Campoo
        </p>
    </div>

    <div class="container mx-auto relative max-w-7xl px-0 md:px-16">

        <button id="btn-news-prev"
            class="absolute left-0 top-1/2 -translate-y-1/2 z-20 
                       hidden md:flex items-center justify-center
                       w-12 h-[90%] max-h-[420px]
                       bg-white text-verde-bosque shadow-md hover:shadow-xl
                       border border-gray-100
                       transition-all duration-300 ease-out
                       opacity-100 disabled:opacity-30
                       hover:bg-verde-bosque hover:text-white
                       focus:outline-none"
            aria-label="Noticia anterior">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
            </svg>
        </button>

        <div id="carousel-news-track" class="flex gap-6 overflow-x-auto snap-x snap-mandatory scroll-smooth py-8 px-4 scrollbar-hide">

            @foreach($noticiasRecientes as $noticia)
            <div class="snap-center shrink-0 w-[300px] md:w-[350px]">
                <article class="group bg-white rounded-xl shadow-lg overflow-hidden transition-all duration-300 hover:-translate-y-2 hover:shadow-2xl cursor-pointer flex flex-col h-full" onclick="window.location.href='{{ route('novedades.show', $noticia->slug) }}'">
                    <div class="relative aspect-video overflow-hidden">
                        <img class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110" 
                             src="{{ $noticia->main_image_preview_url ?? $noticia->main_image_url ?? 'https://placehold.co/600x400/f3f4f6/9ca3af?text=Sin+imagen' }}" 
                             alt="{{ $noticia->title }}"
                             loading="lazy">
                    </div>

                    <div class="p-6 flex flex-col flex-grow">
                        <h3 class="font-titulos text-4xl font-bold text-gray-800 mb-3 line-clamp-1 group-hover:text-verde-bosque transition-colors">
                            {{ $noticia->title }}
                        </h3>
                        
                        <div class="flex items-center gap-1.5 bg-gray-50 px-2 py-1 rounded-lg text-sm text-gray-500 mb-4 w-fit">
                            <svg class="w-4 h-4 text-verde-bosque" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" stroke-width="2" />
                            </svg>
                            <span class="font-medium">{{ $noticia->published_at?->format('d M Y') }}</span>
                        </div>
                        
                        <div class="relative overflow-hidden max-h-20 md:max-h-24 mb-6">
                            <p class="text-negro-profundo text-base text-justify leading-relaxed">
                                {{ \Illuminate\Support\Str::limit(strip_tags($noticia->content ?? $noticia->excerpt ?? ''), 150) }}
                            </p>
                            <div class="absolute inset-x-0 bottom-0 h-10 md:h-12 bg-gradient-to-t from-white/90 to-transparent pointer-events-none"></div>
                        </div>
                        
                        <div class="mt-auto">
                            <a href="{{ route('novedades.show', $noticia->slug) }}" 
                               onclick="event.stopPropagation();"
                               class="block w-full text-center bg-verde-bosque text-white font-bold py-3 px-6 rounded-full uppercase tracking-wide text-xs md:text-sm transition-all duration-300 shadow-md hover:shadow-lg hover:scale-[1.02] border-2 border-verde-bosque hover:bg-white hover:text-verde-bosque">
                                Ver Detalles
                            </a>
                        </div>
                    </div>
                </article>
            </div>
            @endforeach

        </div>

        <button id="btn-news-next"
            class="absolute right-0 top-1/2 -translate-y-1/2 z-20 
                       hidden md:flex items-center justify-center
                       w-12 h-[90%] max-h-[420px]
                       bg-white text-verde-bosque shadow-md hover:shadow-xl
                       border border-gray-100
                       transition-all duration-300 ease-out
                       opacity-100 disabled:opacity-30
                       hover:bg-verde-bosque hover:text-white
                       focus:outline-none"
            aria-label="Noticia siguiente">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
            </svg>
        </button>

    </div>
</section>
--}}

<section id="newsletter" class="py-20 bg-verde-bosque text-white relative overflow-hidden" aria-labelledby="newsletter-heading">
    <svg class="absolute top-0 left-0 w-full h-full text-white opacity-5" fill="currentColor" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 100 C 20 0 50 0 100 100 Z"></path>
    </svg>

    <div class="container mx-auto px-4 relative z-10 flex flex-col md:flex-row items-center justify-center gap-12 text-center md:text-left">
        <div class="md:w-1/2 max-w-lg">
            <h2 id="newsletter-heading" class="text-3xl font-titulos font-bold mb-3">Mantente informado</h2>
            <p class="text-gray-100">
                Suscríbete para recibir alertas de estado de pistas, eventos gastronómicos y nuevas rutas directamente en tu email.
            </p>
        </div>
        <div class="md:w-1/2 w-full max-w-md">
            <form class="flex flex-col gap-4" aria-label="Formulario de suscripción al newsletter">
                <div class="flex flex-col gap-2">
                    <label for="newsletter-email" class="text-sm font-medium text-white text-left">
                        Correo electrónico
                    </label>
                    <input
                        type="email"
                        id="newsletter-email"
                        name="email"
                        placeholder="ejemplo@correo.com"
                        required
                        aria-required="true"
                        aria-describedby="newsletter-privacy"
                        class="w-full px-6 py-4 rounded-lg bg-white text-negro-profundo placeholder-gray-500 border-2 border-white/30 focus:border-verde-claro focus:outline-none focus:ring-4 focus:ring-verde-claro/50 transition">
                </div>

                <button type="submit" class="w-full bg-transparent border-2 border-white text-white hover:bg-white hover:text-verde-bosque font-bold py-4 px-10 rounded-full transition-all flex items-center justify-center gap-2 uppercase tracking-wide">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                    </svg>
                    Suscribirme
                </button>
            </form>
            <p id="newsletter-privacy" class="text-sm text-white/90 mt-4 text-center">
                *Respetamos tu privacidad. Cero spam.
            </p>
        </div>
    </div>
</section>

<section id="otras-actividades" class="py-20 bg-white">
    <div class="container mx-auto px-4 text-center">
        <div class="container mx-auto px-4 text-center mb-12">
            <h2 class="text-4xl md:text-5xl font-titulos font-bold text-verde-bosque uppercase mb-2">
                Actividades de turismo rural
            </h2>
            <p class="text-gray-500 text-lg font-cuerpo max-w-2xl mx-auto">
                Descubre las actividades y experiencias en el entorno de Alto Campoo
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">

            <a href="/actividades" class="group relative rounded-xl overflow-hidden aspect-[3/2] cursor-pointer shadow-md focus:outline-none focus:ring-4 focus:ring-verde-claro" aria-label="Descubre la gastronomía de Alto Campoo">
                <img src="https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=600&h=800&fit=crop" alt="Plato de gastronomía local" class="w-full h-full object-cover transition duration-500 group-hover:scale-110" loading="lazy">
                <div class="absolute inset-0 bg-gradient-to-t from-negro-profundo/90 via-negro-profundo/50 to-transparent flex items-end justify-center pb-4">
                    <h3 class="text-white text-xl md:text-2xl font-titulos font-bold uppercase tracking-wide text-center max-w-[90%] leading-snug group-hover:text-verde-claro transition">Gastronomía</h3>
                </div>
            </a>

            <a href="/actividades" class="group relative rounded-xl overflow-hidden aspect-[3/2] cursor-pointer shadow-md focus:outline-none focus:ring-4 focus:ring-verde-claro" aria-label="Explora la cultura y patrimonio románico">
                <img src="https://images.unsplash.com/photo-1539037116277-4db20889f2d4?w=600&h=800&fit=crop" alt="Arquitectura románica" class="w-full h-full object-cover transition duration-500 group-hover:scale-110" loading="lazy">
                <div class="absolute inset-0 bg-gradient-to-t from-negro-profundo/90 via-negro-profundo/50 to-transparent flex items-end justify-center pb-4">
                    <h3 class="text-white text-xl md:text-2xl font-titulos font-bold uppercase tracking-wide text-center max-w-[90%] leading-snug group-hover:text-verde-claro transition">Cultura</h3>
                </div>
            </a>

            <a href="/actividades" class="group relative rounded-xl overflow-hidden aspect-[3/2] cursor-pointer shadow-md focus:outline-none focus:ring-4 focus:ring-verde-claro" aria-label="Visita el observatorio astronómico">
                <img src="https://images.unsplash.com/photo-1419242902214-272b3f66ee7a?w=600&h=800&fit=crop" alt="Cielo estrellado y observatorio" class="w-full h-full object-cover transition duration-500 group-hover:scale-110" loading="lazy">
                <div class="absolute inset-0 bg-gradient-to-t from-negro-profundo/90 via-negro-profundo/50 to-transparent flex items-end justify-center pb-4">
                    <h3 class="text-white text-xl md:text-2xl font-titulos font-bold uppercase tracking-wide text-center max-w-[90%] leading-snug group-hover:text-verde-claro transition">Observatorio</h3>
                </div>
            </a>

            <a href="/actividades" class="group relative rounded-xl overflow-hidden aspect-[3/2] cursor-pointer shadow-md focus:outline-none focus:ring-4 focus:ring-verde-claro" aria-label="Encuentra alojamientos rurales">
                <img src="https://images.unsplash.com/photo-1510798831971-661eb04b3739?w=600&h=800&fit=crop" alt="Casa rural con encanto" class="w-full h-full object-cover transition duration-500 group-hover:scale-110" loading="lazy">
                <div class="absolute inset-0 bg-gradient-to-t from-negro-profundo/90 via-negro-profundo/50 to-transparent flex items-end justify-center pb-4">
                    <h3 class="text-white text-xl md:text-2xl font-titulos font-bold uppercase tracking-wide text-center max-w-[90%] leading-snug group-hover:text-verde-claro transition">Alojamiento</h3>
                </div>
            </a>
        </div>
    </div>
</section>

@endsection

@push('scripts')
@vite(['resources/js/carrousel-rutas.js'])
@endpush