@props(['ruta'])

<div {{ $attributes->merge(['class' => 'card bg-base-100 w-full shadow-lg shrink-0 transition-transform duration-300 hover:scale-105 cursor-pointer border border-gray-100']) }}>
  
  <figure class="h-48 overflow-hidden relative">
    <img
      src="{{ $ruta->imagen_url ?? asset('assets/img/herorutas.jpg') }}"
      alt="{{ $ruta->nombre }}" 
      class="w-full h-full object-cover" />
      
  </figure>

  <div class="card-body p-5">
    <h2 class="card-title text-verde-bosque text-lg font-bold">
      {{ $ruta->nombre }}
    </h2>
   
    <div class="flex items-center justify-between text-sm text-gray-500 my-2 px-1">
        <div class="flex items-center gap-1">
            <span class="text-verde-bosque"><svg xmlns="http://www.w3.org/2000/svg" height="20px" viewBox="0 -960 960 960" width="20px" fill="currentColor"><path d="M480-120q-74 0-139.5-28.5T226-226q-49-49-77.5-114.5T120-480q0-44 10-85.5t29-78q19-36.5 45.5-68T264-768l272 272-56 56-216-216q-30 36-47 80.5T200-480q0 116 82 198t198 82q116 0 198-82t82-198q0-107-68.5-184.5T520-756v76h-80v-160h40q74 0 139.5 28.5T734-734q49 49 77.5 114.5T840-480q0 74-28.5 139.5T734-226q-49 49-114.5 77.5T480-120ZM280-440q-17 0-28.5-11.5T240-480q0-17 11.5-28.5T280-520q17 0 28.5 11.5T320-480q0 17-11.5 28.5T280-440Zm200 200q-17 0-28.5-11.5T440-280q0-17 11.5-28.5T480-320q17 0 28.5 11.5T520-280q0 17-11.5 28.5T480-240Zm200-200q-17 0-28.5-11.5T640-480q0-17 11.5-28.5T680-520q17 0 28.5 11.5T720-480q0 17-11.5 28.5T680-440Z"/></svg></span> 
            <span>{{ $ruta->duracion ?? 'N/A' }}</span>
        </div>
        <div class="flex items-center gap-1">
            <span class="text-verde-bosque"><svg xmlns="http://www.w3.org/2000/svg" height="20px" viewBox="0 -960 960 960" width="20px" fill="currentColor"><path d="M480-480q33 0 56.5-23.5T560-560q0-33-23.5-56.5T480-640q-33 0-56.5 23.5T400-560q0 33 23.5 56.5T480-480Zm0 294q122-112 181-203.5T720-552q0-109-69.5-178.5T480-800q-101 0-170.5 69.5T240-552q0 71 59 162.5T480-186Zm0 106Q319-217 239.5-334.5T160-552q0-150 96.5-239T480-880q127 0 223.5 89T800-552q0 100-79.5 217.5T480-80Zm0-480Z"/></svg></span> 
            <span>{{ $ruta->distancia_km }} km</span>
        </div>
        <div class="flex items-center gap-1">
            <span class="text-verde-bosque"><svg xmlns="http://www.w3.org/2000/svg" height="20px" viewBox="0 -960 960 960" width="20px" fill="currentColor"><path d="M480-480q33 0 56.5-23.5T560-560q0-33-23.5-56.5T480-640q-33 0-56.5 23.5T400-560q0 33 23.5 56.5T480-480Zm0 294q122-112 181-203.5T720-552q0-109-69.5-178.5T480-800q-101 0-170.5 69.5T240-552q0 71 59 162.5T480-186Zm0 106Q319-217 239.5-334.5T160-552q0-150 96.5-239T480-880q127 0 223.5 89T800-552q0 100-79.5 217.5T480-80Zm0-480Z"/></svg></span> 
            <span>{{ $ruta->dificultad }}</span>
        </div>
    </div>

    <p class="text-xs text-gray-400 line-clamp-2">
        {{ $ruta->descripcion }}
    </p>

    <div class="card-actions justify-center mt-4">
        <a href="{{ route('rutas.index') }}" class="btn btn-sm bg-blanco-fondo border-none text-verde-bosque hover:bg-verde-bosque hover:text-blanco-fondo w-full">
            Detalles de Ruta
        </a>
    </div>
  </div>
</div>