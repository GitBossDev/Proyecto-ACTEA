{{--
===============================================================================
LAYOUT PRINCIPAL DE LA WEB PUBLICA
===============================================================================

Este archivo define la estructura base compartida por todas las paginas publicas:
    1) cabecera comun
    2) zona de contenido dinamico
    3) pie comun
    4) zona final para scripts especificos de cada pagina

La idea es centralizar aqui todo lo repetitivo para que cada vista solo tenga
el contenido propio de su seccion.
--}}
@php
    /*
    ===========================================================================
    CONTEXTO DE IDIOMA Y PREFIJO DE URL
    ===========================================================================

    Este bloque decide dos variables globales para todo el layout:

    1) locale
       - Valor posible: es o en
       - Uso principal: atributo lang del documento y contexto para scripts

    2) basePath
       - Valor posible: cadena vacia o /en
       - Uso principal: construir enlaces en header y footer sin romper idioma

    Reglas de negocio:
    - Si la ruta actual es en o empieza por en/, se considera version inglesa.
    - En version inglesa, basePath vale /en para prefijar enlaces.
    - En version española, basePath va vacio y las rutas quedan sin prefijo.

    Beneficio:
    - Navegacion coherente sin saltos de idioma.
    - Un solo layout sirve para ambas versiones sin duplicar plantillas.
    */
    $locale = request()->is('en', 'en/*') ? 'en' : 'es';
    $basePath = $locale === 'en' ? '/en' : '';
@endphp

<!DOCTYPE html>
<html lang="{{ $locale }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alto Campoo Todo El Año</title>
    <meta name="frontDev" content="Fernando Sánchez">
    <meta name="backDev" content="Diego Chuchón">
    <meta name="fronDev" content="Alio de Cos">
    <meta name="devOps" content="Jonathan Menocal">

    <!--
       Token CSRF usado por Laravel para proteger peticiones de escritura.
    Cualquier formulario o llamada fetch de tipo POST, PUT, PATCH o DELETE
    puede apoyarse en este valor para pasar la validacion de seguridad.
 -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Icono de la página -->
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/favicon/favicon-96x96.png') }}">
<!--
        ===========================================================================
    VARIABLES GLOBALES PARA JAVASCRIPT
    ===========================================================================

    Se exponen dos valores en window para que cualquier script del frontend pueda
    saber idioma y prefijo de rutas sin volver a deducirlo:

    - appLocale
      Idioma activo de la vista actual.

    - appBasePath
      Prefijo de rutas para mantener enlaces en el idioma correcto.

    Estas variables se usan en modulos como carrusel, noticias, destinos, rutas y
    actividades para construir URLs y parametros de API de forma consistente.
    -->
    <script>
        window.appLocale = '{{ $locale }}';
        window.appBasePath = '{{ $basePath }}';
    </script>

    <!--
    ===========================================================================
    LOGICA DEL SELECTOR DE IDIOMA
    ===========================================================================

    Objetivo:
    - Sincronizar el valor visual del selector con el idioma real de la URL.
    - Al cambiar idioma, redirigir a la ruta equivalente en el otro idioma.

    Comportamiento:
    - Si estamos en /en/... y usuario cambia a es, se elimina el prefijo /en.
    - Si estamos en /... y usuario cambia a en, se añade el prefijo /en.
    - Se conserva el resto del path para no mandar al usuario siempre a inicio.

    Nota:
    - El selector esta en el componente de cabecera.
    - Si por cualquier motivo no existe ese elemento en una vista puntual,
      el script sale sin lanzar errores.
    -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var languageSelect = document.getElementById('idioma');
            if (!languageSelect) return;

            languageSelect.value = (window.appLocale === 'en') ? 'en' : 'es';

            languageSelect.addEventListener('change', function() {
                var currentPath = window.location.pathname || '/';
                var switchToEnglish = languageSelect.value === 'en';
                var logicalPath = currentPath.indexOf('/en') === 0 ? (currentPath.slice(3) || '/') : currentPath;

                if (!logicalPath.startsWith('/')) {
                    logicalPath = '/' + logicalPath;
                }

                var nextPath = switchToEnglish
                    ? '/en' + (logicalPath === '/' ? '' : logicalPath)
                    : logicalPath;

                window.location.href = nextPath;
            });
        });
    </script>

    <!--
    Carga de assets mediante Vite:
    - app.css contiene estilos globales y utilidades visuales.
    - app.js inicializa comportamientos base como menu movil y utilidades comunes.
    Se mantiene antes de Leaflet para conservar un orden estable de estilos y scripts.
    -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!--
      Hoja de estilos de Leaflet.
    Se incluye en el layout para que cualquier pagina con mapa tenga los estilos
    listos sin depender de cargas condicionales adicionales.
  -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/leaflet/dist/leaflet.css') }}" />

    <!--
      Script base de Leaflet y plugin GPX.
    Se cargan de forma global para que las paginas de rutas y detalle de rutas
    puedan usar las APIs de mapa sin errores de dependencias no resueltas.
 -->
    <script src="{{ asset('assets/vendor/leaflet/dist/leaflet.js') }}"></script>
    <!-- Cargamos gpx.js como módulo (usa import/export). Se registra L.GPX cuando Leaflet está disponible -->
    <script type="module" src="{{ asset('assets/vendor/leaflet/gpx.js') }}"></script>
</head>

<!-- 
Aquí definimos los estilos base del body:
    - bg-blanco-fondo: es un blanco roto, se usará como color de fondo
    - text-negro-profundo: es un negro suave, se empleará como color de texto
    - font-cuerpo: tipografía global (aplica 'Roboto')
    - flex: activa el flexbox
    - flex-col: direccion vertical en los elementos (header, main, footer) se apilan uno debajo del otro
    - min-h-screen: Obliga al body a ocupar el 100% de la pantalla

    Todas las clases con nombres no definidos en tailwind normal
    se encuentran en el archivo tailwind.config.js que está en la raíz
    del proyecto
 -->

<body class="bg-blanco-fondo text-negro-profundo font-cuerpo flex flex-col min-h-screen">
    <!-- 
    Componente de cabecera.
    Durante el render en servidor, Blade reemplaza esta etiqueta por el HTML
    final definido en el archivo del componente de header.
    El x-header no es una etiqueta html que se lea en el navegador
    solamente es una directiva de laravel Blade.
    Laravel borra este texto y pega el contenido de 
    header.blade.app
-->
    <x-header :basePath="$basePath" />

    <!-- 
        Zona principal de contenido.
    Cada vista hija inyecta aqui su seccion de contenido para reutilizar
    este layout sin duplicar cabecera ni pie.
    @yiel('content') es una directiva de blade
    sirve para tener el hueco vacio en el layout principal
    Le decimos que ahi hay contenido en la pagina, pero no 
    lo definimos
-->
    <main id="main-content" class="flex-grow">
        @yield('content')
    </main>

    <!-- 
        Componente de pie de pagina.
    Se reemplaza en servidor por el HTML del componente footer.
    El x-footer no es una etiqueta html que se lea en el navegador
    solamente es una directiva de laravel Blade.
    Laravel borra este texto y pega el contenido de 
    footer.blade.app
-->
    <x-footer :basePath="$basePath" />

    <!--
    Las páginas pueden inyectar scripts con @push('scripts') (ej. ruta-detalle
    con route-detail.js, página de rutas con map.js vía @@vite en la propia vista).
    -->
    @stack('scripts')
</body>

</html>