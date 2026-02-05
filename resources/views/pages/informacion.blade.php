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

<section class="max-w-3xl mx-auto px-4 py-12">
    <div class="bg-white rounded-3xl shadow-xl border border-gray-100 p-8 md:p-12">
        
        <h2 class="text-3xl md:text-4xl font-bold text-verde-bosque mb-8 text-center">
            Envíanos un mensaje
        </h2>

        <form action="#" method="post" class="space-y-6">
            {{-- Token de seguridad de Laravel (recomendado si usas Blade) --}}
            @csrf

            {{-- Grid para Nombre y Teléfono en pantallas grandes --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Nombre --}}
                <div class="flex flex-col gap-2">
                    <label for="nombre" class="text-sm font-bold text-gray-700 ml-1">
                        Nombre completo <span class="text-red-500">*</span>
                    </label>
                    <input 
                        type="text" 
                        id="nombre" 
                        name="nombre" 
                        required
                        class="w-full px-5 py-3 rounded-xl bg-gray-50 border border-gray-200 text-gray-800 focus:outline-none focus:bg-white focus:border-verde-bosque focus:ring-2 focus:ring-verde-bosque/20 transition-all duration-300"
                        placeholder="Tu nombre aquí"
                    >
                </div>

                {{-- Teléfono --}}
                <div class="flex flex-col gap-2">
                    <label for="telefono" class="text-sm font-bold text-gray-700 ml-1">
                        Teléfono <span class="text-red-500">*</span>
                    </label>
                    <input 
                        type="tel" 
                        id="telefono" 
                        name="telefono" 
                        required
                        class="w-full px-5 py-3 rounded-xl bg-gray-50 border border-gray-200 text-gray-800 focus:outline-none focus:bg-white focus:border-verde-bosque focus:ring-2 focus:ring-verde-bosque/20 transition-all duration-300"
                        placeholder="+34 600 000 000"
                    >
                </div>
            </div>

            {{-- Email --}}
            <div class="flex flex-col gap-2">
                <label for="email" class="text-sm font-bold text-gray-700 ml-1">
                    Correo electrónico <span class="text-red-500">*</span>
                </label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    required
                    class="w-full px-5 py-3 rounded-xl bg-gray-50 border border-gray-200 text-gray-800 focus:outline-none focus:bg-white focus:border-verde-bosque focus:ring-2 focus:ring-verde-bosque/20 transition-all duration-300"
                    placeholder="ejemplo@correo.com"
                >
            </div>

            {{-- Mensaje --}}
            <div class="flex flex-col gap-2">
                <label for="mensaje" class="text-sm font-bold text-gray-700 ml-1">
                    Mensaje <span class="text-red-500">*</span>
                </label>
                <textarea 
                    id="mensaje" 
                    name="mensaje" 
                    rows="5" 
                    required
                    class="w-full px-5 py-3 rounded-xl bg-gray-50 border border-gray-200 text-gray-800 focus:outline-none focus:bg-white focus:border-verde-bosque focus:ring-2 focus:ring-verde-bosque/20 transition-all duration-300 resize-none"
                    placeholder="Escribe tu consulta aquí..."
                ></textarea>
            </div>

            {{-- Checkbox Política --}}
            <div class="flex items-start gap-3 mt-4">
                <div class="flex items-center h-5">
                    <input 
                        type="checkbox" 
                        id="politica" 
                        name="politica" 
                        required
                        class="w-5 h-5 border-gray-300 rounded text-verde-bosque focus:ring-verde-bosque/20 cursor-pointer accent-verde-bosque"
                    >
                </div>
                <label for="politica" class="text-sm text-gray-600 cursor-pointer select-none">
                    He leído y acepto la <a href="politica-privacidad.html" class="text-verde-bosque font-bold hover:underline">política de privacidad</a> *
                </label>
            </div>

            {{-- Botón de Enviar (Estilo Píldora idéntico al anterior) --}}
            <div class="pt-4">
                <button onclick="alert('Formulario enviado correctamente');"
                    type="reset" 
                    class="w-full md:w-auto bg-verde-bosque text-white hover:bg-white hover:text-verde-bosque font-bold py-4 px-10 rounded-full transition-all transform hover:scale-[1.02] shadow-lg flex items-center justify-center gap-2 uppercase tracking-wide border-2 border-verde-bosque text-sm md:text-base"
                >
                    Enviar Mensaje
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </button>
            </div>
        </form>
    </div>
</section>


@endsection

{{--
Carga del módulo de FAQ.
--}}
@vite(['resources/js/faq/faq.js'])
