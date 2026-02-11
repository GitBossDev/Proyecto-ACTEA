/**
 * ═══════════════════════════════════════════════════════════════════════════
 * MÓDULO: DETALLE DE DESTINO (PUNTO DE INTERÉS) - destino-detail.js
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * Se carga solo en la página /destinos/{slug} (destinos-detalle.blade.php).
 * Al cargar la página, lee el slug del data-slug del contenedor #destino-page
 * y hace una petición GET /api/points-of-interest/{slug}. Con la respuesta
 * rellena el artículo #destino-detail (imagen, título, descripción, audio,
 * YouTube, listado de rutas asociadas). Si hay rutas asociadas, muestra el
 * mapa y llama al módulo mapaDestinoRutas para dibujar los tracks.
 *
 * API consumida:
 *   - GET /api/points-of-interest/{slug}  → detalle del POI y related_routes.
 *
 * IDs del DOM esperados (en destinos-detalle.blade.php):
 *   #destino-page (data-slug), #destino-loading, #destino-detail,
 *   #destino-imagen, #destino-titulo, #destino-descripcion,
 *   #destino-audio-wrap, #destino-audio, #destino-youtube-wrap, #destino-youtube-embed,
 *   #destino-map-wrap, #destino-map, #destino-rutas-wrap, #destino-rutas-list,
 *   #destino-rutas-empty, #destino-ruta-card-template.
 */

document.addEventListener('DOMContentLoaded', async function () {
    const container = document.getElementById('destino-page');
    if (!container) return;

    const slug = container.dataset.slug;
    const loading = document.getElementById('destino-loading');
    const detail = document.getElementById('destino-detail');

    const imgEl = document.getElementById('destino-imagen');
    const titleEl = document.getElementById('destino-titulo');
    const descripcionEl = document.getElementById('destino-descripcion');
    const audioWrap = document.getElementById('destino-audio-wrap');
    const audioEl = document.getElementById('destino-audio');
    const ytWrap = document.getElementById('destino-youtube-wrap');
    const ytEmbed = document.getElementById('destino-youtube-embed');
    const mapWrap = document.getElementById('destino-map-wrap');
    const mapEl = document.getElementById('destino-map');
    const rutasList = document.getElementById('destino-rutas-list');
    const rutasEmpty = document.getElementById('destino-rutas-empty');
    const rutaCardTemplate = document.getElementById('destino-ruta-card-template');

    /**
     * Rellena todos los elementos del detalle con los datos de la API.
     * Muestra u oculta bloques según haya audio, YouTube o rutas asociadas.
     * Si hay rutas, muestra el mapa y llama a mapaDestinoRutas.iniciar().
     */
    function render(data) {
        if (!data) {
            loading.innerHTML = '<p class="text-red-500 font-bold">No se encontró el destino.</p>';
            return;
        }

        if (imgEl) {
            imgEl.src = data.image?.url || data.image?.preview_url || '';
            imgEl.alt = data.name || 'Destino';
        }
        if (titleEl) titleEl.textContent = data.name || '';

        if (descripcionEl) {
            descripcionEl.innerHTML = data.description || '<p>Sin descripción.</p>';
        }

        if (data.audio_url && audioWrap && audioEl) {
            audioEl.src = data.audio_url;
            audioWrap.classList.remove('hidden');
        } else if (audioWrap) {
            audioWrap.classList.add('hidden');
        }

        if (data.youtube_url && ytWrap && ytEmbed) {
            try {
                const url = new URL(data.youtube_url);
                let videoId = url.searchParams.get('v') || url.pathname.split('/').filter(Boolean).pop();
                if (videoId) {
                    ytEmbed.innerHTML = '<iframe class="w-full h-full" src="https://www.youtube.com/embed/' + videoId + '" title="Vídeo" frameborder="0" allowfullscreen></iframe>';
                    ytWrap.classList.remove('hidden');
                } else {
                    ytWrap.classList.add('hidden');
                }
            } catch (e) {
                ytWrap.classList.add('hidden');
            }
        } else if (ytWrap) {
            ytWrap.classList.add('hidden');
        }

        const rutas = Array.isArray(data.related_routes) ? data.related_routes : [];

        if (rutasList) {
            rutasList.innerHTML = '';
            if (rutasEmpty) rutasEmpty.classList.add('hidden');

            if (rutas.length === 0) {
                if (rutasEmpty) rutasEmpty.classList.remove('hidden');
            } else {
                rutas.forEach(function (r) {
                    const clone = rutaCardTemplate.content.cloneNode(true);
                    const card = clone.querySelector('.destino-ruta-card');
                    const img = clone.querySelector('.destino-ruta-img');
                    const name = clone.querySelector('.destino-ruta-name');
                    if (card) card.href = (typeof window.appBasePath === 'string' ? window.appBasePath : '') + '/rutas/' + encodeURIComponent(r.slug || '');
                    if (img) {
                        img.src = r.preview_image || '';
                        img.alt = r.name || '';
                    }
                    if (name) name.textContent = r.name || '';
                    rutasList.appendChild(clone);
                });
            }
        }

        if (mapWrap && rutas.length > 0 && mapEl) {
            mapWrap.classList.remove('hidden');
            if (typeof window.mapaDestinoRutas !== 'undefined' && typeof window.mapaDestinoRutas.iniciar === 'function') {
                const routeIds = rutas.map(function (r) { return r.id; }).filter(Boolean);
                window.mapaDestinoRutas.iniciar('destino-map', routeIds);
            }
        } else if (mapWrap) {
            mapWrap.classList.add('hidden');
        }

        loading.classList.add('hidden');
        detail.classList.remove('hidden');
    }

    try {
        const lang = typeof window.appLocale === 'string' ? window.appLocale : 'es';
        const res = await fetch('/api/points-of-interest/' + encodeURIComponent(slug) + '?lang=' + encodeURIComponent(lang), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });

        if (res.ok) {
            const json = await res.json();
            render(json.data || json);
            return;
        }
        if (res.status === 404) {
            loading.innerHTML = '<p class="text-red-500 font-bold">Destino no encontrado (404).</p>';
        } else {
            loading.innerHTML = '<p class="text-red-500 font-bold">Error al cargar el destino.</p>';
        }
    } catch (err) {
        console.error('destino-detail.js:', err);
        loading.innerHTML = '<p class="text-red-500 font-bold">Error de conexión.</p>';
    }
});
