<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alto Campoo Todo El Año</title>
<!-- Icono de la página -->
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/favicon/favicon-96x96.png') }}">
    <!-- Esto sirve para importar el css y el javaScript con vite -->
     <!-- IMPORTANTE TENERLO ANTES DE LEAFLET -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Leaflet, hoja de estilos -->
    <link rel="stylesheet" href="{{ asset('assets/vendor/leaflet/dist/leaflet.css') }}" />
    <!-- Leaflet, javaScript -->
    <script src="{{ asset('assets/vendor/leaflet/dist/leaflet.js') }}"></script>
    <!-- Leaflet, gpx.js -->
    <script src="{{ asset('assets/vendor/leaflet/gpx.js') }}"></script>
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
El x-header no es una etiqueta html que se lea en el navegador
solamente es una directiva de laravel Blade.
Laravel borra este texto y pega el contenido de 
header.blade.app
-->
    <x-header />

    <!-- 
@yiel('content') es una directiva de blade
sirve para tener el hueco vacio en el layout principal
Le decimos que ahi hay contenido en la pagina, pero no 
lo definimos
-->
    <main id="main-content" class="flex-grow">
        @yield('content')
    </main>

<!-- 
El x-footer no es una etiqueta html que se lea en el navegador
solamente es una directiva de laravel Blade.
Laravel borra este texto y pega el contenido de 
footer.blade.app
-->
    <x-footer />
</body>

</html>