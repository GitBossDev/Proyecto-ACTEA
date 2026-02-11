@extends('layouts.app')

@section('content')

<section id="otras-actividades" class="container mx-auto px-4 md:px-8 py-8 pb-16">

    {{--
    ═══════════════════════════════════════════════════════════════════════════════
    SECCIÓN 1: HERO DE LA PÁGINA
    ═══════════════════════════════════════════════════════════════════════════════

    Descripción: Cabecera visual con imagen de fondo y título "Actividades de Turismo Rural".
    El texto está centrado y superpuesto sobre la imagen con sombra para legibilidad.

    CLASES PRINCIPALES:
        - container mx-auto px-4 md:px-8 py-8: Contenedor centrado con padding responsive.
        - relative w-full h-96: Bloque de altura fija para el hero.
        - absolute inset-0 flex ... justify-center items-center: Centra el texto sobre la imagen.
        - brightness-75: Oscurece ligeramente la imagen para que el texto blanco destaque.
    --}}
    <div class="relative w-full h-96 rounded-xl overflow-hidden mb-8 shadow-lg">
        <!-- Hero — Imagen principal de la página -->
        <img src="{{ asset('assets/img/heroactividades.jpg') }}" alt="Actividades Alto Campoo" class="w-full h-full object-cover brightness-75">
        <div class="absolute inset-0 flex flex-col justify-center items-center text-white px-4">
            <!-- Hero — Título principal de la página -->
            <h1 class="font-titulos text-4xl md:text-5xl font-bold uppercase tracking-wider drop-shadow-md text-center">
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
    SECCIÓN 2: BREADCRUMB DE NAVEGACIÓN
    ═══════════════════════════════════════════════════════════════════════════════

    Descripción: Breadcrumb que se muestra cuando se está viendo una categoría específica.
    Permite volver al listado de todas las categorías.
    --}}
    <div id="breadcrumb-container" class="mb-6 hidden">
        <button id="breadcrumb-back" 
                class="inline-flex items-center gap-2 text-verde-bosque hover:text-verde-cerceta font-bold transition-colors">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            <span>Volver a Categorías</span>
        </button>
        <h2 id="breadcrumb-title" class="mt-2 text-2xl md:text-3xl font-titulos font-bold text-negro-profundo uppercase tracking-wide"></h2>
    </div>


    {{--
    ═══════════════════════════════════════════════════════════════════════════════
    SECCIÓN 3: SUBCATEGORÍAS DE ACTIVIDADES
    ═══════════════════════════════════════════════════════════════════════════════

    Descripción: Vista principal que muestra las subcategorías de actividades.
    Las categorías se cargan dinámicamente desde la API.
    Cada subcategoría es una tarjeta clickable que llevará a las actividades específicas.
    --}}
    <div id="subcategorias-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <!-- Las categorías se cargarán dinámicamente desde la API -->
        <div class="col-span-full text-center py-20" id="subcategorias-loading">
            <div class="inline-block animate-spin rounded-full h-10 w-10 border-t-2 border-b-2 border-verde-bosque"></div>
            <p class="mt-4 text-gray-600">Cargando categorías...</p>
        </div>
    </div>

    {{--
    ═══════════════════════════════════════════════════════════════════════════════
    SECCIÓN 3: TARJETAS DE ACTIVIDADES
    ═══════════════════════════════════════════════════════════════════════════════

    Descripción: Contenedor de actividades que se muestra cuando se selecciona una subcategoría.
    IDs USADOS POR ACTIVITIES.JS:
        - actividades-container: Contenedor principal donde se inyectan las tarjetas de actividades.
    --}}
    <div id="actividades-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 hidden">
        <div class="col-span-full text-center py-20 hidden" id="actividades-loading-placeholder">
            <div class="inline-block animate-spin rounded-full h-10 w-10 border-t-2 border-b-2 border-verde-bosque"></div>
        </div>
    </div>


    {{--
    ═══════════════════════════════════════════════════════════════════════════════
    SECCIÓN 4: PAGINACIÓN
    ═══════════════════════════════════════════════════════════════════════════════

    Descripción: Paginación dinámica para navegar entre páginas de actividades.
    --}}
    <div id="actividades-paginacion" class="flex justify-center gap-2 py-8 mb-8"></div>



    {{-- Pequeña línea de crédito a Unsplash por las imágenes de stock --}}

    <!-- <div class="text-sm text-gray-500 mt-4 text-center">
        Imágenes de stock de <a href="https://unsplash.com/" target="_blank" class="text-verde-bosque hover:underline">Unsplash</a>
    </div>   -->



</section>


{{--
═══════════════════════════════════════════════════════════════════════════════
SECCIÓN 5: TEMPLATE DE TARJETA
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
        <div class="relative aspect-[3/2] overflow-hidden">
            <img class="actividad-img w-full h-full object-cover transition duration-500 group-hover:scale-110" src="" alt="">

            <div class="absolute inset-0 bg-gradient-to-t from-negro-profundo/90 via-negro-profundo/50 to-transparent flex items-end justify-center pb-4">

                <h3 class="actividad-title text-white text-xl md:text-2xl font-titulos font-bold uppercase tracking-wide text-center max-w-[90%] leading-snug group-hover:text-verde-claro transition"></h3>
            </div>
        </div>
    </article>
</template>

@endsection

{{--
Pasar la categoría inicial al JavaScript si existe
--}}
@if(isset($category))
<script>
    window.initialCategory = @json($category);
</script>
@endif

{{--
Carga del módulo de actividades.
--}}
@vite(['resources/js/activities/activities.js'])