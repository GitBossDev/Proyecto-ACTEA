@extends('layouts.app')

@section('content')

<section id="otras-actividades" class="container mx-auto px-4 md:px-8 py-8">

    {{--
    ═══════════════════════════════════════════════════════════════════════════════
    SECCIÓN 1: HERO DE LA PÁGINA
    ═══════════════════════════════════════════════════════════════════════════════

    Descripción: Cabecera visual con imagen de fondo y título "Actividades de Turismo Rural".
    El texto está centrado y superpuesto sobre la imagen con sombra para legibilidad.

    CLASES PRINCIPALES:
        - container mx-auto px-4 md:px-8 py-8: Contenedor centrado con padding responsive.
        - relative w-full h-64: Bloque de altura fija para el hero.
        - absolute inset-0 flex ... justify-center items-center: Centra el texto sobre la imagen.
        - brightness-75: Oscurece ligeramente la imagen para que el texto blanco destaque.
    --}}
    <div class="relative w-full h-64 rounded-xl overflow-hidden mb-8 shadow-lg">
        <!-- Hero — Imagen principal de la página -->
        <img src="{{ asset('assets/img/heroactividades.jpg') }}" alt="Actividades Alto Campoo" class="w-full h-full object-cover brightness-75">
        <div class="absolute inset-0 flex flex-col justify-center items-center text-white">
            <!-- Hero — Título principal de la página -->
            <h1 class="font-titulos text-4xl md:text-5xl font-bold uppercase tracking-wider drop-shadow-md">
                Actividades de Turismo Rural
            </h1>
            <!-- Hero — Subtítulo / descripción breve -->
            <p class="mt-2 font-bold text-lg max-w-xl text-center">
                Descubre las actividades y experiencias en el entorno de Alto Campoo
            </p>
        </div>
    </div>


    {{--
    ═══════════════════════════════════════════════════════════════════════════════
    SECCIÓN 2: TARJETA DE ACTIVIDAD
    ═══════════════════════════════════════════════════════════════════════════════

    Descripción: Tarjeta desplegada dinamicamente.
    Muestra: imagen y título de la actividad

    IDs USADOS POR ACTIVITIES.JS:
        - actividades-container: Contenedor principal donde se inyectan las tarjetas.
    CLASES PRINCIPALES:
        - grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-10: Grid responsive para las tarjetas.
    --}}
    {{-- CONTENEDOR DINÁMICO (Donde el JS inyectará las tarjetas) --}}
    <div id="actividades-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="col-span-full text-center py-20 hidden" id="actividades-loading-placeholder">
            <div class="inline-block animate-spin rounded-full h-10 w-10 border-t-2 border-b-2 border-verde-bosque"></div>
        </div>
    </div>

    {{--
    ═══════════════════════════════════════════════════════════════════════════════
    SECCIÓN 3: PAGINACIÓN
    ═══════════════════════════════════════════════════════════════════════════════

    Descripción: Paginación dinámica para navegar entre páginas de noticias.
    Muestra: botones de paginación generados por news.js

    IDs USADOS POR NEWS.JS:
        - paginacion-container: Contenedor de los botones de paginación.
    CLASES PRINCIPALES:
        - flex justify-center gap-2 py-8 mb-8: Contenedor centrado con espacio entre botones.
    --}}
    {{-- PAGINACIÓN --}}
    <!-- Paginación — Contenedor donde JS inyecta los botones de paginación -->
    <div id="actividades-paginacion" class="flex justify-center gap-2 py-8 mb-8"></div>

</section>


{{--
═══════════════════════════════════════════════════════════════════════════════
SECCIÓN 4: TEMPLATE DE TARJETA
═══════════════════════════════════════════════════════════════════════════════

Descripción: Template de tarjeta desplegada dinamicamente.
Muestra: imagen y título de la actividad.

IDs USADOS POR ACTIVITIES.JS:
    - actividad-card-template: Template HTML de la tarjeta de actividad.
CLASES PRINCIPALES:
    - actividad-card: Contenedor principal de la tarjeta.
    - actividad-img: Imagen de la tarjeta.
    - actividad-title: Título de la tarjeta.
--}}
<template id="actividad-card-template">
    <article class="actividad-card group relative rounded-xl overflow-hidden cursor-pointer shadow-md focus:outline-none focus:ring-4 focus:ring-verde-claro">
        <div class="relative aspect-[4/5] overflow-hidden">
            <!-- actividad-img => Imagen de la tarjeta -->
            <img class="actividad-img w-full h-full object-cover transition duration-500 group-hover:scale-110 grayscale group-hover:grayscale-0" src="" alt="">
            <div class="absolute inset-0 bg-gradient-to-t from-negro-profundo/90 to-transparent flex items-end justify-center pb-8">
                <!-- actividad-title => Título tarjeta -->
                <h3 class="actividad-title text-white text-4xl font-titulos font-bold uppercase tracking-wider group-hover:text-verde-claro transition"></h3>
            </div>
        </div>
    </article>
</template>

@endsection

@push('scripts')
{{--
Carga del módulo de actividades.
--}}
@vite(['resources/js/activities/activities.js'])
@endpush