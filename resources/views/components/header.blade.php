<header class="bg-verde-bosque text-blanco-nieve shadow-lg sticky top-0 z-50 w-full h-header">
    <nav class="container mx-auto h-full px-1 xl:px-12 flex justify-between items-center" aria-label="Navegación principal">
        
        <div class="flex items-center lg:flex-1 shrink-0">
            <a href="/" class="ajax-link transition-transform hover:scale-105 active:scale-95">
                <img src="{{ asset('assets/icons/logotipoheader.png') }}" 
                     alt="Inicio - Alto Campoo" 
                     class="h-12 lg:h-14 w-auto max-h-16 object-contain select-none" 
                     >
            </a>
        </div>

        <ul class="hidden lg:flex items-center justify-center space-x-8 xl:space-x-10 font-cuerpo font-bold uppercase text-xs tracking-[0.2em] whitespace-nowrap">
            <li><a href="/" class="ajax-link py-0 border-b-2 border-verde-claro text-verde-claro">Inicio</a></li>
            <li><a href="/rutas" class="ajax-link py-0 border-b-2 border-transparent hover:border-verde-claro transition-all">Rutas</a></li>
            <li><a href="/novedades" class="ajax-link py-0 border-b-2 border-transparent hover:border-verde-claro transition-all">Novedades</a></li>
            <li><a href="/actividades" class="ajax-link py-0 border-b-2 border-transparent hover:border-verde-claro transition-all">Actividades</a></li>
            <li><a href="/informacion" class="ajax-link py-0 border-b-2 border-transparent hover:border-verde-claro transition-all">Información</a></li>
        </ul>

        <div class="flex items-center lg:flex-1 justify-end space-x-6 xl:space-x-8">
            <div class="flex items-center font-bold text-sm">
                <select name="idioma" id="idioma" class="bg-transparent text-white border-none focus:ring-0 cursor-pointer outline-none uppercase p-0">
                    <option value="es" class="text-black">ES</option>
                    <option value="en" class="text-black">EN</option>
                </select>
            </div>

            <button id="btn-menu-abrir" class="lg:hidden p-2 hover:bg-white/10 rounded-lg transition-colors">
                <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path>
                </svg>
            </button>
        </div>

    </nav>
</header>