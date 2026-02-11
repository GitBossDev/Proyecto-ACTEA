import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

/**
 * Entry points: cada ruta debe estar aquí si se usa en @vite() en alguna vista.
 *
 * Mapas (no confundir):
 * - mapaDetalleRuta.js (trails): NO va como entry. Lo importa route-detail.js
 *   y se empaqueta con él. Uso: página /rutas/{slug} (un solo GPX + ubicación usuario).
 * - mapaDestinoRutas.js (destinos): SÍ va como entry. Se carga explícitamente
 *   en destinos-detalle.blade.php antes que destino-detail.js. Uso: página
 *   /destinos/{slug} (varias rutas, marcadores, tarjeta al hacer click).
 */
export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                // Inicio: carrusel de rutas destacadas (GET /api/routes/featured + POST /rutas/{slug}/view)
                'resources/js/carrousel-rutas.js',
                // Trails: map.js (listado /rutas), route-detail.js (detalle /rutas/{slug}; incluye mapaDetalleRuta.js)
                'resources/js/trails/map.js',
                'resources/js/trails/route-detail.js',
                // Destinos
                'resources/js/destinos/destinos.js',
                'resources/js/destinos/destino-detail.js',
                'resources/js/destinos/mapaDestinoRutas.js',
                // News, FAQ, Activities (usados en @vite() en sus vistas)
                'resources/js/news/news.js',
                'resources/js/news/news-detail.js',
                'resources/js/faq/faq.js',
                'resources/js/activities/activities.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    build: {
        manifest: true,
        outDir: 'public/build',
        rollupOptions: {
            output: {
                manualChunks: undefined,
            },
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});