{{-- EN: News listing. Data from API with lang=en via news.js. --}}
@extends('layouts.app')

@section('content')

<section class="container mx-auto px-4 md:px-8 py-8 pb-16">

    <div class="relative w-full h-96 rounded-xl overflow-hidden mb-8 shadow-lg">
        <img src="{{ asset('assets/img/heronovedades.jpg') }}" alt="Alto Campoo News" class="w-full h-full object-cover brightness-75">
        <div class="absolute inset-0 flex flex-col justify-center items-center text-white">
            <h1 class="font-titulos text-4xl md:text-5xl font-bold uppercase tracking-wider drop-shadow-md">
                Latest News
            </h1>
            <p class="mt-2 font-bold text-lg max-w-xl text-center">
                Stay informed about the latest news from Alto Campoo
            </p>
        </div>
    </div>

    <div id="noticias-container" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-10 mt-6 md:mt-8 px-4 md:px-10">
        <div class="col-span-full text-center py-20">
            <div class="inline-block animate-spin rounded-full h-10 w-10 border-t-2 border-b-2 border-verde-bosque"></div>
        </div>
    </div>

    <div id="paginacion-container" class="flex justify-center gap-2 py-8 mb-8"></div>

</section>

<template id="news-card-template">
    <article class="card-element group bg-white rounded-xl shadow-lg overflow-hidden transition-all duration-300 hover:-translate-y-2 hover:shadow-2xl cursor-pointer flex flex-col h-full">
        <div class="relative aspect-video overflow-hidden">
            <img class="card-img w-full h-full object-cover transition-transform duration-700 group-hover:scale-110" src="" alt="">
        </div>
        <div class="p-6 flex flex-col flex-grow">
            <h3 class="card-title font-titulos text-4xl font-bold mb-3 line-clamp-1 text-verde-bosque"></h3>
            <div class="card-date flex items-center gap-1.5 bg-gray-50 px-2 py-1 rounded-lg text-sm text-gray-500 mb-4 w-fit">
                <svg class="w-4 h-4 text-verde-bosque" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" stroke-width="2" />
                </svg>
                <span class="font-medium"></span>
            </div>
            <div class="relative overflow-hidden max-h-20 md:max-h-24 mb-6">
                <p class="card-excerpt text-negro-profundo text-cuerpo text-base text-justify leading-relaxed font-body"></p>
                <div class="absolute inset-x-0 bottom-0 h-10 md:h-12 bg-gradient-to-t from-white/90 to-transparent pointer-events-none"></div>
            </div>
            <div class="mt-auto">
                <a href="#" class="card-link block w-full text-center bg-verde-bosque text-white font-bold py-3 px-6 rounded-full uppercase tracking-wide text-xs md:text-sm transition-all duration-300 shadow-md hover:shadow-lg hover:scale-[1.02] border-2 border-verde-bosque hover:bg-white hover:text-verde-bosque">
                    View Details
                </a>
            </div>
        </div>
    </article>
</template>

@endsection

@vite(['resources/js/news/news.js'])