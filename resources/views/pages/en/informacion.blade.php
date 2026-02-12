{{-- EN: Information / FAQ page. Data from API with lang=en via faq.js (uses document.documentElement.lang). --}}
@extends('layouts.app')

@section('content')

<section class="container mx-auto px-4 md:px-8 py-8 pb-16">

    <div class="relative w-full h-96 rounded-xl overflow-hidden mb-8 shadow-lg">
        <img src="{{ asset('assets/img/heronovedades.jpg') }}" alt="Alto Campoo Information" class="w-full h-full object-cover brightness-75">
        <div class="absolute inset-0 flex flex-col justify-center items-center text-white">
            <h1 class="font-titulos text-4xl md:text-5xl font-bold uppercase tracking-wider drop-shadow-md">
                Frequently Asked Questions
            </h1>
            <p class="mt-2 font-bold text-lg max-w-xl text-center">
                We answer your questions about trails, services and activities in Alto Campoo
            </p>
        </div>
    </div>

    <div id="faq-categories-container" class="space-y-8">
        <div class="col-span-full text-center py-20">
            <div class="inline-block animate-spin rounded-full h-10 w-10 border-t-2 border-b-2 border-verde-bosque"></div>
        </div>
    </div>

</section>

<template id="faq-category-template">
    <div class="faq-category">
        <h3 class="faq-category-title text-3xl font-titulos font-bold text-verde-bosque mb-6 pb-4 border-b-2 border-verde-bosque"></h3>
        <div class="faq-list space-y-4"></div>
    </div>
</template>

<template id="faq-item-template">
    <article class="faq-item bg-white rounded-lg shadow-md overflow-hidden transition-all duration-300 hover:shadow-lg">
        <button class="faq-question w-full flex justify-between items-center px-6 py-4 bg-verde-bosque hover:bg-white hover:text-verde-bosque text-white font-bold font-text text-base md:text-lg text-left transition-colors duration-200" aria-expanded="false">
            <span class="faq-question-text flex-1 pr-4"></span>
            <svg class="faq-icon w-6 h-6 flex-shrink-0 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
            </svg>
        </button>
        <div class="faq-answer max-h-0 overflow-hidden transition-all duration-300">
            <div class="px-6 py-4 bg-blanco-nieve border-t border-gray-200">
                <p class="faq-answer-text text-negro-profundo text-base leading-relaxed"></p>
            </div>
        </div>
    </article>
</template>

<section id="contacto" class="max-w-3xl mx-auto px-4 py-12">
    <div class="bg-white rounded-3xl shadow-xl border border-gray-100 p-8 md:p-12">

        <h2 class="text-3xl md:text-5xl font-bold font-titulos text-verde-bosque mb-8 text-center">
            Send us a message
        </h2>

        <form action="#" method="post" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="flex flex-col gap-2">
                    <label for="nombre" class="text-sm font-bold text-gray-700 ml-1">Full name <span class="text-red-500">*</span></label>
                    <input type="text" id="nombre" name="nombre" required
                        class="w-full px-5 py-3 rounded-xl bg-gray-50 border border-gray-200 text-gray-800 focus:outline-none focus:bg-white focus:border-verde-bosque focus:ring-2 focus:ring-verde-bosque/20 transition-all duration-300"
                        placeholder="Your name">
                </div>
                <div class="flex flex-col gap-2">
                    <label for="telefono" class="text-sm font-bold text-gray-700 ml-1">Phone</label>
                    <input type="tel" id="telefono" name="telefono"
                        class="w-full px-5 py-3 rounded-xl bg-gray-50 border border-gray-200 text-gray-800 focus:outline-none focus:bg-white focus:border-verde-bosque focus:ring-2 focus:ring-verde-bosque/20 transition-all duration-300"
                        placeholder="+34 600 000 000">
                </div>
            </div>

            <div class="flex flex-col gap-2">
                <label for="email" class="text-sm font-bold text-gray-700 ml-1">Email <span class="text-red-500">*</span></label>
                <input type="email" id="email" name="email" required
                    class="w-full px-5 py-3 rounded-xl bg-gray-50 border border-gray-200 text-gray-800 focus:outline-none focus:bg-white focus:border-verde-bosque focus:ring-2 focus:ring-verde-bosque/20 transition-all duration-300"
                    placeholder="example@email.com">
            </div>

            <div class="flex flex-col gap-2">
                <label for="mensaje" class="text-sm font-bold text-gray-700 ml-1">Message <span class="text-red-500">*</span></label>
                <textarea id="mensaje" name="mensaje" rows="5" required
                    class="w-full px-5 py-3 rounded-xl bg-gray-50 border border-gray-200 text-gray-800 focus:outline-none focus:bg-white focus:border-verde-bosque focus:ring-2 focus:ring-verde-bosque/20 transition-all duration-300 resize-none"
                    placeholder="Write your query here..."></textarea>
            </div>

            <div class="flex items-start gap-3 mt-4">
                <div class="flex items-center h-5">
                    <input type="checkbox" id="politica" name="politica" required
                        class="w-5 h-5 border-gray-300 rounded text-verde-bosque focus:ring-verde-bosque/20 cursor-pointer accent-verde-bosque">
                </div>
                <label for="politica" class="text-sm text-gray-600 cursor-pointer select-none">
                    I have read and accept the <a href="https://cantur.com/politica-de-privacidad/" class="text-verde-bosque font-bold hover:underline">privacy policy</a> *
                </label>
            </div>

            <div class="pt-4">
                <button onclick="alert('Message sent successfully');" type="reset"
                    class="w-full md:w-auto bg-verde-bosque text-white hover:bg-white hover:text-verde-bosque font-bold py-4 px-10 rounded-full transition-all transform hover:scale-[1.02] shadow-lg flex items-center justify-center gap-2 uppercase tracking-wide border-2 border-verde-bosque text-sm md:text-base">
                    Send Message
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </button>
            </div>
        </form>
    </div>
</section>

@endsection

@vite(['resources/js/faq/faq.js'])