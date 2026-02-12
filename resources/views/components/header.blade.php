{{--
═══════════════════════════════════════════════════════════════════════════════
PROPS (PROPIEDADES) DEL COMPONENTE
═══════════════════════════════════════════════════════════════════════════════

Qué es @props:
    En Blade, los "componentes" pueden recibir datos desde la vista que los usa.
    Esas datos se llaman "props" (propiedades). La directiva @props(['basePath' => ''])
    declara que este componente acepta una prop llamada "basePath". El valor por
    defecto es '' (cadena vacía): si el padre no pasa :basePath="algo", entonces
    $basePath dentro de este archivo será ''.

Quién pasa la prop:
    El layout (app.blade.php) incluye este header con <x-header :basePath="$basePath" />.
    Ahí, $basePath es una variable PHP del layout que vale '' cuando la página está
    en español y '/en' cuando está en la versión en inglés (según la URL). Laravel
    "inyecta" ese valor en el componente, y dentro de este archivo podemos usar
    {{ $basePath }} en cualquier sitio.

Qué hace basePath aquí:
    - En cada enlace del menú (Inicio, Rutas, Destinos, etc.) usamos href="{{ $basePath }}/",
      href="{{ $basePath }}/rutas", etc. Así, en español ($basePath = '') los enlaces
      son /, /rutas, /destinos... y en inglés ($basePath = '/en') son /en, /en/rutas,
      /en/destinos... De este modo el usuario no "salta" de idioma al hacer clic.
    - También usamos $basePath para mostrar el texto del menú en un idioma u otro
      (ej. {{ $basePath ? 'Home' : 'Inicio' }}) y para la clase "activa" del enlace
      actual (request()->is($basePath ? 'en' : '/') para la home, etc.).

CÓMO MODIFICAR:
    - Si en el layout pasas otra prop (ej. :prefijo="$basePath"): cambia aquí a
      @props(['prefijo' => '']) y en todo el archivo sustituye $basePath por $prefijo.
    - Si añades un tercer idioma: el layout tendría que pasar una prop con el prefijo
      correcto (ej. '/fr') y aquí seguirías usando {{ $basePath }}/rutas; solo cambiaría
      el valor que llega desde el layout.
--}}
@props(['basePath' => ''])
<!-- 
╔══════════════════════════════════════════════════════════════════════════════╗
║                        COMPONENTE: HEADER PRINCIPAL                           ║
║  Este archivo contiene el header/cabecera fija del sitio web ACTEA.          ║
║  Incluye: logo, navegación principal, selector de idioma y menú móvil.       ║
╚══════════════════════════════════════════════════════════════════════════════╝
-->

<!-- 
═══════════════════════════════════════════════════════════════════════════════
SECCIÓN 1: CONTENEDOR PRINCIPAL DEL HEADER
═══════════════════════════════════════════════════════════════════════════════

Descripción: Este es el contenedor principal que envuelve todo el header.
Contiene la barra de navegación fija en la parte superior de la página.

CLASES UTILIZADAS:
    - bg-verde-bosque: Color de fondo verde oscuro corporativo.
    - text-blanco-nieve: Color del texto blanco suave.
    - shadow-lg: Sombra grande para dar profundidad al header.
    - sticky: Hace que el header se quede fijo al hacer scroll.
    - top-0: Posiciona el header pegado arriba del todo.
    - z-50: Índice z alto para que el header esté por encima de otros elementos.
    - w-full: Ancho completo (100% del contenedor padre).
    - h-header: Altura personalizada de 90px (definida en tailwind.config.js).

CÓMO MODIFICAR:
    - Para cambiar el color de fondo: cambiar "bg-verde-bosque" por otro color del config.
    - Para cambiar la altura: modificar "h-header" en tailwind.config.js.
    - Para quitar la sombra: eliminar "shadow-lg".
-->
<header class="bg-verde-bosque text-blanco-nieve shadow-lg sticky top-0 z-50 w-full h-header overflow-x-hidden">

    <!-- 
    ═══════════════════════════════════════════════════════════════════════════
    SECCIÓN 2: CONTENEDOR DE NAVEGACIÓN (NAV)
    ═══════════════════════════════════════════════════════════════════════════

    Descripción: Contenedor flex que organiza los tres elementos principales:
    el logo (izquierda), menú de navegación (centro) y opciones (derecha).

    CLASES UTILIZADAS:
        - container mx-auto: Centra el contenido y establece un ancho máximo.
        - h-full: Altura completa para que los elementos se centren verticalmente.
        - flex: Activa flexbox para organizar los hijos.
        - justify-between: Separa logo, menú y opciones a los extremos.
        - items-center: Centra los elementos verticalmente.

    RESPONSIVE (Padding):
        - px-4: Padding móvil.
        - md:px-6, lg:px-8, xl:px-12: El padding aumenta según la pantalla crece.
    -->
    <nav class="container mx-auto h-full px-4 md:px-6 lg:px-8 xl:px-12 flex justify-between items-center gap-3 md:gap-4" aria-label="Navegación principal">

        <!-- 
        ═══════════════════════════════════════════════════════════════════════
        SECCIÓN 3: CONTENEDOR DEL LOGO
        ═══════════════════════════════════════════════════════════════════════

        Descripción: Almerga el logotipo de la marca vinculado a la página principal.

        CLASES DEL ENLACE (Animación):
            - transition-transform: Suaviza el cambio de tamaño.
            - hover:scale-105: Crece un poco al pasar el ratón.
            - active:scale-95: Se encoge un poco al hacer clic.

        CLASES DE LA IMAGEN (Tamaño dinámico):
            - h-10 (móvil), md:h-12 (tablet), xl:h-14 (grande): Escala el logo.
            - object-contain: Mantiene la proporción visual de la imagen.
        -->
        <div class="flex items-center flex-none shrink-0">
            <a href="{{ $basePath }}/" class="ajax-link transition-transform hover:scale-105 active:scale-95">

                <img src="{{ asset('assets/icons/logotipoheader.png') }}"
                    alt="{{ $basePath ? 'Home - Alto Campoo' : 'Inicio - Alto Campoo' }}"
                    class="h-10 md:h-12 xl:h-14 w-auto max-h-16 object-contain select-none">
            </a>
        </div>

        <!-- 
        ═══════════════════════════════════════════════════════════════════════
        SECCIÓN 4: MENÚ DE NAVEGACIÓN PRINCIPAL (ESCRITORIO)
        ═══════════════════════════════════════════════════════════════════════

        Descripción: Lista de enlaces principales que solo aparece cuando hay espacio suficiente (lg).
            Entre 768px y 1023px se muestra el menú hamburguesa para que el idioma no se corte.

        CLASES DEL CONTENEDOR (ul):
            - hidden lg:flex: Oculto hasta lg (1024px); evita overflow y que se corte el idioma en anchos intermedios.
            - space-x-*: Espaciado entre cada botón del menú (aumenta con la pantalla).
            - font-bold uppercase tracking-wider: Estilo de texto corporativo.

        LÓGICA DE ESTADO ACTIVO (Blade):
            Usamos {{ request()->is('ruta') ? 'estilos' : '' }} para detectar en qué página
            está el usuario y aplicarle el color verde y el borde inferior fijo.

        CÓMO MODIFICAR:
            - Para añadir una sección: Duplicar un <li> y cambiar el href y la ruta en request()->is().
        -->
        <ul class="hidden lg:flex items-center justify-center min-w-0 space-x-4 xl:space-x-6 font-cuerpo font-bold uppercase text-[10px] lg:text-xs tracking-[0.15em] lg:tracking-[0.2em] whitespace-nowrap">
            <!-- 
                Cada enlace tiene una clase dinámica de Blade:
                Si la URL actual coincide, se pone de color 'verde-claro' y muestra el borde inferior.
            -->
            <li><a href="{{ $basePath }}/" class="ajax-link py-0 border-b-2 border-transparent hover:border-verde-claro transition-all {{ request()->is($basePath ? 'en' : '/') ? 'border-verde-claro text-verde-claro' : '' }}">{{ $basePath ? 'Home' : 'Inicio' }}</a></li>
            <li><a href="{{ $basePath }}/rutas" class="ajax-link py-0 border-b-2 border-transparent hover:border-verde-claro transition-all {{ request()->is($basePath ? 'en/rutas' : 'rutas') ? 'border-verde-claro text-verde-claro' : '' }}">{{ $basePath ? 'Trails' : 'Rutas' }}</a></li>
            <li><a href="{{ $basePath }}/destinos" class="ajax-link py-0 border-b-2 border-transparent hover:border-verde-claro transition-all {{ request()->is($basePath ? 'en/destinos' : 'destinos') ? 'border-verde-claro text-verde-claro' : '' }}">{{ $basePath ? 'Destinations' : 'Destinos' }}</a></li>
            <li><a href="{{ $basePath }}/novedades" class="ajax-link py-0 border-b-2 border-transparent hover:border-verde-claro transition-all {{ request()->is($basePath ? 'en/novedades' : 'novedades') ? 'border-verde-claro text-verde-claro' : '' }}">{{ $basePath ? 'News' : 'Novedades' }}</a></li>
            <li><a href="{{ $basePath }}/actividades" class="ajax-link py-0 border-b-2 border-transparent hover:border-verde-claro transition-all {{ request()->is($basePath ? 'en/actividades' : 'actividades') ? 'border-verde-claro text-verde-claro' : '' }}">{{ $basePath ? 'Activities' : 'Actividades' }}</a></li>
            <li><a href="{{ $basePath }}/informacion" class="ajax-link py-0 border-b-2 border-transparent hover:border-verde-claro transition-all {{ request()->is($basePath ? 'en/informacion' : 'informacion') ? 'border-verde-claro text-verde-claro' : '' }}">{{ $basePath ? 'Information' : 'Información' }}</a></li>
        </ul>

        <!-- 
        ═══════════════════════════════════════════════════════════════════════
        SECCIÓN 5: OPCIONES (IDIOMA Y MENÚ MÓVIL)
        ═══════════════════════════════════════════════════════════════════════

        Descripción: Contenedor derecho para el selector de idioma y el botón hamburguesa.

        Selector de idioma (<select id="idioma">):
            - La lógica no está aquí: está en el layout (app.blade.php), en un script
              dentro del <head> que se ejecuta en DOMContentLoaded. Ese script:
              (1) Pone el valor del select a 'es' o 'en' según window.appLocale (que
                  a su vez viene de la URL: si estamos en /en o /en/..., appLocale = 'en').
              (2) Al cambiar el select, redirige a la misma página en el otro idioma
                  (ej. de /en/rutas a /rutas o de /rutas a /en/rutas).
            - No se usa localStorage ni sesión en el navegador: la "persistencia" es
              que los enlaces del menú ya usan $basePath, así que al estar en /en
              todos los enlaces son /en/... y el usuario se mantiene en inglés.
        CÓMO MODIFICAR: para cambiar estilos del select, edita las clases. Para cambiar
        la lógica (ej. añadir más idiomas), edita el script en app.blade.php.
        -->
        <div class="flex items-center flex-none justify-end space-x-4 lg:space-x-8">

            <!-- Selector de Idioma. ID "idioma" usado por el script del layout para sincronizar y redirigir. -->
            <div class="flex items-center font-bold text-sm">
                <select name="idioma" id="idioma" class="bg-transparent text-white border-none focus:ring-0 cursor-pointer outline-none uppercase p-0">
                    <option value="es" class="text-black">ES</option>
                    <option value="en" class="text-black">EN</option>
                </select>
            </div>

            <!-- Botón Menú Móvil: visible hasta lg para evitar que se corte el idioma en anchos intermedios -->
            <button id="btn-menu-abrir" class="lg:hidden p-2 hover:bg-white/10 rounded-lg transition-colors" aria-label="Abrir menú">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path>
                </svg>
            </button>
        </div>

    </nav>

    <!--
    ═══════════════════════════════════════════════════════════════════════════
    SECCIÓN 6: MENÚ DESPLEGABLE MÓVIL
    ═══════════════════════════════════════════════════════════════════════════

    Descripción: Panel lateral que se desliza desde la derecha en pantallas
    pequeñas (md:hidden). Se abre al hacer click en el botón hamburguesa y
    se cierra con el botón X o click en el fondo. La lógica está en menu.js.

    CLASES UTILIZADAS:
        - fixed inset-y-0 right-0: Fija el panel a la derecha, altura completa.
        - w-64: Ancho fijo del panel.
        - bg-verde-bosque: Mismo color que el header.
        - translate-x-full: Por defecto fuera de pantalla (oculto a la derecha).
        - translate-x-0: Cuando está abierto, se aplica desde menu.js.
        - transition-transform duration-300: Animación suave al abrir/cerrar.
        - lg:hidden: Este panel solo se muestra hasta lg (1024px); a partir de ahí el menú horizontal.
    -->
    <div id="menu-movil"
        class="fixed inset-y-0 right-0 w-64 bg-verde-bosque shadow-2xl z-50 transform translate-x-full transition-transform duration-300 ease-in-out lg:hidden"
        aria-hidden="true">
        <div class="p-6">
            <button id="btn-menu-cerrar" class="mb-8 p-2 hover:bg-white/10 rounded-lg transition-colors text-white" aria-label="Cerrar menú">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
            <nav class="flex flex-col space-y-4" aria-label="{{ $basePath ? 'Mobile navigation menu' : 'Menú de navegación móvil' }}">
                <a href="{{ $basePath }}/" class="text-blanco-nieve font-bold uppercase text-sm py-3 px-4 border-l-4 border-transparent hover:border-verde-claro hover:text-verde-claro transition-all {{ request()->is($basePath ? 'en' : '/') ? 'border-verde-claro text-verde-claro' : '' }}">{{ $basePath ? 'Home' : 'Inicio' }}</a>
                <a href="{{ $basePath }}/rutas" class="text-blanco-nieve font-bold uppercase text-sm py-3 px-4 border-l-4 border-transparent hover:border-verde-claro hover:text-verde-claro transition-all {{ request()->is($basePath ? 'en/rutas' : 'rutas') ? 'border-verde-claro text-verde-claro' : '' }}">{{ $basePath ? 'Trails' : 'Rutas' }}</a>
                <a href="{{ $basePath }}/destinos" class="text-blanco-nieve font-bold uppercase text-sm py-3 px-4 border-l-4 border-transparent hover:border-verde-claro hover:text-verde-claro transition-all {{ request()->is($basePath ? 'en/destinos' : 'destinos') ? 'border-verde-claro text-verde-claro' : '' }}">{{ $basePath ? 'Destinations' : 'Destinos' }}</a>
                <a href="{{ $basePath }}/novedades" class="text-blanco-nieve font-bold uppercase text-sm py-3 px-4 border-l-4 border-transparent hover:border-verde-claro hover:text-verde-claro transition-all {{ request()->is($basePath ? 'en/novedades' : 'novedades') ? 'border-verde-claro text-verde-claro' : '' }}">{{ $basePath ? 'News' : 'Novedades' }}</a>
                <a href="{{ $basePath }}/actividades" class="text-blanco-nieve font-bold uppercase text-sm py-3 px-4 border-l-4 border-transparent hover:border-verde-claro hover:text-verde-claro transition-all {{ request()->is($basePath ? 'en/actividades' : 'actividades') ? 'border-verde-claro text-verde-claro' : '' }}">{{ $basePath ? 'Activities' : 'Actividades' }}</a>
                <a href="{{ $basePath }}/informacion" class="text-blanco-nieve font-bold uppercase text-sm py-3 px-4 border-l-4 border-transparent hover:border-verde-claro hover:text-verde-claro transition-all {{ request()->is($basePath ? 'en/informacion' : 'informacion') ? 'border-verde-claro text-verde-claro' : '' }}">{{ $basePath ? 'Information' : 'Información' }}</a>
            </nav>
        </div>
    </div>
</header>