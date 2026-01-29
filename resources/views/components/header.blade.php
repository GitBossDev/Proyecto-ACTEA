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
    - bg-verde-bosque: Color de fondo verde (definido en tailwind.config.js)
    - text-blanco-nieve: Color del texto blanco (definido en tailwind.config.js)
    - shadow-lg: Sombra grande para dar profundidad al header
    - sticky: Hace que el header se quede fijo al hacer scroll
    - top-0: Posiciona el header pegado arriba del todo
    - z-50: Índice z alto para que el header esté por encima de otros elementos
    - w-full: Ancho completo (100% del contenedor padre)
    - h-header: Altura personalizada del header (definida en tailwind.config.js)

CÓMO MODIFICAR:
    - Para cambiar el color de fondo: cambiar "bg-verde-bosque" por otro color
      Ejemplo: bg-blue-600, bg-red-500, o definir uno nuevo en tailwind.config.js
    - Para cambiar la altura: modificar "h-header" en tailwind.config.js
    - Para quitar la sombra: eliminar "shadow-lg"
    - Para hacer el header no fijo: cambiar "sticky" por "relative" o eliminarlo
-->
<header class="bg-verde-bosque text-blanco-nieve shadow-lg sticky top-0 z-50 w-full h-header">
    
    <!-- 
    ═══════════════════════════════════════════════════════════════════════════
    SECCIÓN 2: CONTENEDOR DE NAVEGACIÓN (NAV)
    ═══════════════════════════════════════════════════════════════════════════

    Descripción: Contenedor flex que organiza los tres elementos principales:
    el logo (izquierda), menú de navegación (centro) y opciones (derecha).

    CLASES UTILIZADAS:
        - container: Centra el contenido y establece un ancho máximo
        - mx-auto: Centra horizontalmente el contenedor (margin: 0 auto)
        - h-full: Altura completa del padre (100%)
        - px-4: Padding horizontal de 1rem (16px) en móviles
        - md:px-6: Padding horizontal de 1.5rem (24px) en tablets (768px+)
        - lg:px-8: Padding horizontal de 2rem (32px) en desktop (1024px+)
        - xl:px-12: Padding horizontal de 3rem (48px) en pantallas grandes (1280px+)
        - flex: Activa flexbox para organizar los hijos
        - justify-between: Distribuye los elementos con espacio entre ellos
        - items-center: Centra los elementos verticalmente

    CÓMO MODIFICAR:
        - Para más/menos padding: cambiar px-4, md:px-6, etc. por otros valores
          Valores comunes: px-2 (8px), px-4 (16px), px-6 (24px), px-8 (32px)
        - Para centrar todo: cambiar "justify-between" por "justify-center"
        - Para alinear arriba: cambiar "items-center" por "items-start"

    NOTA SOBRE RESPONSIVE:
        - Sin prefijo (px-4): Se aplica en TODOS los tamaños
        - md: Se aplica desde 768px (tablets)
        - lg: Se aplica desde 1024px (portátiles)
        - xl: Se aplica desde 1280px (monitores grandes)
    -->
    <nav class="container mx-auto h-full px-4 md:px-6 lg:px-8 xl:px-12 flex justify-between items-center" aria-label="Navegación principal">
        
        <!-- 
        ═══════════════════════════════════════════════════════════════════════
        SECCIÓN 3: CONTENEDOR DEL LOGO
        ═══════════════════════════════════════════════════════════════════════

        Descripción: Contenedor que alberga el logo del sitio. 
        El logo es un enlace que lleva a la página de inicio.

        CLASES DEL CONTENEDOR:
            - flex: Activa flexbox
            - items-center: Centra verticalmente el contenido
            - flex-none: Impide que el elemento crezca o se encoja
            - shrink-0: Evita que el logo se comprima si falta espacio

        CLASES DEL ENLACE (a):
            - ajax-link: Clase personalizada para navegación AJAX
            - transition-transform: Activa transiciones suaves al transformar
            - hover:scale-105: Al pasar el ratón, aumenta el tamaño al 105%
            - active:scale-95: Al hacer clic, reduce el tamaño al 95%

        CLASES DE LA IMAGEN:
            - h-10: Altura de 2.5rem (40px) en móviles
            - md:h-12: Altura de 3rem (48px) en tablets
            - xl:h-14: Altura de 3.5rem (56px) en pantallas grandes
            - w-auto: Ancho automático (mantiene proporción)
            - max-h-16: Altura máxima de 4rem (64px)
            - object-contain: La imagen se ajusta sin recortarse ni deformarse
            - select-none: Impide que el usuario seleccione la imagen

        CÓMO MODIFICAR:
            - Para logo más grande: aumentar h-10 a h-12, h-14, h-16, etc.
            - Para quitar efecto hover: eliminar "hover:scale-105"
            - Para cambiar el logo: modificar la ruta en asset('...')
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
        SECCIÓN 4: MENÚ DE NAVEGACIÓN PRINCIPAL
        ═══════════════════════════════════════════════════════════════════════

        Descripción: Lista de enlaces de navegación principal.
        Se oculta en móviles y se muestra en tablets/desktop.

        CLASES DEL CONTENEDOR (ul):
            - hidden: Oculto por defecto (en móviles)
            - md:flex: Se muestra como flex a partir de 768px (tablets)
            - items-center: Centra los elementos verticalmente
            - justify-center: Centra los elementos horizontalmente
            - space-x-5: Espacio horizontal de 1.25rem (20px) entre elementos
            - lg:space-x-8: Espacio de 2rem (32px) en desktop
            - xl:space-x-10: Espacio de 2.5rem (40px) en pantallas grandes
            - font-cuerpo: Tipografía personalizada (definida en tailwind.config.js)
            - font-bold: Texto en negrita
            - uppercase: Texto en mayúsculas
            - text-[10px]: Tamaño de fuente de 10px (valor arbitrario)
            - lg:text-xs: Tamaño de 0.75rem (12px) en desktop
            - tracking-[0.15em]: Espaciado entre letras de 0.15em
            - lg:tracking-[0.2em]: Espaciado de 0.2em en desktop
            - whitespace-nowrap: Evita que el texto haga salto de línea

        CLASES DE LOS ENLACES (a):
            - ajax-link: Clase personalizada para navegación AJAX
            - py-0: Sin padding vertical
            - border-b-2: Borde inferior de 2px
            - border-transparent: Borde transparente (no visible)
            - hover:border-verde-claro: Al hacer hover, borde verde
            - transition-all: Transiciones suaves en todas las propiedades

        ENLACE ACTIVO (diferencia):
            - border-verde-claro: Borde verde visible (indica página actual)
            - text-verde-claro: Texto en verde claro

        CÓMO MODIFICAR:
            - Para más espacio entre enlaces: aumentar space-x-5 a space-x-8, etc.
            - Para texto normal (no mayúsculas): eliminar "uppercase"
            - Para texto más grande: cambiar text-[10px] por text-sm, text-base, etc.
            - Para cambiar color hover: modificar "hover:border-verde-claro"
            - Para mostrar siempre el menú: cambiar "hidden md:flex" por "flex"

        CÓMO AÑADIR UN NUEVO ENLACE:
            Copiar una línea <li> existente y modificar href y texto:
            <li><a href="/nueva-pagina" class="ajax-link py-0 border-b-2 border-transparent hover:border-verde-claro transition-all">Nueva Página</a></li>
        -->
        <ul class="hidden md:flex items-center justify-center space-x-5 lg:space-x-8 xl:space-x-10 font-cuerpo font-bold uppercase text-[10px] lg:text-xs tracking-[0.15em] lg:tracking-[0.2em] whitespace-nowrap">
            <!-- Enlace ACTIVO: tiene border-verde-claro y text-verde-claro -->
            <li><a href="/" class="ajax-link py-0 border-b-2 border-verde-claro text-verde-claro">Inicio</a></li>
            <!-- Enlaces normales: borde transparente que cambia en hover -->
            <li><a href="/rutas" class="ajax-link py-0 border-b-2 border-transparent hover:border-verde-claro transition-all">Rutas</a></li>
            <li><a href="/novedades" class="ajax-link py-0 border-b-2 border-transparent hover:border-verde-claro transition-all">Novedades</a></li>
            <li><a href="/actividades" class="ajax-link py-0 border-b-2 border-transparent hover:border-verde-claro transition-all">Actividades</a></li>
            <li><a href="/informacion" class="ajax-link py-0 border-b-2 border-transparent hover:border-verde-claro transition-all">Información</a></li>
        </ul>

        <!-- 
        ═══════════════════════════════════════════════════════════════════════
        SECCIÓN 5: OPCIONES DEL HEADER (IDIOMA + MENÚ MÓVIL)
        ═══════════════════════════════════════════════════════════════════════

        Descripción: Contenedor que agrupa el selector de idioma 
        y el botón de menú hamburguesa para móviles.

        CLASES DEL CONTENEDOR PRINCIPAL:
            - flex: Activa flexbox
            - items-center: Centra verticalmente
            - flex-none: Impide que crezca o se encoja
            - justify-end: Alinea los elementos a la derecha
            - space-x-4: Espacio horizontal de 1rem (16px)
            - lg:space-x-8: Espacio de 2rem (32px) en desktop
        -->
        <div class="flex items-center flex-none justify-end space-x-4 lg:space-x-8">
            
            <!-- 
            ───────────────────────────────────────────────────────────────────
            SUBSECCIÓN 5.1: SELECTOR DE IDIOMA
            ───────────────────────────────────────────────────────────────────

            Descripción: Dropdown para cambiar el idioma del sitio.

            CLASES DEL CONTENEDOR:
                - flex: Activa flexbox
                - items-center: Centra verticalmente
                - font-bold: Texto en negrita
                - text-sm: Tamaño de fuente de 0.875rem (14px)

            CLASES DEL SELECT:
                - bg-transparent: Fondo transparente
                - text-white: Texto blanco
                - border-none: Sin bordes
                - focus:ring-0: Sin anillo de focus
                - cursor-pointer: Cursor de mano al pasar
                - outline-none: Sin outline al hacer focus
                - uppercase: Texto en mayúsculas
                - p-0: Sin padding

            CLASES DE LAS OPCIONES:
                - text-black: Texto negro (para que se vea en el dropdown)

            CÓMO MODIFICAR:
                - Para añadir más idiomas: añadir más <option> dentro del select
                  Ejemplo: <option value="fr" class="text-black">FR</option>
                - Para cambiar estilo: modificar clases del <select>
            -->
            <div class="flex items-center font-bold text-sm">
                <select name="idioma" id="idioma" class="bg-transparent text-white border-none focus:ring-0 cursor-pointer outline-none uppercase p-0">
                    <option value="es" class="text-black">ES</option>
                    <option value="en" class="text-black">EN</option>
                </select>
            </div>

            <!-- 
            ───────────────────────────────────────────────────────────────────
            SUBSECCIÓN 5.2: BOTÓN MENÚ HAMBURGUESA (MÓVIL)
            ───────────────────────────────────────────────────────────────────

            Descripción: Botón que abre el menú en dispositivos móviles.
            Solo visible en pantallas pequeñas (< 768px).

            CLASES DEL BOTÓN:
                - md:hidden: Oculto a partir de 768px (solo visible en móvil)
                - p-2: Padding de 0.5rem (8px)
                - hover:bg-white/10: Fondo blanco al 10% de opacidad en hover
                - rounded-lg: Bordes redondeados grandes
                - transition-colors: Transición suave en cambios de color

            CLASES DEL ICONO SVG:
                - w-8: Ancho de 2rem (32px)
                - h-8: Alto de 2rem (32px)

            CÓMO MODIFICAR:
                - Para icono más grande: cambiar w-8 h-8 por w-10 h-10
                - Para mostrar siempre: eliminar "md:hidden"
                - Para cambiar el efecto hover: modificar "hover:bg-white/10"
                  Opciones: hover:bg-white/20 (más visible), hover:bg-green-700, etc.

            NOTA: El id="btn-menu-abrir" se usa en JavaScript para controlar
            la apertura del menú móvil.
            -->
            <button id="btn-menu-abrir" class="md:hidden p-2 hover:bg-white/10 rounded-lg transition-colors">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path>
                </svg>
            </button>
        </div>

    </nav>
</header>