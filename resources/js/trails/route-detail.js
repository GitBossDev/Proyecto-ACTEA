/**
 * ═══════════════════════════════════════════════════════════════════════════
 * MÓDULO: DETALLE DE RUTA (route-detail.js)
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * Se carga solo en la página /rutas/{slug} (ruta-detalle.blade.php). Al cargar
 * la página, lee el slug del data-slug del contenedor #ruta-page y hace una
 * petición GET /api/routes/{slug}. Con la respuesta rellena el artículo
 * #ruta-detail (título, imagen, estadísticas, descripción, enlaces PDF/GPX,
 * puntos de interés), muestra el mapa de detalle si hay gpx_url e inicializa
 * el mapa (mapaDetalleRuta.js), y oculta el spinner #ruta-loading.
 *
 * IDs del DOM esperados (en ruta-detalle.blade.php):
 *   #ruta-page (data-slug), #ruta-loading, #ruta-detail,
 *   #ruta-detail-map-wrap, #ruta-detail-map,
 *   #ruta-titulo, #ruta-imagen, #ruta-distancia, #ruta-duracion, #ruta-dificultad,
 *   #ruta-elevacion-wrap, #ruta-elevacion, #ruta-descripcion, #ruta-descargas,
 *   #ruta-pdf-link, #ruta-gpx-link, #ruta-pois, #ruta-pois-list.
 */

import { iniciarMapaDetalleRuta } from './mapaDetalleRuta.js';

document.addEventListener('DOMContentLoaded', async () => {
    const container = document.getElementById('ruta-page');
    if (!container) return;

    const slug = container.dataset.slug;
    const loading = document.getElementById('ruta-loading');
    const detail = document.getElementById('ruta-detail');

    const titleEl = document.getElementById('ruta-titulo');
    const imgEl = document.getElementById('ruta-imagen');
    const distanciaEl = document.getElementById('ruta-distancia');
    const duracionEl = document.getElementById('ruta-duracion');
    const dificultadEl = document.getElementById('ruta-dificultad');
    const elevacionWrap = document.getElementById('ruta-elevacion-wrap');
    const elevacionEl = document.getElementById('ruta-elevacion');
    const descripcionEl = document.getElementById('ruta-descripcion');
    const descargasEl = document.getElementById('ruta-descargas');
    const pdfLink = document.getElementById('ruta-pdf-link');
    const gpxLink = document.getElementById('ruta-gpx-link');
    const comoLlegarLink = document.getElementById('ruta-como-llegar');
    const poisSection = document.getElementById('ruta-pois');
    const poisList = document.getElementById('ruta-pois-list');

    /** Formatea duración en minutos a "Xh Ym" o "Xh" si los minutos son 0. */
    function formatDuration(minutes) {
        if (minutes == null) return '--';
        const h = Math.floor(minutes / 60);
        const m = minutes % 60;
        return m > 0 ? `${h}h ${m}m` : `${h}h`;
    }

    /**
     * Rellena todos los elementos del detalle con los datos de la API.
     * Muestra/oculta bloques según haya elevación, PDF, GPX o puntos de interés.
     * Primero oculta #ruta-loading y muestra #ruta-detail (para que el contenedor del mapa tenga tamaño);
     * luego, si hay gpx_url, muestra el wrap del mapa e inicializa el mapa de detalle.
     */
    function render(data) {
        if (!data) {
            loading.innerHTML = '<p class="text-red-500 font-bold">No se encontró la ruta.</p>';
            return;
        }

        titleEl.textContent = data.name || '';
        imgEl.src = data.image?.url || data.image?.preview_url || '';
        imgEl.alt = data.name || 'Ruta';

        if (distanciaEl) distanciaEl.textContent = data.distance_km != null ? `${data.distance_km} km` : '-- km';
        if (duracionEl) duracionEl.textContent = formatDuration(data.duration_minutes);
        if (dificultadEl) dificultadEl.textContent = (data.difficulty || '').toUpperCase() || '--';

        if (data.elevation_positive != null && elevacionEl && elevacionWrap) {
            elevacionEl.textContent = `${data.elevation_positive} m`;
            elevacionWrap.classList.remove('hidden');
        } else if (elevacionWrap) {
            elevacionWrap.classList.add('hidden');
        }

        if (descripcionEl) {
            descripcionEl.innerHTML = data.description || '<p>Sin descripción.</p>';
        }

        let hasDescargas = false;
        if (data.pdf_url && pdfLink) {
            pdfLink.href = data.pdf_url;
            pdfLink.classList.remove('hidden');
            hasDescargas = true;
        } else if (pdfLink) {
            pdfLink.classList.add('hidden');
        }
        if (data.gpx_url && gpxLink) {
            gpxLink.href = data.gpx_url;
            gpxLink.classList.remove('hidden');
            hasDescargas = true;
        } else if (gpxLink) {
            gpxLink.classList.add('hidden');
        }
        if (comoLlegarLink) {
            const lat = data.start_latitude;
            const lng = data.start_longitude;
            const mapsUrl = data.google_maps_url
                || (lat != null && lng != null ? `https://www.google.com/maps/dir/?api=1&destination=${lat},${lng}` : null);
            if (mapsUrl) {
                comoLlegarLink.href = mapsUrl;
                comoLlegarLink.classList.remove('hidden');
                hasDescargas = true;
            } else {
                comoLlegarLink.classList.add('hidden');
            }
        }
        if (descargasEl) {
            descargasEl.classList.toggle('hidden', !hasDescargas);
        }

        const pois = data.points_of_interest || [];
        if (pois.length > 0 && poisSection && poisList) {
            poisList.innerHTML = '';
            pois.forEach((poi) => {
                const card = document.createElement('a');
                const base = typeof window.appBasePath === 'string' ? window.appBasePath : '';
                card.href = base + '/destinos/' + encodeURIComponent(poi.slug || '');
                card.className = 'block group bg-white rounded-xl shadow-lg overflow-hidden transition-all duration-300 hover:-translate-y-2 hover:shadow-2xl flex flex-col h-full';
                const imgHtml = poi.image_preview 
                    ? `<div class="relative aspect-video overflow-hidden"><img src="${poi.image_preview}" alt="${(poi.name || '').replace(/"/g, '&quot;')}" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110"></div>` 
                    : '';
                card.innerHTML = `${imgHtml}<div class="p-6 flex flex-col flex-grow"><h3 class="font-titulos text-3xl font-bold text-verde-bosque mb-3 line-clamp-2">${(poi.name || '').replace(/</g, '&lt;')}</h3><div class="mt-auto"><span class="block w-full text-center bg-verde-bosque text-white font-bold py-3 px-6 rounded-full uppercase tracking-wide text-xs md:text-sm transition-all duration-300 shadow-md hover:shadow-lg border-2 border-verde-bosque hover:bg-white hover:text-verde-bosque">Ver destino completo</span></div></div>`;
                poisList.appendChild(card);
            });
            poisSection.classList.remove('hidden');
        } else if (poisSection) {
            poisSection.classList.add('hidden');
        }

        loading.classList.add('hidden');
        detail.classList.remove('hidden');

        const mapWrap = document.getElementById('ruta-detail-map-wrap');
        if (data.gpx_url && mapWrap) {
            mapWrap.classList.remove('hidden');
            iniciarMapaDetalleRuta(
                data.gpx_url,
                data.start_latitude,
                data.start_longitude
            );
        }
    }

    /* Petición a la API; en éxito se pasa json.data (o json) a render; en error se muestra mensaje en #ruta-loading. */
    try {
        const lang = typeof window.appLocale === 'string' ? window.appLocale : 'es';
        const res = await fetch(`/api/routes/${encodeURIComponent(slug)}?lang=` + encodeURIComponent(lang));
        if (res.ok) {
            const json = await res.json();
            render(json.data || json);
            return;
        }
        if (res.status === 404) {
            loading.innerHTML = '<p class="text-red-500 font-bold">Ruta no encontrada (404).</p>';
        } else {
            loading.innerHTML = '<p class="text-red-500 font-bold">Error al cargar la ruta.</p>';
        }
    } catch (err) {
        console.error('route-detail:', err);
        loading.innerHTML = '<p class="text-red-500 font-bold">Error de conexión.</p>';
    }
});
