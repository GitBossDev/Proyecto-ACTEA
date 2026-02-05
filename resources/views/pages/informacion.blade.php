{{--
╔══════════════════════════════════════════════════════════════════════════════╗
║                        PÁGINA: INFORMACIÓN / FAQ                             ║
║  Estructura dinámica preparada para inyección de datos vía faq.js            ║
╚══════════════════════════════════════════════════════════════════════════════╝
--}}

@extends('layouts.app')

@section('content')

<section class="container mx-auto px-4 md:px-8 py-8">

    {{--
    ═══════════════════════════════════════════════════════════════════════════════
    SECCIÓN 1: HERO DE LA PÁGINA
    ═══════════════════════════════════════════════════════════════════════════════

    Descripción: Cabecera visual con imagen de fondo y título "Preguntas Frecuentes".
    El texto está centrado y superpuesto sobre la imagen con sombra para legibilidad.

    CLASES PRINCIPALES:
        - container mx-auto px-4 md:px-8 py-8: Contenedor centrado con padding responsive.
        - relative w-full h-64: Bloque de altura fija para el hero.
        - absolute inset-0 flex ... justify-center items-center: Centra el texto sobre la imagen.
        - brightness-75: Oscurece ligeramente la imagen para que el texto blanco destaque.
    --}}
    <div class="relative w-full h-64 rounded-xl overflow-hidden mb-8 shadow-lg">
        <!-- Hero — Imagen principal de la página -->
        <img src="{{ asset('assets/img/herofaq.jpg') }}" alt="Preguntas Frecuentes - Alto Campoo" class="w-full h-full object-cover brightness-75">
        <div class="absolute inset-0 flex flex-col justify-center items-center text-white">
            <!-- Hero — Título principal de la página -->
            <h1 class="font-titulos text-4xl md:text-5xl font-bold uppercase tracking-wider drop-shadow-md">
                Preguntas Frecuentes
            </h1>
            <!-- Hero — Subtítulo / descripción breve -->
            <p class="mt-2 font-bold text-lg max-w-xl text-center">
                Resolvemos tus dudas sobre las rutas, servicios y actividades en Alto Campoo
            </p>
        </div>
    </div>


    {{--
    ═══════════════════════════════════════════════════════════════════════════════
    SECCIÓN 2: CATEGORÍAS DE FAQ
    ═══════════════════════════════════════════════════════════════════════════════

    Descripción: Contenedor con desplegables divididos por categorías.
    Cada categoría tiene su propio título y lista de preguntas-respuestas.

    IDs USADOS POR FAQ.JS:
        - faq-categories-container: Contenedor principal donde se inyectan las categorías.
    CLASES PRINCIPALES:
        - space-y-8: Espaciado vertical entre categorías.
    --}}
    {{-- CONTENEDOR DINÁMICO (Donde el JS inyectará las categorías de FAQ) --}}
    <div id="faq-categories-container" class="space-y-8">
        <div class="col-span-full text-center py-20">
            <div class="inline-block animate-spin rounded-full h-10 w-10 border-t-2 border-b-2 border-verde-bosque"></div>
        </div>
    </div>

</section>


{{--
═══════════════════════════════════════════════════════════════════════════════
SECCIÓN 3: TEMPLATE DE CATEGORÍA
═══════════════════════════════════════════════════════════════════════════════

Descripción: Template para cada categoría de FAQ.
Muestra: título de categoría y lista de preguntas-respuestas.

IDs USADOS POR FAQ.JS:
    - faq-category-template: Template de la categoría.
CLASES PRINCIPALES:
    - faq-category: Contenedor principal de la categoría.
    - faq-category-title: Título de la categoría.
    - faq-list: Lista de elementos FAQ.
--}}
<template id="faq-category-template">
    <div class="faq-category">
        <!-- faq-category-title => Título de la categoría -->
        <h3 class="faq-category-title text-3xl font-titulos font-bold text-verde-bosque mb-6 pb-4 border-b-2 border-verde-bosque"></h3>
        
        {{-- LISTA DE FAQ --}}
        <div class="faq-list space-y-4"></div>
    </div>
</template>


{{--
═══════════════════════════════════════════════════════════════════════════════
SECCIÓN 4: TEMPLATE DE ELEMENTO FAQ (PREGUNTA-RESPUESTA)
═══════════════════════════════════════════════════════════════════════════════

Descripción: Template para cada pregunta-respuesta expandible.
Muestra: pregunta con icono de expansión y respuesta oculta.

IDs USADOS POR FAQ.JS:
    - faq-item-template: Template del elemento FAQ.
CLASES PRINCIPALES:
    - faq-item: Contenedor principal del FAQ.
    - faq-question: Botón pregunta expandible.
    - faq-answer: Respuesta oculta que se expande.
    - faq-icon: Icono de expansión.
--}}
<template id="faq-item-template">
    <article class="faq-item bg-white rounded-lg shadow-md overflow-hidden transition-all duration-300 hover:shadow-lg">
        <!-- faq-question => Botón pregunta -->
        <button class="faq-question w-full flex justify-between items-center px-6 py-4 bg-verde-bosque hover:bg-verde-claro hover:text-verde-bosque text-white font-bold font-text text-base md:text-lg text-left transition-colors duration-200" aria-expanded="false">
            <span class="faq-question-text flex-1 pr-4"></span>
            <!-- faq-icon => Icono de expansión -->
            <svg class="faq-icon w-6 h-6 flex-shrink-0 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
            </svg>
        </button>

        <!-- faq-answer => Respuesta expandible -->
        <div class="faq-answer max-h-0 overflow-hidden transition-all duration-300">
            <div class="px-6 py-4 bg-blanco-nieve border-t border-gray-200">
                <p class="faq-answer-text text-negro-profundo text-base leading-relaxed"></p>
            </div>
        </div>
    </article>
</template>

</section>

@endsection

{{--
Carga del módulo de FAQ.
--}}
@vite(['resources/js/faq/faq.js'])
