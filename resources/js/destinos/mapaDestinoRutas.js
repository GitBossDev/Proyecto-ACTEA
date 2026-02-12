/**
 * ═══════════════════════════════════════════════════════════════════════════
 * MÓDULO: MAPA DE RUTAS DE UN DESTINO (mapaDestinoRutas.js)
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * Se usa en la página /destinos/{slug} cuando el punto de interés tiene rutas
 * asociadas. destino-detail.js llama a mapaDestinoRutas.iniciar('destino-map', routeIds).
 *
 * - Crea un mapa Leaflet en el contenedor indicado.
 * - Para cada ID de ruta pide GET /api/routes/{id}/modal (gpx_url, nombre, imagen, etc.).
 * - Coloca un marcador en el inicio de cada ruta (color por dificultad).
 * - Al hacer click en un marcador: dibuja el track GPX de esa ruta y muestra la
 *   tarjeta (#destino-ruta-tarjeta) con nombre, imagen, dificultad, duración,
 *   distancia y enlace "Ver detalle completo".
 *
 * Requiere: L (Leaflet) y L.GPX cargados en el layout (igual que map.js).
 * IDs del DOM: #destino-map, #destino-ruta-tarjeta, #destino-tarjeta-img,
 * #btn-cerrar-destino-tarjeta, #destino-tarjeta-titulo, #destino-tarjeta-dificultad,
 * #destino-tarjeta-duracion, #destino-tarjeta-distancia, #btn-ver-detalle-destino-ruta.
 */

(function () {
    const L = typeof window !== 'undefined' ? window.L : undefined;

    const CENTRO_DEFECTO = [43.033, -4.387];
    const ZOOM_DEFECTO = 13;

    let mapa = null;
    let capaGpxActual = null;
    const cacheModal = {};

    /** Espera a que L.GPX esté definido (máximo ~5 s). */
    function esperarLGPX() {
        return new Promise((resolve) => {
            if (typeof L !== 'undefined' && typeof L.GPX !== 'undefined') {
                resolve();
                return;
            }
            let intentos = 0;
            const id = setInterval(() => {
                intentos++;
                if (typeof L !== 'undefined' && typeof L.GPX !== 'undefined') {
                    clearInterval(id);
                    resolve();
                    return;
                }
                if (intentos >= 100) clearInterval(id);
            }, 50);
        });
    }

    /** GET /api/routes/{id}/modal → data o null. */
    async function fetchModalRuta(id) {
        if (cacheModal[id]) return cacheModal[id];
        try {
            const lang = typeof window.appLocale === 'string' ? window.appLocale : 'es';
            const res = await fetch(`/api/routes/${id}/modal?lang=` + encodeURIComponent(lang));
            if (!res.ok) return null;
            const json = await res.json();
            const data = json.data || null;
            if (data) cacheModal[id] = data;
            return data;
        } catch {
            return null;
        }
    }

    function formatearDuracion(minutos) {
        if (minutos == null) return '';
        const h = Math.floor(minutos / 60);
        const m = minutos % 60;
        return m > 0 ? `${h}h ${m}m` : `${h}h`;
    }

    /** Iconos por dificultad (mismos que map.js). */
    const iconosPorDificultad = (function () {
        if (typeof L === 'undefined') return {};
        return {
            facil: L.divIcon({
                className: 'custom-marker',
                html: '<div class="w-8 h-8 rounded-full border-2 border-white shadow-lg bg-verde-bosque"></div>',
                iconSize: [32, 32],
                iconAnchor: [16, 16],
            }),
            moderada: L.divIcon({
                className: 'custom-marker',
                html: '<div class="w-8 h-8 rounded-full border-2 border-white shadow-lg bg-red-500"></div>',
                iconSize: [32, 32],
                iconAnchor: [16, 16],
            }),
            dificil: L.divIcon({
                className: 'custom-marker',
                html: '<div class="w-8 h-8 rounded-full border-2 border-white shadow-lg bg-negro-profundo"></div>',
                iconSize: [32, 32],
                iconAnchor: [16, 16],
            }),
        };
    })();

    function abrirTarjeta(modal) {
        const elTarjeta = document.getElementById('destino-ruta-tarjeta');
        if (!elTarjeta) return;

        const setText = (id, text) => {
            const el = document.getElementById(id);
            if (el) el.textContent = text ?? '';
        };

        setText('destino-tarjeta-titulo', modal.name || '');
        setText('destino-tarjeta-dificultad', (modal.difficulty || '').toUpperCase());
        setText('destino-tarjeta-duracion', formatearDuracion(modal.duration_minutes));
        setText('destino-tarjeta-distancia', modal.distance_km != null ? modal.distance_km + ' km' : '');

        const elImg = document.getElementById('destino-tarjeta-img');
        if (elImg) {
            elImg.src = modal.image_preview || '';
            elImg.alt = modal.name || 'Ruta';
        }

        const elBtn = document.getElementById('btn-ver-detalle-destino-ruta');
        if (elBtn) {
            const base = typeof window.appBasePath === 'string' ? window.appBasePath : '';
            elBtn.href = modal.slug ? base + '/rutas/' + encodeURIComponent(modal.slug) : '#';
            elBtn.style.display = modal.slug ? '' : 'none';
        }

        elTarjeta.classList.remove('hidden');
    }

    function cerrarTarjeta() {
        const elTarjeta = document.getElementById('destino-ruta-tarjeta');
        if (elTarjeta) elTarjeta.classList.add('hidden');
        if (capaGpxActual && mapa && mapa.hasLayer(capaGpxActual)) {
            mapa.removeLayer(capaGpxActual);
        }
        capaGpxActual = null;
    }

    /**
     * Inicializa el mapa de rutas del destino.
     * @param {string} containerId - ID del div del mapa (ej. 'destino-map')
     * @param {number[]} routeIds - Array de IDs de rutas (desde related_routes del POI)
     */
    async function iniciar(containerId, routeIds) {
        if (typeof L === 'undefined') return;
        const container = document.getElementById(containerId);
        if (!container || !Array.isArray(routeIds) || routeIds.length === 0) return;

        await esperarLGPX();

        mapa = L.map(containerId).setView(CENTRO_DEFECTO, ZOOM_DEFECTO);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
        }).addTo(mapa);

        const modales = await Promise.all(routeIds.map((id) => fetchModalRuta(id)));
        const validos = modales.filter((m) => m && (m.start_latitude != null && m.start_longitude != null));

        const bounds = [];

        validos.forEach((modal) => {
            const lat = modal.start_latitude;
            const lng = modal.start_longitude;
            const icono = iconosPorDificultad[modal.difficulty] || iconosPorDificultad.moderada;
            const marcador = L.marker([lat, lng], { icon: icono }).addTo(mapa);
            bounds.push([lat, lng]);

            marcador.on('click', async function (e) {
                e.originalEvent?.stopPropagation?.();
                if (capaGpxActual && mapa.hasLayer(capaGpxActual)) {
                    mapa.removeLayer(capaGpxActual);
                    capaGpxActual = null;
                }
                if (modal.gpx_url && typeof L.GPX !== 'undefined') {
                    capaGpxActual = new L.GPX(modal.gpx_url, {
                        async: true,
                        marker_options: {
                            startIconUrl: null,
                            endIconUrl: null,
                            shadowUrl: null,
                        },
                        polyline_options: {
                            color: '#008071',
                            weight: 4,
                            opacity: 0.8,
                        },
                    });
                    capaGpxActual.on('loaded', function () {
                        mapa.fitBounds(capaGpxActual.getBounds(), { padding: [20, 20], maxZoom: 15 });
                    });
                    capaGpxActual.on('error', function () {
                        if (capaGpxActual && mapa.hasLayer(capaGpxActual)) {
                            mapa.removeLayer(capaGpxActual);
                        }
                        capaGpxActual = null;
                    });
                    capaGpxActual.addTo(mapa);
                }
                abrirTarjeta(modal);
            });
        });

        if (bounds.length > 0) {
            mapa.fitBounds(bounds, { padding: [30, 30], maxZoom: 13 });
        }

        const btnCerrar = document.getElementById('btn-cerrar-destino-tarjeta');
        if (btnCerrar) {
            btnCerrar.addEventListener('click', cerrarTarjeta);
        }
    }

    window.mapaDestinoRutas = {
        iniciar,
    };
})();
