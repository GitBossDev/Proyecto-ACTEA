{{--
╔══════════════════════════════════════════════════════════════════════════════╗
║                    PÁGINA: ÚLTIMAS NOVEDADES / NOTICIAS                      ║
║  Estructura dinámica preparada para inyección de datos vía news.js           ║
╚══════════════════════════════════════════════════════════════════════════════╝
--}}

@extends('layouts.app')

@section('content')

<section class="container mx-auto px-4 md:px-8 py-8">

    {{--
    ═══════════════════════════════════════════════════════════════════════════════
    SECCIÓN 1: HERO DE LA PÁGINA
    ═══════════════════════════════════════════════════════════════════════════════

    Descripción: Cabecera visual con imagen de fondo y título "Últimas Novedades".
    El texto está centrado y superpuesto sobre la imagen con sombra para legibilidad.

    CLASES PRINCIPALES:
        - container mx-auto px-4 md:px-8 py-8: Contenedor centrado con padding responsive.
        - relative w-full h-64: Bloque de altura fija para el hero.
        - absolute inset-0 flex ... justify-center items-center: Centra el texto sobre la imagen.
        - brightness-75: Oscurece ligeramente la imagen para que el texto blanco destaque.
    --}}
    <div class="relative w-full h-64 rounded-xl overflow-hidden mb-8 shadow-lg">
        <img src="{{ asset('assets/img/heronovedades.jpg') }}" alt="Novedades Alto Campoo" class="w-full h-full object-cover brightness-75">
        <div class="absolute inset-0 flex flex-col justify-center items-center text-white">
            <!-- Header (Hero) — Título principal (ver imagen: 'Título header') -->
            <h1 class="font-titulos text-4xl md:text-5xl font-bold uppercase tracking-wider drop-shadow-md">
                Últimas Novedades
            </h1>
            <!-- Header (Hero) — Subtítulo / descripción breve (ver imagen: 'Subtítulo header') -->
            <p class="mt-2 font-bold text-lg max-w-xl text-center">
                Mantente informado sobre las últimas noticias-container de Alto Campoo
            </p>
        </div>
    </div>
    </div>
    {{-- CONTENEDOR DINÁMICO (Aquí el JS inyectará las tarjetas) --}}
    <div id="noticias-container" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-10 py-8">
        <div class="col-span-full text-center py-20">
            <div class="inline-block animate-spin rounded-full h-10 w-10 border-t-2 border-b-2 border-verde-bosque"></div>
        </div>
    </div>

    {{-- PAGINACIÓN --}}
    <!-- Paginación — Contenedor donde JS inyecta los botones de paginación (ver imagen: 'paginación') -->
    <div id="paginacion-container" class="flex justify-center gap-2 py-8 mb-8"></div>

</section>

{{-- MODAL DE DETALLE --}}
<div id="noticia-modal" class="fixed inset-0 z-[9999] hidden overflow-y-auto" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-black/80 backdrop-blur-sm" id="modal-overlay"></div>

    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-4xl overflow-hidden border border-gray-100">
            {{-- Header del Modal --}}
            <div class="p-4 bg-white sticky top-0 z-10 flex justify-between items-center border-b border-gray-100">
                <button onclick="newsManager.closeModal()" class="flex items-center text-verde-bosque font-bold hover:translate-x-1 transition-transform uppercase text-sm">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    Volver al listado
                </button>
            </div>
            
            {{-- Contenido Dinámico del Modal --}}
            <div class="p-6 md:p-10">
                <!-- Modal — Fecha del detalle (id: fecha-texto) -->
                <div class="flex items-center text-gray-400 text-xs mb-4 font-bold uppercase italic">
                    <span id="fecha-texto"></span>
                </div>
                <!-- Modal — Título del detalle (id: modal-titulo) -->
                <h2 id="modal-titulo" class="font-titulos text-3xl font-black text-verde-bosque mb-6 uppercase tracking-tighter"></h2>
                
                <!-- Modal — Imagen destacada (id: modal-imagen) -->
                <img id="modal-imagen" src="" alt="" class="w-full h-auto rounded-xl mb-8 shadow-md">
                
                <!-- Modal — Contenido HTML (id: modal-contenido). Inserción de HTML dinámico (sanitizar con DOMPurify si procede) -->
                <div id="modal-contenido" class="prose max-w-none text-gray-600 font-body leading-relaxed mb-8">
                    </div>

                <!-- Modal — Sección Documentos Adjuntos (id: modal-pdf-container / #pdf-link-wrapper) -->
                <div id="modal-pdf-container" class="hidden border-t pt-8">
                    <h4 class="text-sm font-bold text-gray-400 uppercase mb-4 tracking-widest text-center">Documentos Adjuntos</h4>
                    <div id="pdf-link-wrapper" class="max-w-md mx-auto"></div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- TEMPLATE PARA LAS TARJETAS --}}
<!-- Template (Tarjeta de Noticia) — mapea a la 'Tarjeta' en la imagen: -->
<!--  - .card-img => Imagen de la tarjeta -->
<!--  - .card-category => Chip categoría/autoria -->
<!--  - .card-date span => Fecha -->
<!--  - .card-title => Título tarjeta -->
<!--  - .card-excerpt => Extracto / subtítulo -->
<template id="news-card-template">
    <article class="card-element group bg-white rounded-xl shadow-lg overflow-hidden transition-all duration-300 hover:-translate-y-2 hover:shadow-2xl cursor-pointer flex flex-col h-full border border-gray-100">
        <div class="relative aspect-video overflow-hidden">
            <img class="card-img w-full h-full object-cover transition-transform duration-700 group-hover:scale-110" src="" alt="">
            <div class="card-category absolute top-4 left-4 bg-verde-bosque text-white text-[10px] font-bold px-3 py-1.5 rounded uppercase tracking-widest z-10 shadow-md"></div>
        </div>
        
        <div class="p-8 flex flex-col flex-grow">
            <div class="card-date flex items-center text-gray-400 text-xs mb-4 uppercase tracking-tighter font-bold italic">
                <svg class="w-3 h-3 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" stroke-width="2"/></svg>
                <span></span>
            </div>
            <h3 class="card-title font-titulos text-2xl font-black text-verde-bosque mb-4 leading-tight group-hover:text-verde-claro transition-colors duration-300 tracking-tighter"></h3>
            <p class="card-excerpt text-gray-500 text-base leading-relaxed mb-6 line-clamp-3 font-body"></p>
        </div>
    </article>
</template>

@endsection

@push('scripts')
    @vite(['resources/js/news/news.js'])
@endpush