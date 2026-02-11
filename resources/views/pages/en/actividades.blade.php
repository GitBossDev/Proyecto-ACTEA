{{-- EN: Activities listing. Data from API with lang=en via activities.js. --}}
@extends('layouts.app')

@section('content')

<section id="otras-actividades" class="container mx-auto px-4 md:px-8 py-8 pb-16">

    <div class="relative w-full h-96 rounded-xl overflow-hidden mb-8 shadow-lg">
        <img src="{{ asset('assets/img/heroactividades.jpg') }}" alt="Alto Campoo Activities" class="w-full h-full object-cover brightness-75">
        <div class="absolute inset-0 flex flex-col justify-center items-center text-white px-4">
            <h1 class="font-titulos text-4xl md:text-5xl font-bold uppercase tracking-wider drop-shadow-md text-center">
                Rural Tourism Activities
            </h1>
            <p class="mt-2 font-bold text-lg max-w-xl text-center">
                Discover activities and experiences in the Alto Campoo area
            </p>
        </div>
    </div>

    <div id="subcategorias-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="col-span-full text-center py-20" id="subcategorias-loading">
            <div class="inline-block animate-spin rounded-full h-10 w-10 border-t-2 border-b-2 border-verde-bosque"></div>
            <p class="mt-4 text-gray-600">Loading categories...</p>
        </div>
    </div>

    <div id="actividades-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 hidden">
        <div class="col-span-full text-center py-20 hidden" id="actividades-loading-placeholder">
            <div class="inline-block animate-spin rounded-full h-10 w-10 border-t-2 border-b-2 border-verde-bosque"></div>
        </div>
    </div>

    <div id="actividades-paginacion" class="flex justify-center gap-2 py-8 mb-8"></div>

</section>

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

@if(isset($category))
<script>
    window.initialCategory = @json($category);
</script>
@endif

@vite(['resources/js/activities/activities.js'])