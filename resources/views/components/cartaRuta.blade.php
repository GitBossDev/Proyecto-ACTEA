{{--
╔══════════════════════════════════════════════════════════════════════════════╗
║  COMPONENTE: CARTA DE RUTA (cartaRuta)                                      ║
║  Recibe una prop $ruta (modelo Route de Eloquent). Se usa en:               ║
║  - Página de inicio: carrusel "Rutas Destacadas" ($rutasDestacadas)         ║
║  La carta muestra: imagen, badge de dificultad, nombre, duración, distancia, ║
║  descripción recortada y botón "Ver Detalles" que enlaza a rutas.show        ║
║  (URL /rutas/{slug}). Propiedades esperadas en $ruta: name, slug,            ║
║  duration_minutes, distance_km, difficulty, description, main_image_preview_url, main_image_url. ║
╚══════════════════════════════════════════════════════════════════════════════╝
--}}
@props(['ruta'])

@php
$duracionFormateada = $ruta->duration_minutes
? (floor($ruta->duration_minutes / 60) . 'h ' . ($ruta->duration_minutes % 60) . 'm')
: 'N/A';
$imagenUrl = $ruta->main_image_preview_url ?? $ruta->main_image_url ?? asset('assets/img/herorutas.jpg');
$dificultad = ucfirst($ruta->difficulty ?? 'Media');
@endphp

<div {{ $attributes->merge(['class' => 'group relative flex flex-col w-full bg-white shadow-md hover:shadow-xl rounded-2xl overflow-hidden transition-all duration-300 transform hover:-translate-y-1 border border-gray-100 cursor-pointer']) }}
    onclick="window.location.href='{{ route('rutas.show', $ruta->slug) }}'">

    {{-- IMAGEN & BADGE DE DIFICULTAD --}}
    <figure class="h-56 overflow-hidden relative">
        <img
            src="{{ $imagenUrl }}"
            alt="{{ $ruta->name }}"
            class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110" />

        {{-- Badge de Dificultad superpuesto --}}
        <div class="absolute top-3 right-3 bg-white/90 backdrop-blur-sm text-verde-bosque text-xs font-bold px-3 py-1 rounded-full shadow-sm flex items-center gap-1 border border-gray-100">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" fill="currentColor" viewBox="0 -960 960 960">
                <path d="M480-480q33 0 56.5-23.5T560-560q0-33-23.5-56.5T480-640q-33 0-56.5 23.5T400-560q0 33 23.5 56.5T480-480Zm0 294q122-112 181-203.5T720-552q0-109-69.5-178.5T480-800q-101 0-170.5 69.5T240-552q0 71 59 162.5T480-186Zm0 106Q319-217 239.5-334.5T160-552q0-150 96.5-239T480-880q127 0 223.5 89T800-552q0 100-79.5 217.5T480-80Zm0-480Z" />
            </svg>
            {{ $dificultad }}
        </div>
    </figure>

    {{-- CUERPO DE LA TARJETA --}}
    <div class="p-6 flex flex-col flex-grow">

        {{-- Título --}}
        <h2 class="font-titulos text-3xl font-bold text-gray-800 mb-3 line-clamp-1 group-hover:text-verde-bosque transition-colors">
            {{ $ruta->name }}
        </h2>

        {{-- Datos: Duración y Distancia (Diseño más limpio) --}}
        <div class="flex items-center gap-4 text-sm text-gray-500 mb-4">
            {{-- Duración --}}
            <div class="flex items-center gap-1.5 bg-gray-50 px-2 py-1 rounded-lg">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-verde-bosque" fill="currentColor" viewBox="0 -960 960 960">
                    <path d="M480-120q-74 0-139.5-28.5T226-226q-49-49-77.5-114.5T120-480q0-44 10-85.5t29-78q19-36.5 45.5-68T264-768l272 272-56 56-216-216q-30 36-47 80.5T200-480q0 116 82 198t198 82q116 0 198-82t82-198q0-107-68.5-184.5T520-756v76h-80v-160h40q74 0 139.5 28.5T734-734q49 49 77.5 114.5T840-480q0 74-28.5 139.5T734-226q-49 49-114.5 77.5T480-120ZM280-440q-17 0-28.5-11.5T240-480q0-17 11.5-28.5T280-520q17 0 28.5 11.5T320-480q0 17-11.5 28.5T280-440Zm200 200q-17 0-28.5-11.5T440-280q0-17 11.5-28.5T480-320q17 0 28.5 11.5T520-280q0 17-11.5 28.5T480-240Zm200-200q-17 0-28.5-11.5T640-480q0-17 11.5-28.5T680-520q17 0 28.5 11.5T720-480q0 17-11.5 28.5T680-440Z" />
                </svg>
                <span class="font-medium">{{ $duracionFormateada }}</span>
            </div>

            {{-- Separador vertical sutil --}}
            <div class="w-px h-4 bg-gray-300"></div>

            {{-- Distancia --}}
            <div class="flex items-center gap-1.5 bg-gray-50 px-2 py-1 rounded-lg">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-verde-bosque" fill="currentColor" viewBox="0 -960 960 960">
                    <path d="M480-480q33 0 56.5-23.5T560-560q0-33-23.5-56.5T480-640q-33 0-56.5 23.5T400-560q0 33 23.5 56.5T480-480Zm0 294q122-112 181-203.5T720-552q0-109-69.5-178.5T480-800q-101 0-170.5 69.5T240-552q0 71 59 162.5T480-186Zm0 106Q319-217 239.5-334.5T160-552q0-150 96.5-239T480-880q127 0 223.5 89T800-552q0 100-79.5 217.5T480-80Zm0-480Z" />
                </svg>
                <span class="font-medium">{{ $ruta->distance_km }} km</span>
            </div>
        </div>

        {{-- Descripción --}}
        <div class="relative overflow-hidden max-h-20 md:max-h-24 mb-6 flex-grow">
            <p class="text-sm text-gray-500 line-clamp-2 mb-6 flex-grow leading-relaxed">
                {{ \Illuminate\Support\Str::limit(strip_tags($ruta->description ?? ''), 90) }}
            </p>
            <div class="absolute inset-x-0 bottom-0 h-10 md:h-12 bg-gradient-to-t from-white/90 to-transparent pointer-events-none"></div>
        </div>

        {{-- Botón Estilo "Píldora" (Adaptado del ejemplo) --}}
        <div class="mt-auto">
            <a href="{{ route('rutas.show', $ruta->slug) }}"
                class="block w-full text-center bg-verde-bosque text-white font-bold py-3 px-6 rounded-full uppercase tracking-wide text-xs md:text-sm transition-all duration-300 shadow-md hover:shadow-lg hover:scale-[1.02] border-2 border-verde-bosque hover:bg-white hover:text-verde-bosque">
                Ver Detalles
            </a>
        </div>
    </div>
</div>