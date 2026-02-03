@extends('layouts.app')

@section('content')

<section class="container mx-auto px-4 md:px-8 py-8">
    <div id="actividad-page" data-slug="{{ $slug }}" class="max-w-4xl mx-auto">
        <div id="actividad-loading" class="text-center py-20">
            <div class="inline-block animate-spin rounded-full h-10 w-10 border-t-2 border-b-2 border-verde-bosque"></div>
        </div>

        <article id="actividad-detail" class="hidden bg-white rounded-xl shadow-lg overflow-hidden border border-gray-100">
            <!-- Header principal (se usará la primera imagen de la actividad como fondo si está disponible) -->
            <div id="actividad-hero" class="relative w-full h-64 rounded-t-xl overflow-hidden">
                <img id="actividad-hero-img" src="{{ asset('assets/img/heroactividades.jpg') }}" alt="" class="w-full h-full object-cover brightness-75">
                <div class="absolute inset-0 flex flex-col justify-center items-center text-white">
                    <h1 id="actividad-hero-title" class="font-titulos text-3xl font-black text-white mb-2 drop-shadow-md"></h1>
                </div>
            </div>

            <div class="p-6 md:p-10">
                <div id="actividad-images" class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6"></div>

                <div id="actividad-contenido" class="prose max-w-none text-gray-600 font-body leading-relaxed"></div>

                <div class="mt-8">
                    <a href="/actividades" class="text-sm font-bold text-verde-bosque uppercase tracking-widest">← Volver al listado</a>
                </div>
            </div>
        </article>
    </div>
</section>

@endsection

@push('scripts')
    @vite(['resources/js/activities/activities.js'])
@endpush