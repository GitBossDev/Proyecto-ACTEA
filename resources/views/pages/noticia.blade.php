@extends('layouts.app')

@section('content')

<section class="container mx-auto px-4 md:px-8 py-8">

    {{-- Contenedor de carga / detalle --}}
    <div id="noticia-page" data-slug="{{ $slug }}" class="max-w-4xl mx-auto">
        <div id="noticia-loading" class="text-center py-20">
            <div class="inline-block animate-spin rounded-full h-10 w-10 border-t-2 border-b-2 border-verde-bosque"></div>
        </div>

        <article id="noticia-detail" class="hidden bg-white rounded-xl shadow-lg overflow-hidden border border-gray-100">
            <div class="p-6 md:p-10">
                <div class="flex items-center text-gray-400 text-xs mb-4 font-bold uppercase italic">
                    <span id="fecha-texto"></span>
                </div>

                <h1 id="noticia-titulo" class="font-titulos text-3xl font-black text-verde-bosque mb-6 uppercase tracking-tighter"></h1>

                <img id="noticia-imagen" src="" alt="" class="w-full h-auto rounded-xl mb-8 shadow-md">

                <div id="noticia-contenido" class="prose max-w-none text-gray-600 font-body leading-relaxed mb-8"></div>

                <div id="noticia-pdf-container" class="hidden border-t pt-8">
                    <h4 class="text-sm font-bold text-gray-400 uppercase mb-4 tracking-widest text-center">Documentos Adjuntos</h4>
                    <div id="pdf-link-wrapper" class="max-w-md mx-auto"></div>
                </div>

                <div class="mt-8">
                    <a href="/novedades" class="text-sm font-bold text-verde-bosque uppercase tracking-widest">← Volver al listado</a>
                </div>
            </div>
        </article>
    </div>

</section>

@endsection

@push('scripts')
    {{-- Cargamos también news.js para disponer del mock en entorno pruebas --}}
    @vite(['resources/js/news/news.js', 'resources/js/news/news-detail.js'])
@endpush