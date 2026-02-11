{{--
═══════════════════════════════════════════════════════════════════════════════
PROPS (PROPIEDADES) DEL COMPONENTE
═══════════════════════════════════════════════════════════════════════════════

Qué es @props y basePath aquí:
    Igual que en el header, este componente recibe la prop "basePath" desde el
    layout con <x-footer :basePath="$basePath" />. basePath vale '' en español
    y '/en' en inglés. Se usa en todos los enlaces del footer (Inicio, Rutas,
    Destinos, Novedades, Actividades, Información, Contacto) para que apunten
    a /en/... cuando estamos en la versión en inglés. También usamos $basePath
    para mostrar el texto del enlace en un idioma u otro (ej. "Links" vs "Enlaces").
CÓMO MODIFICAR: si en el layout cambias el nombre de la prop, declara aquí
@props(['nombreNuevo' => '']) y sustituye $basePath por $nombreNuevo en todo el archivo.
--}}
@props(['basePath' => ''])
<!-- 
╔══════════════════════════════════════════════════════════════════════════════╗
║                        COMPONENTE: FOOTER PRINCIPAL                           ║
║  Este archivo contiene el pie de página del sitio web ACTEA.                 ║
║  Incluye: patrocinadores, enlaces rápidos, contacto, legal y redes sociales. ║
╚══════════════════════════════════════════════════════════════════════════════╝
-->

<!-- 
═══════════════════════════════════════════════════════════════════════════════
SECCIÓN 1: CONTENEDOR PRINCIPAL DEL FOOTER
═══════════════════════════════════════════════════════════════════════════════

Descripción: Envuelve todo el contenido del pie de página.

CLASES UTILIZADAS:
    - bg-verde-bosque: Fondo verde oscuro principal.
    - text-blanco-nieve: Texto blanco roto/suave.
    - pt-12 pb-6: Padding superior amplio y padding inferior para el copyright.
    - mt-auto: Empuja el footer al final de la pantalla si hay poco contenido.
    - border-t border-white/5: Línea superior muy sutil para separarlo del main.

CÓMO MODIFICAR:
    - Para cambiar el color de fondo: cambiar "bg-verde-bosque" por otro.
-->
<footer class="bg-verde-bosque text-blanco-nieve pt-12 pb-6 mt-auto border-t border-white/5">
    <div class="container mx-auto px-4 md:px-6 lg:px-8 xl:px-12">

        <!-- 
        ═══════════════════════════════════════════════════════════════════════
        SECCIÓN 2: GRID DE CONTENIDO (4 COLUMNAS)
        ═══════════════════════════════════════════════════════════════════════

        Descripción: Divide el footer en 4 bloques: Sponsors, Enlaces, Contacto y Legal.

        CLASES UTILIZADAS:
            - grid grid-cols-1: Una columna en móviles.
            - md:grid-cols-2: Pasa a dos columnas en tablets.
            - lg:grid-cols-4: Se divide en 4 columnas en pantallas grandes.
            - gap-12: Espacio amplio entre los bloques.
        -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-12 mb-12">

            <!-- SUBSECCIÓN 1: Patrocinadores/Sponsors -->
            <div class="flex flex-col space-y-4">
                <!-- flex-wrap permite que si no caben, se pongan uno debajo de otro -->
                <div> <!-- class="flex flex-wrap items-center gap-6"> -->
                    <!-- 
                        brightness-0 invert: Hace que los logos de color se vuelvan blancos 
                        para que queden elegantes sobre el fondo oscuro. 
                    -->
                    <img src="{{ asset('assets/icons/sponsor1.webp') }}" alt="Gobierno de Cantabria" class="h-16 w-auto object-contain brightness-0 invert transition-opacity mb-2">
                    <img src="{{ asset('assets/icons/sponsor2.png') }}" alt="Cantur" class="h-16 w-auto object-contain brightness-0 invert transition-opacity mb-2">
                    <img src="{{ asset('assets/icons/sponsor3.png') }}" alt="Cantabria Infinita" class="h-16 w-auto object-contain brightness-0 invert transition-opacity">
                </div>
            </div>

            <!-- SUBSECCIÓN 2: Enlaces Rápidos -->
            <div class="flex flex-col space-y-4">
                <p class="text-xl uppercase tracking-wider font-bold">{{ $basePath ? 'Links' : 'Enlaces' }}</p>
                <ul class="flex flex-col space-y-2 text-sm font-bold uppercase tracking-wider">
                    <li><a href="{{ $basePath }}/" class="hover:text-verde-claro transition-colors">{{ $basePath ? 'Home' : 'Inicio' }}</a></li>
                    <li><a href="{{ $basePath }}/rutas" class="hover:text-verde-claro transition-colors">{{ $basePath ? 'Trails' : 'Rutas' }}</a></li>
                    <li><a href="{{ $basePath }}/destinos" class="hover:text-verde-claro transition-colors">{{ $basePath ? 'Destinations' : 'Destinos' }}</a></li>
                    <li><a href="{{ $basePath }}/novedades" class="hover:text-verde-claro transition-colors">{{ $basePath ? 'News' : 'Novedades' }}</a></li>
                    <li><a href="{{ $basePath }}/actividades" class="hover:text-verde-claro transition-colors">{{ $basePath ? 'Activities' : 'Actividades' }}</a></li>
                    <li><a href="{{ $basePath }}/informacion" class="hover:text-verde-claro transition-colors">{{ $basePath ? 'Information' : 'Información' }}</a></li>
                </ul>
            </div>

            <!-- SUBSECCIÓN 3: Datos de Contacto con Iconos -->
            <div class="flex flex-col space-y-4">
                <p class="text-xl uppercase tracking-wider font-bold">{{ $basePath ? 'Contact' : 'Contacto' }}</p>
                <div class="text-sm space-y-3 font-cuerpo ">
                    <!-- Email -->
                    <p class="flex items-center space-x-3">
                        <span class="text-verde-claro">
                            <!-- SVG Mail -->
                            <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="currentColor" aria-hidden="true">
                                <path d="M160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm320-280L160-640v400h640v-400L480-440Zm0-80 320-200H160l320 200ZM160-640v-80 480-400Z" />
                            </svg>
                        </span>
                        <a href="mailto:info@altocampoo.es" class="hover:underline">info@altocampoo.es</a>
                    </p>
                    <!-- Teléfono -->
                    <p class="flex items-center space-x-3">
                        <span class="text-verde-claro">
                            <!-- SVG Phone -->
                            <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="currentColor" aria-hidden="true">
                                <path d="M162-120q-18 0-30-12t-12-30v-162q0-13 9-23.5t23-14.5l138-28q14-2 28.5 2.5T342-374l94 94q38-22 72-48.5t65-57.5q33-32 60.5-66.5T681-524l-97-98q-8-8-11-19t-1-27l26-140q2-13 13-22.5t25-9.5h162q18 0 30 12t12 30q0 125-54.5 247T631-329Q531-229 409-174.5T162-120Zm556-480q17-39 26-79t14-81h-88l-18 94 66 66ZM360-244l-66-66-94 20v88q41-3 81-14t79-28Zm358-356ZM360-244Z" />
                            </svg>
                        </span>
                        <a href="tel:+34942779000" class="hover:underline">+34 942 779 000</a>
                    </p>
                    <!-- Ubicación -->
                    <p class="flex items-center space-x-3 leading-relaxed">
                        <span class="text-verde-claro">
                            <!-- SVG Location -->
                            <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="currentColor">
                                <path d="M480-480q33 0 56.5-23.5T560-560q0-33-23.5-56.5T480-640q-33 0-56.5 23.5T400-560q0 33 23.5 56.5T480-480Zm0 294q122-112 181-203.5T720-552q0-109-69.5-178.5T480-800q-101 0-170.5 69.5T240-552q0 71 59 162.5T480-186Zm0 106Q319-217 239.5-334.5T160-552q0-150 96.5-239T480-880q127 0 223.5 89T800-552q0 100-79.5 217.5T480-80Zm0-480Z" />
                            </svg>
                        </span>
                        <a href="https://maps.app.goo.gl/bA8SmMNN1vd9C5vq9" class="hover:underline">Alto Campoo, Cantabria</a>
                    </p>
                    <!-- Enlace al formulario de contacto -->
                    <p class="flex items-center space-x-3 leading-relaxed">
                        <span class="text-verde-claro">
                            <!-- SVG Contact Page -->
                            <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="currentColor" aria-hidden="true">
                                <path d="M480-400q33 0 56.5-23.5T560-480q0-33-23.5-56.5T480-560q-33 0-56.5 23.5T400-480q0 33 23.5 56.5T480-400ZM320-240h320v-23q0-24-13-44t-36-30q-26-11-53.5-17t-57.5-6q-30 0-57.5 6T369-337q-23 10-36 30t-13 44v23ZM720-80H240q-33 0-56.5-23.5T160-160v-640q0-33 23.5-56.5T240-880h320l240 240v480q0 33-23.5 56.5T720-80Zm0-80v-446L526-800H240v640h480Zm-480 0v-640 640Z"/>
                            </svg>
                        </span>
                        <a href="{{ $basePath }}/informacion#contacto" class="hover:text-verde-claro transition-colors">{{ $basePath ? 'Contact' : 'Contacto' }}</a>
                    </p>
                </div>
            </div>

            <!-- SUBSECCIÓN 4: Páginas Legales -->
            <div class="flex flex-col space-y-4">
                <p class="text-xl uppercase tracking-wider font-bold">Legal</p>
                <ul class="flex flex-col space-y-2 text-sm font-bold uppercase tracking-wider">
                    <li><a href="https://cantur.com/aviso-legal/" class="hover:text-verde-claro transition-colors">{{ $basePath ? 'Legal Notice' : 'Aviso Legal' }}</a></li>
                    <li><a href="https://cantur.com/politica-de-privacidad/" class="hover:text-verde-claro transition-colors">{{ $basePath ? 'Privacy Policy' : 'Política de Privacidad' }}</a></li>
                    <li><a href="https://cantur.com/politica-de-privacidad/" class="hover:text-verde-claro transition-colors">{{ $basePath ? 'Cookie Policy' : 'Política de Cookies' }}</a></li>
                </ul>
            </div>
        </div>

        <!-- 
        ═══════════════════════════════════════════════════════════════════════
        SECCIÓN 3: PIE INFERIOR (REDES Y COPYRIGHT)
        ═══════════════════════════════════════════════════════════════════════

        Descripción: Franja final con iconos de redes sociales y créditos del proyecto.
        -->
        <div class="pt-8 border-t border-white/10 flex flex-col md:flex-row justify-between items-center space-y-6 md:space-y-0">

            <!-- Redes Sociales: Bolas circulares con efecto hover -->
            <div class="flex items-center space-x-6">
                <!-- Icono Facebook -->
                <a href="https://www.facebook.com/AltoCampoo" class="w-10 h-10 flex items-center justify-center rounded-full bg-white/5 hover:bg-white/20 transition-all text-xl" aria-label="Facebook">
                    <svg xmlns="http://www.w3.org/2000/svg" height="20" viewBox="0 0 24 24" width="20" fill="currentColor" aria-hidden="true">
                        <path d="M22 12c0-5.52-4.48-10-10-10S2 6.48 2 12c0 4.84 3.44 8.87 8 9.8V15H8v-3h2V9.5C10 7.57 11.57 6 13.5 6H16v3h-2c-.55 0-1 .45-1 1v2h3v3h-3v6.95c5.05-.5 9-4.76 9-9.95z" />
                    </svg>
                </a>
                <!-- Icono Instagram -->
                <a href="https://www.instagram.com/esquialtocampoo/" class="w-10 h-10 flex items-center justify-center rounded-full bg-white/5 hover:bg-white/20 transition-all text-xl" aria-label="Instagram">
                    <svg xmlns="http://www.w3.org/2000/svg" height="20" viewBox="0 0 24 24" width="20" fill="currentColor" aria-hidden="true">
                        <path d="M7.8 2h8.4C19.4 2 22 4.6 22 7.8v8.4a5.8 5.8 0 0 1-5.8 5.8H7.8C4.6 22 2 19.4 2 16.2V7.8A5.8 5.8 0 0 1 7.8 2m-.2 2A3.6 3.6 0 0 0 4 7.6v8.8C4 18.39 5.61 20 7.6 20h8.8a3.6 3.6 0 0 0 3.6-3.6V7.6C20 5.61 18.39 4 16.4 4H7.6m9.65 1.5a1.25 1.25 0 0 1 1.25 1.25A1.25 1.25 0 0 1 17.25 8 1.25 1.25 0 0 1 16 6.75a1.25 1.25 0 0 1 1.25-1.25M12 7a5 5 0 0 1 5 5 5 5 0 0 1-5 5 5 5 0 0 1-5-5 5 5 0 0 1 5-5m0 2a3 3 0 0 0-3 3 3 3 0 0 0 3 3 3 3 0 0 0 3-3 3 3 0 0 0-3-3z" />
                    </svg>
                </a>
                <!-- Icono X (Twitter) -->
                <a href="https://twitter.com/Alto_Campoo" class="w-10 h-10 flex items-center justify-center rounded-full bg-white/5 hover:bg-white/20 transition-all text-xl" aria-label="X">
                    <svg xmlns="http://www.w3.org/2000/svg" height="20" viewBox="0 0 24 24" width="20" fill="currentColor" aria-hidden="true">
                        <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z" />
                    </svg>
                </a>
            </div>

            <!-- Información final -->
            <div class="text-right">
                <p class="text-xs md:text-sm uppercase tracking-[0.1em] opacity-90">
                    © 2026 Proyecto <span class="font-bold">ACTEA</span>
                </p>
                <p class="text-[9px] opacity-40 mt-1 uppercase">
                    IES Augusto González de Linares
                </p>
            </div>
        </div>
    </div>
</footer>