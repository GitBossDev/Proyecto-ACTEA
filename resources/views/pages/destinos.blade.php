{{--
╔══════════════════════════════════════════════════════════════════════════════╗
║                    PÁGINA: DESTINOS (PUNTOS DE INTERÉS)                       ║
║  Listado paginado de puntos de interés. Los datos se cargan por JavaScript  ║
║  desde GET /api/points-of-interest (destinos.js). 9 destinos por página.     ║
║  Cada tarjeta enlaza a /destinos/{slug} para ver el detalle del destino.    ║
╚══════════════════════════════════════════════════════════════════════════════╝
--}}

@extends('layouts.app')

@section('content')

<section class="container mx-auto px-4 md:px-8 py-8">

    {{--
    ═══════════════════════════════════════════════════════════════════════════════
    SECCIÓN 1: HERO DE LA PÁGINA
    ═══════════════════════════════════════════════════════════════════════════════

    Descripción: Cabecera visual con imagen de fondo y título "Destinos".
    El texto está centrado y superpuesto sobre la imagen con sombra para legibilidad.

    CLASES PRINCIPALES:
        - relative w-full h-96: Bloque de altura fija para el hero.
        - absolute inset-0 flex ... justify-center items-center: Centra el texto.
        - brightness-75: Oscurece ligeramente la imagen para que el texto blanco destaque.
    --}}
    <div class="relative w-full h-96 rounded-xl overflow-hidden mb-8 shadow-lg">
        <img src="{{ asset('assets/img/heronovedades.jpg') }}" alt="Destinos Alto Campoo" class="w-full h-full object-cover brightness-75">
        <div class="absolute inset-0 flex flex-col justify-center items-center text-white">
            <h1 class="font-titulos text-4xl md:text-5xl font-bold uppercase tracking-wider drop-shadow-md">
                Destinos
            </h1>
            <p class="mt-2 font-bold text-lg max-w-xl text-center">
                Descubre los puntos de interés de Alto Campoo
            </p>
        </div>
    </div>

    {{--
    ═══════════════════════════════════════════════════════════════════════════════
    SECCIÓN 2: CONTENEDOR DE TARJETAS DE DESTINOS
    ═══════════════════════════════════════════════════════════════════════════════

    Descripción: Grid donde destinos.js inyecta las tarjetas de puntos de interés.
    Muestra un spinner hasta que la API responde; luego se pintan las tarjetas o un mensaje de error/vacío.

    IDs USADOS POR DESTINOS.JS:
        - destinos-container: Contenedor principal donde se inyectan las tarjetas.

    CLASES PRINCIPALES:
        - grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3: Grid responsive (igual que novedades).
    --}}
    <div id="destinos-container" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-10 mt-6 md:mt-8 px-4 md:px-10">
        <div class="col-span-full text-center py-20">
            <div class="inline-block animate-spin rounded-full h-10 w-10 border-t-2 border-b-2 border-verde-bosque"></div>
        </div>
    </div>

    {{--
    ═══════════════════════════════════════════════════════════════════════════════
    SECCIÓN 3: PAGINACIÓN
    ═══════════════════════════════════════════════════════════════════════════════

    Descripción: Botones de paginación generados por destinos.js (Anterior / Siguiente
    o números de página según lo que devuelva la API).

    IDs USADOS POR DESTINOS.JS:
        - destinos-paginacion: Contenedor de los botones de paginación.
    --}}
    <div id="destinos-paginacion" class="flex justify-center gap-2 py-8 mb-8"></div>

</section>

{{--
═══════════════════════════════════════════════════════════════════════════════
SECCIÓN 4: TEMPLATE DE TARJETA DE DESTINO
═══════════════════════════════════════════════════════════════════════════════

Descripción: Plantilla que destinos.js clona para cada punto de interés.
Muestra: imagen, nombre, descripción recortada y botón "Ver detalle" que enlaza
a /destinos/{slug}.

IDs USADOS POR DESTINOS.JS:
    - destino-card-template: Template (elemento <template>) de la tarjeta.
CLASES que el JS usa para rellenar:
    - .destino-img: Imagen del destino.
    - .destino-title: Nombre del punto de interés.
    - .destino-description: Descripción breve.
    - .destino-link: Enlace al detalle (href se asigna al slug).
--}}
<template id="destino-card-template">
    <article class="destino-card group bg-white rounded-xl shadow-lg overflow-hidden transition-all duration-300 hover:-translate-y-2 hover:shadow-2xl cursor-pointer flex flex-col h-full">
        <div class="relative aspect-video overflow-hidden">
            <img class="destino-img w-full h-full object-cover transition-transform duration-700 group-hover:scale-110" src="" alt="">
        </div>
        <div class="p-6 flex flex-col flex-grow">
            <h3 class="destino-title font-titulos text-2xl font-bold text-gray-800 mb-3 line-clamp-2 group-hover:text-verde-bosque transition-colors"></h3>
            <div class="relative overflow-hidden max-h-20 md:max-h-24 mb-6">
                <p class="destino-description text-negro-profundo text-base text-justify leading-relaxed"></p>
                <div class="absolute inset-x-0 bottom-0 h-10 bg-gradient-to-t from-white/90 to-transparent pointer-events-none"></div>
            </div>
            <div class="mt-auto">
                <a href="#" class="destino-link block w-full text-center bg-verde-bosque text-white font-bold py-3 px-6 rounded-full uppercase tracking-wide text-xs md:text-sm transition-all duration-300 shadow-md hover:shadow-lg border-2 border-verde-bosque hover:bg-white hover:text-verde-bosque">
                    Ver detalle
                </a>
            </div>
        </div>
    </article>
</template>

@endsection

{{--
Carga del módulo de listado de destinos (paginación y tarjetas desde la API).
--}}
@push('scripts')
@vite(['resources/js/destinos/destinos.js'])
@endpush
