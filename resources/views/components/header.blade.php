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
<header class="bg-verde-bosque text-blanco-nieve shadow-lg sticky top-0 z-50 w-full h-header">
    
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
    <nav class="container mx-auto h-full px-4 md:px-6 lg:px-8 xl:px-12 flex justify-between items-center" aria-label="Navegación principal">
        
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
            <a href="/" class="ajax-link transition-transform hover:scale-105 active:scale-95">
                
                <img src="{{ asset('assets/icons/logotipoheader.png') }}" 
                     alt="Inicio - Alto Campoo" 
                     class="h-10 md:h-12 xl:h-14 w-auto max-h-16 object-contain select-none">
            </a>
        </div>

        <!-- 
        ═══════════════════════════════════════════════════════════════════════
        SECCIÓN 4: MENÚ DE NAVEGACIÓN PRINCIPAL (ESCRITORIO)
        ═══════════════════════════════════════════════════════════════════════

        Descripción: Lista de enlaces principales que solo aparece en pantallas medianas o superiores.

        CLASES DEL CONTENEDOR (ul):
            - hidden md:flex: Oculto en móviles, se muestra a partir de tablets.
            - space-x-*: Espaciado entre cada botón del menú (aumenta con la pantalla).
            - font-bold uppercase tracking-wider: Estilo de texto corporativo.

        LÓGICA DE ESTADO ACTIVO (Blade):
            Usamos {{ request()->is('ruta') ? 'estilos' : '' }} para detectar en qué página
            está el usuario y aplicarle el color verde y el borde inferior fijo.

        CÓMO MODIFICAR:
            - Para añadir una sección: Duplicar un <li> y cambiar el href y la ruta en request()->is().
        -->
        <ul class="hidden md:flex items-center justify-center space-x-5 lg:space-x-8 xl:space-x-10 font-cuerpo font-bold uppercase text-[10px] lg:text-xs tracking-[0.15em] lg:tracking-[0.2em] whitespace-nowrap">
            <!-- 
                Cada enlace tiene una clase dinámica de Blade:
                Si la URL actual coincide, se pone de color 'verde-claro' y muestra el borde inferior.
            -->
            <li><a href="/" class="ajax-link py-0 border-b-2 border-transparent hover:border-verde-claro transition-all {{ request()->is('/') ? 'border-verde-claro text-verde-claro' : '' }}">Inicio</a></li>
            <li><a href="/rutas" class="ajax-link py-0 border-b-2 border-transparent hover:border-verde-claro transition-all {{ request()->is('rutas') ? 'border-verde-claro text-verde-claro' : '' }}">Rutas</a></li>
            <li><a href="/novedades" class="ajax-link py-0 border-b-2 border-transparent hover:border-verde-claro transition-all {{ request()->is('novedades') ? 'border-verde-claro text-verde-claro' : '' }}">Novedades</a></li>
            <li><a href="/actividades" class="ajax-link py-0 border-b-2 border-transparent hover:border-verde-claro transition-all {{ request()->is('actividades') ? 'border-verde-claro text-verde-claro' : '' }}">Actividades</a></li>
            <li><a href="/informacion" class="ajax-link py-0 border-b-2 border-transparent hover:border-verde-claro transition-all {{ request()->is('informacion') ? 'border-verde-claro text-verde-claro' : '' }}">Información</a></li>
        </ul>

        <!-- 
        ═══════════════════════════════════════════════════════════════════════
        SECCIÓN 5: OPCIONES (IDIOMA Y MENÚ MÓVIL)
        ═══════════════════════════════════════════════════════════════════════

        Descripción: Contenedor derecho para el selector de idioma y el botón hamburguesa.
        -->
        <div class="flex items-center flex-none justify-end space-x-4 lg:space-x-8">
            
            <!-- Selector de Idioma: Estilo limpio sin bordes molestos -->
            <div class="flex items-center font-bold text-sm">
                <select name="idioma" id="idioma" class="bg-transparent text-white border-none focus:ring-0 cursor-pointer outline-none uppercase p-0">
                    <option value="es" class="text-black">ES</option>
                    <option value="en" class="text-black">EN</option>
                </select>
            </div>

            <!-- Botón Menú Móvil: Solo visible si la pantalla es pequeña (md:hidden) -->
            <button id="btn-menu-abrir" class="md:hidden p-2 hover:bg-white/10 rounded-lg transition-colors">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path>
                </svg>
            </button>
        </div>

    </nav>
</header>