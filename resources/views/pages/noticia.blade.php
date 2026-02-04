@extends('layouts.app')

@section('content')

{{-- py controla el padding vertical, en caso de querer separar la sección y el header, añadirlo. Ej: py-8 --}}
<section class="container mx-auto px-4 md:px-8">

    {{-- Contenedor de carga / detalle --}}
    <div id="noticia-page" data-slug="{{ $slug }}" class="max-w-4xl mx-auto">
        <div id="noticia-loading" class="text-center py-20">
            {{-- Muestra una animación de carga --}}
            <div class="inline-block animate-spin rounded-full h-10 w-10 border-t-2 border-b-2 border-verde-bosque"></div>
        </div>

        <article id="noticia-detail" class="hidden rounded-xl">
            {{-- Hero --}}
            <div class="relative w-full h-64 md:h-96 overflow-hidden">
                <img id="noticia-imagen" src="" alt="" class="w-full h-full object-cover">
                <div class="absolute inset-0 bg-black/20"></div>
                <div class="absolute left-8 bottom-8 text-white">
                    <h1 id="noticia-titulo" class="font-titulos text-4xl md:text-6xl lg:text-7xl font-bold uppercase tracking-tight drop-shadow-lg max-w-3xl leading-tight"></h1>
                </div>
            </div>

            <div class="p-6 md:p-10">
                <div class="flex items-center justify-between mb-6">
                    <div class="text-gray-500 text-sm italic" id="fecha-wrapper"><span id="fecha-texto"></span></div>
                    <div id="noticia-tags" class="flex gap-3"></div>
                </div>

                <div id="noticia-contenido" class="prose max-w-none text-negro-profundo font-cuerpo leading-relaxed mb-12 text-base md:text-lg lg:text-xl text-justify"></div>

                <div id="noticia-pdf-container" class="hidden border-t pt-8">
                    <h3 class="font-titulos text-4xl text-verde-bosque uppercase mb-6 tracking-tight text-center">Archivos Adjuntos</h3>
                    <div id="pdf-link-wrapper" class="max-w-3xl mx-auto space-y-4"></div>
                </div>
            </div>
        </article>
    </div>

</section>

@endsection

@push('scripts')
{{-- Cargamos news.js para disponer del mock de JSON en entorno pruebas --}}
@vite(['resources/js/news/news.js', 'resources/js/news/news-detail.js'])
@endpush