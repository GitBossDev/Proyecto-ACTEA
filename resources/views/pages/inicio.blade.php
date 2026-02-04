@extends('layouts.app')

@section('content')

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
               class="bg-verde-bosque text-white hover:bg-verde-claro hover:text-verde-bosque font-bold py-4 px-10 rounded-full transition-all transform hover:scale-105 shadow-xl flex items-center justify-center gap-2 uppercase tracking-wide border-2 border-verde-bosque hover:border-verde-claro">
                Explorar Rutas
            </a>

            <a href="#otras-actividades" 
               class="bg-transparent border-2 border-white text-white hover:bg-white hover:text-verde-bosque font-bold py-4 px-10 rounded-full transition-all flex items-center justify-center gap-2 uppercase tracking-wide">
                Otras Actividades
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path></svg>
            </a>
        </div>
    </div>
    
    <div class="absolute bottom-10 left-1/2 transform -translate-x-1/2 animate-bounce text-white">
        <svg class="w-8 h-8 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path></svg>
    </div>
</section>

<section id="seccion-tiempo" class="py-12 bg-white border-b border-gray-100">
    <div class="container mx-auto px-4">
        <div class="max-w-4xl mx-auto bg-gris-claro rounded-2xl p-8 flex flex-col md:flex-row items-center justify-around shadow-inner gap-6">
            <div class="text-center md:text-left">
                <h3 class="text-verde-bosque font-titulos font-bold text-2xl uppercase">Tiempo Actual</h3>
                <span class="text-gray-500 font-medium flex items-center justify-center md:justify-start gap-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    Alto Campoo, 1650m
                </span>
            </div>
            <div class="flex items-center gap-6">
                <div class="flex flex-col items-center">
                    <span id="dato-temperatura" class="text-5xl font-bold text-negro-profundo">--°C</span>
                    <span id="texto-condicion" class="text-sm text-gray-500">Cargando...</span>
                </div>
                <div class="h-12 w-px bg-gray-300"></div>
                <div class="text-sm text-gray-500 space-y-1">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.384-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 2.132-1.414 1.414l-4.828-4.828a2 2 0 01-1.414-1.414V4.5L15.118 3.5a1 1 0 011.664.118l1.664 2.118z"></path></svg>
                        <span>Viento: -- km/h</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                        <span>Nieve: 0 cm</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="carrusel-rutas" class="py-20 bg-white relative">
    
    <div class="container mx-auto px-4 text-center mb-12">
        <h2 class="text-4xl md:text-5xl font-titulos font-bold text-verde-bosque uppercase mb-2">
            Rutas Destacadas
        </h2>
        <p class="text-gray-500 text-lg font-medium max-w-2xl mx-auto">
            Nuestra selección de senderos para esta temporada
        </p>
    </div>

    <div class="container mx-auto relative max-w-7xl px-0 md:px-16 group">
        
        <button id="btn-prev" 
                class="absolute left-0 top-1/2 -translate-y-1/2 z-20 
                       hidden md:flex items-center justify-center
                       w-12 h-[90%] max-h-[420px]
                       bg-white text-verde-bosque shadow-md hover:shadow-xl
                       border border-gray-100
                       transition-all duration-300 ease-out
                       opacity-0 group-hover:opacity-100 disabled:opacity-0
                       hover:bg-verde-bosque hover:text-white
                       focus:outline-none" 
                aria-label="Ruta anterior">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
        </button>

        <div id="carousel-track" class="flex gap-6 overflow-x-auto snap-x snap-mandatory scroll-smooth py-8 px-4 scrollbar-hide">
            
            @foreach($rutasDestacadas as $ruta)
                <div class="snap-center shrink-0 w-[300px] md:w-[350px]">
                    <x-cartaRuta :ruta="$ruta" />
                </div>
            @endforeach

        </div>

        <button id="btn-next" 
                class="absolute right-0 top-1/2 -translate-y-1/2 z-20 
                       hidden md:flex items-center justify-center
                       w-12 h-[90%] max-h-[420px]
                       bg-white text-verde-bosque shadow-md hover:shadow-xl
                       border border-gray-100
                       transition-all duration-300 ease-out
                       opacity-0 group-hover:opacity-100 disabled:opacity-0
                       hover:bg-verde-bosque hover:text-white
                       focus:outline-none" 
                aria-label="Ruta siguiente">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
        </button>

    </div>
</section>

<section id="novedades" class="py-20 bg-gris-claro">
    <div class="container mx-auto px-4">
        <div class="text-center mb-12">
            <span class="text-verde-bosque font-bold uppercase tracking-widest text-sm">Actualidad</span>
            <h2 class="text-4xl font-titulos font-bold text-verde-bosque uppercase mt-2">
                Últimas <span class="text-verde-claro">Novedades</span>
            </h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            @if(isset($noticias[0]))
            <article class="md:col-span-2 group relative h-[450px] rounded-2xl overflow-hidden shadow-lg cursor-pointer">
                <img src="{{ $noticias[0]['img'] ? asset($noticias[0]['img']) : 'https://placehold.co/800x600/004441/FFF?text=Actea+News' }}" class="w-full h-full object-cover transition duration-700 group-hover:scale-110">
                <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/20 to-transparent p-8 flex flex-col justify-end">
                    <span class="bg-verde-claro text-verde-bosque text-xs font-bold px-3 py-1 rounded w-fit mb-3">{{ $noticias[0]['fecha'] }}</span>
                    <h3 class="text-white text-3xl font-bold mb-3 group-hover:text-verde-claro transition">{{ $noticias[0]['titulo'] }}</h3>
                    <p class="text-gray-300 line-clamp-2">{{ $noticias[0]['extracto'] }}</p>
                </div>
            </article>
            @endif

            <div class="flex flex-col gap-6">
                @foreach(array_slice($noticias, 1) as $noticia)
                <article class="flex-1 bg-white rounded-2xl overflow-hidden shadow-sm hover:shadow-md transition flex flex-col border border-gray-100 group">
                    <div class="h-32 overflow-hidden relative">
                         <img src="{{ $noticia['img'] ? asset($noticia['img']) : 'https://placehold.co/400x300/e5e7eb/1f1f1f?text=Noticia' }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                    </div>
                    <div class="p-5 flex flex-col justify-between flex-grow">
                        <div>
                            <span class="text-xs font-bold text-gray-400 uppercase">{{ $noticia['fecha'] }}</span>
                            <h4 class="text-lg font-bold text-verde-bosque mt-1 leading-tight group-hover:text-verde-claro transition">{{ $noticia['titulo'] }}</h4>
                        </div>
                    </div>
                </article>
                @endforeach
            </div>
        </div>
    </div>
</section>

<section id="newsletter" class="py-20 bg-verde-bosque text-white relative overflow-hidden" aria-labelledby="newsletter-heading">
    <svg class="absolute top-0 left-0 w-full h-full text-white opacity-5" fill="currentColor" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true"><path d="M0 100 C 20 0 50 0 100 100 Z"></path></svg>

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
                
                <button type="submit" class="w-full bg-verde-bosque text-white hover:bg-verde-claro hover:text-verde-bosque font-bold py-4 px-10 rounded-full transition-all transform hover:scale-105 shadow-xl flex items-center justify-center gap-2 uppercase tracking-wide border-2 border-verde-claro hover:border-verde-claro">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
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
        <h2 class="text-4xl font-titulos font-bold text-verde-bosque uppercase mb-12">
            Más que montaña
        </h2>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            
            <a href="#" class="group relative rounded-xl overflow-hidden aspect-[4/5] cursor-pointer shadow-md focus:outline-none focus:ring-4 focus:ring-verde-claro" aria-label="Descubre la gastronomía de Alto Campoo">
                <img src="https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=600&h=800&fit=crop" alt="Plato de gastronomía local" class="w-full h-full object-cover transition duration-500 group-hover:scale-110 grayscale group-hover:grayscale-0" loading="lazy">
                <div class="absolute inset-0 bg-gradient-to-t from-negro-profundo/90 to-transparent flex items-end justify-center pb-8">
                    <h3 class="text-white text-xl font-bold uppercase tracking-wider group-hover:text-verde-claro transition">Gastronomía</h3>
                </div>
            </a>

            <a href="#" class="group relative rounded-xl overflow-hidden aspect-[4/5] cursor-pointer shadow-md focus:outline-none focus:ring-4 focus:ring-verde-claro" aria-label="Explora la cultura y patrimonio románico">
                <img src="https://images.unsplash.com/photo-1539037116277-4db20889f2d4?w=600&h=800&fit=crop" alt="Arquitectura románica" class="w-full h-full object-cover transition duration-500 group-hover:scale-110 grayscale group-hover:grayscale-0" loading="lazy">
                <div class="absolute inset-0 bg-gradient-to-t from-negro-profundo/90 to-transparent flex items-end justify-center pb-8">
                    <h3 class="text-white text-xl font-bold uppercase tracking-wider group-hover:text-verde-claro transition">Cultura</h3>
                </div>
            </a>

            <a href="#" class="group relative rounded-xl overflow-hidden aspect-[4/5] cursor-pointer shadow-md focus:outline-none focus:ring-4 focus:ring-verde-claro" aria-label="Visita el observatorio astronómico">
                <img src="https://images.unsplash.com/photo-1419242902214-272b3f66ee7a?w=600&h=800&fit=crop" alt="Cielo estrellado y observatorio" class="w-full h-full object-cover transition duration-500 group-hover:scale-110 grayscale group-hover:grayscale-0" loading="lazy">
                <div class="absolute inset-0 bg-gradient-to-t from-negro-profundo/90 to-transparent flex items-end justify-center pb-8">
                    <h3 class="text-white text-xl font-bold uppercase tracking-wider group-hover:text-verde-claro transition">Observatorio</h3>
                </div>
            </a>

            <a href="#" class="group relative rounded-xl overflow-hidden aspect-[4/5] cursor-pointer shadow-md focus:outline-none focus:ring-4 focus:ring-verde-claro" aria-label="Encuentra alojamientos rurales">
                <img src="https://images.unsplash.com/photo-1510798831971-661eb04b3739?w=600&h=800&fit=crop" alt="Casa rural con encanto" class="w-full h-full object-cover transition duration-500 group-hover:scale-110 grayscale group-hover:grayscale-0" loading="lazy">
                <div class="absolute inset-0 bg-gradient-to-t from-negro-profundo/90 to-transparent flex items-end justify-center pb-8">
                    <h3 class="text-white text-xl font-bold uppercase tracking-wider group-hover:text-verde-claro transition">Alojamiento</h3>
                </div>
            </a>
        </div>
    </div>
</section>

@endsection

@push('styles')
<style>
    /* Ocultar scrollbar pero mantener funcionalidad */
    .scrollbar-hide {
        -ms-overflow-style: none;  /* IE and Edge */
        scrollbar-width: none;  /* Firefox */
    }
    .scrollbar-hide::-webkit-scrollbar {
        display: none;  /* Chrome, Safari, Opera */
    }

    /* Animaciones personalizadas */
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .animate-fade-in-up {
        animation: fadeInUp 1s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        opacity: 0;
    }
    .delay-100 { animation-delay: 0.15s; }
    .delay-200 { animation-delay: 0.3s; }
    .delay-300 { animation-delay: 0.45s; }
</style>
@endpush