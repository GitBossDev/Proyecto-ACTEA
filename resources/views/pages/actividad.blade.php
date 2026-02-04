@extends('layouts.app')

@section('content')

<section class="container mx-auto px-4 md:px-8">

    <div id="actividad-page" data-slug="{{ $slug }}" class="max-w-4xl mx-auto">
        <div id="actividad-loading" class="text-center py-20">
            <div class="inline-block animate-spin rounded-full h-10 w-10 border-t-2 border-b-2 border-verde-bosque"></div>
        </div>

        <article id="actividad-detail" class="hidden rounded-xl">
            <div id="actividad-hero" class="relative w-full h-64 md:h-96 overflow-hidden">
                <img id="actividad-hero-img" src="{{ asset('assets/img/heroactividades.jpg') }}" alt="" class="w-full h-full object-cover">
                <div class="absolute inset-0 bg-black/20"></div>
                <div class="absolute left-8 bottom-8 text-white">
                    <h1 id="actividad-hero-title" class="font-titulos text-4xl md:text-5xl font-bold uppercase tracking-tight drop-shadow-lg max-w-3xl leading-tight"></h1>
                </div>
            </div>

            <div class="p-6 md:p-10">
                <div class="flex items-center justify-between mb-6">
                    <div class="text-gray-500 text-sm italic" id="actividad-fecha-wrapper"><span id="actividad-fecha-texto"></span></div>
                    <div id="actividad-tags" class="flex gap-3"></div>
                </div>

                <div id="actividad-images" class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6"></div>

                <div id="actividad-contenido" class="prose max-w-none text-negro-profundo font-cuerpo leading-relaxed mb-12 text-base md:text-lg lg:text-xl text-justify"></div>

                <div id="actividad-pdf-container" class="hidden border-t pt-8">
                    <h3 class="font-titulos text-4xl text-verde-bosque uppercase mb-6 tracking-tight text-center">Archivos Adjuntos</h3>
                    <div id="actividad-pdf-links" class="max-w-3xl mx-auto space-y-4"></div>
                </div>
            </div>
        </article>
    </div>

</section>

@endsection

@push('scripts')
    @vite(['resources/js/activities/activities.js'])
@endpush