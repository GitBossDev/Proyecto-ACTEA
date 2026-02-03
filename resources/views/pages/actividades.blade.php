@extends('layouts.app')

@section('content')

<section class="container mx-auto px-4 md:px-8 py-8">

    <div class="relative w-full h-64 rounded-xl overflow-hidden mb-8 shadow-lg">
        <img src="{{ asset('assets/img/heroactividades.jpg') }}" alt="Actividades Alto Campoo" class="w-full h-full object-cover brightness-75">
        <div class="absolute inset-0 flex flex-col justify-center items-center text-white">
            <h1 class="font-titulos text-4xl md:text-5xl font-bold uppercase tracking-wider drop-shadow-md">
                Actividades de Turismo Rural
            </h1>
            <p class="mt-2 font-bold text-lg max-w-xl text-center">
                Descubre las actividades y experiencias en el entorno rural de Alto Campoo
            </p>
        </div>
    </div>

    <div id="actividades-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8 py-8">
        <div class="col-span-full text-center py-20">
            <div class="inline-block animate-spin rounded-full h-10 w-10 border-t-2 border-b-2 border-verde-bosque"></div>
        </div>
    </div>

    <div id="actividades-paginacion" class="flex justify-center gap-2 py-8 mb-8"></div>

</section>

{{-- TEMPLATE TARJETA ACTIVIDAD --}}
<template id="actividad-card-template">
    <article class="actividad-card rounded-xl shadow-lg overflow-hidden cursor-pointer border border-gray-100">
        <div class="relative aspect-square overflow-hidden">
            <img class="actividad-img w-full h-full object-cover transition-transform duration-700 group-hover:scale-105" src="" alt="">
            <div class="absolute left-0 right-0 bottom-0 bg-gradient-to-t from-black/70 to-transparent p-4">
                <h3 class="actividad-title text-white font-titulos text-lg font-bold drop-shadow-md"></h3>
            </div>
        </div>
    </article>
</template>

@endsection

@push('scripts')
    @vite(['resources/js/activities/activities.js'])
@endpush