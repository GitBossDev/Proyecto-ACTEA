/**
 * ═══════════════════════════════════════════════════════════════════════════
 * MÓDULO: MAPA DE RUTAS / SENDEROS (map.js)
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * Se carga solo en la página /rutas (rutas.blade.php). Requiere que existan
 * L (Leaflet) y L.GPX en el layout antes de ejecutarse (ver app.blade.php).
 *
 * API consumida:
 *   - GET /api/routes         → listado para marcadores (id, name, start_latitude,
 *                               start_longitude, difficulty, duration_minutes, etc.)
 *   - GET /api/routes/{id}/modal → detalle para tarjeta y URL del GPX (solo al hacer
 *                               click en un marcador)
 *
 * Funcionalidad principal:
 *   - Inicializa el mapa Leaflet centrado en Alto Campoo.
 *   - Carga rutas y coloca un marcador por ruta; color según dificultad (verde/rojo/negro).
 *   - Al hacer click en un marcador: pide el modal, dibuja el track GPX en el mapa
 *     y muestra una tarjeta compacta en la esquina superior derecha con nombre,
 *     imagen, dificultad, duración, distancia y enlace "Ver Detalle Completo".
 *   - Cerrar tarjeta: botón X o click/tap corto en el mapa. Si el usuario arrastra
 *     el mapa (pan), no se cierra la tarjeta (detección click vs arrastre en desktop y móvil).
 *   - Filtros por dificultad y duración se aplican en cliente sin nueva petición.
 *   - Geolocalización: se añade un marcador azul "Tu ubicación" sin abrir el popup
 *     automáticamente para no tapar el mapa.
 *
 * IDs del DOM esperados (en rutas.blade.php): #map, #ruta-tarjeta, #tarjeta-titulo,
 * #tarjeta-img, #tarjeta-dificultad, #tarjeta-duracion, #tarjeta-distancia,
 * #btn-cerrar-tarjeta, #btn-ver-detalle-ruta, #filtro-dificultad, #filtro-duracion,
 * #btn-reset-filters.
 */

/** Umbral en píxeles: si el puntero se mueve más de esto entre mousedown/touchstart y click/touchend, se considera "arrastre" y no se cierra la tarjeta. */
const DRAG_THRESHOLD_PX = 5;

/** Instancia del mapa Leaflet (se crea en iniciarMapa). */
let mapa = null;
/** Listado completo de rutas devuelto por GET /api/routes (para filtros en cliente). */
let arrRutasCompletas = [];
/** Mapa id_ruta -> marcador Leaflet (para mostrar/ocultar según filtros). */
let objMarcadores = {};
/** Capa del track GPX actual (una sola a la vez); se elimina al cerrar la tarjeta o al elegir otra ruta. */
let capaGpxActual = null;

/** Coordenadas del puntero al iniciar pulsación (ratón o touch); sirven para detectar si hubo arrastre. */
let mapDragStartX = 0;
let mapDragStartY = 0;
/** true si entre mousedown y click (o touchstart y touchend) el puntero se movió más de DRAG_THRESHOLD_PX. */
let mapWasDragged = false;
/** true mientras el botón del ratón está pulsado sobre el contenedor del mapa (para mousemove). */
let mouseDownOnMap = false;
let touchStartX = 0;
let touchStartY = 0;

/** Inicializa el mapa Leaflet en el div #map (centro aproximado Alto Campoo, zoom 13). */
function iniciarMapa() {
    mapa = L.map('map').setView([43.033, -4.387], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
    }).addTo(mapa);
}

/**
 * Carga el listado de rutas desde GET /api/routes (respuesta: { data: [...], meta }).
 * Rellena arrRutasCompletas y llama a manejadorGlobalMarcadores para dibujar los marcadores.
 */
async function cargarRutas() {
    try {
        const lang = typeof window.appLocale === 'string' ? window.appLocale : 'es';
        const respuesta = await fetch('/api/routes?lang=' + encodeURIComponent(lang));
        if (!respuesta.ok) {
            throw new Error('Error al cargar rutas');
        }
        const json = await respuesta.json();
        arrRutasCompletas = Array.isArray(json.data) ? json.data : [];
        manejadorGlobalMarcadores(arrRutasCompletas);
    } catch (err) {
        console.error('Error cargando rutas:', err);
    }
}

/**
 * Iconos de marcador por dificultad (colores corporativos: verde = fácil, rojo = moderada, negro = difícil).
 * La API devuelve difficulty como 'facil'|'moderada'|'dificil'; se usan como clave en iconosMarcadorPorDificultad.
 */
const divIconoFacil = L.divIcon({
    className: 'custom-marker',
    html: '<div class="w-8 h-8 rounded-full border-2 border-white shadow-lg bg-verde-montania"></div>',
    iconSize: [32, 32],
    iconAnchor: [16, 16],
});

const divIconoMedia = L.divIcon({
    className: 'custom-marker',
    html: '<div class="w-8 h-8 rounded-full border-2 border-white shadow-lg bg-yellow-500"></div>',
    iconSize: [32, 32],
    iconAnchor: [16, 16],
});

const divIconoDificil = L.divIcon({
    className: 'custom-marker',
    html: '<div class="w-8 h-8 rounded-full border-2 border-white shadow-lg bg-red-500"></div>',
    iconSize: [32, 32],
    iconAnchor: [16, 16],
});

const iconosMarcadorPorDificultad = {
    facil: divIconoFacil,
    moderada: divIconoMedia,
    dificil: divIconoDificil,
};

/**
 * Obtiene datos del modal (incluye gpx_url) para una ruta por ID.
 * @returns {Promise<object|null>} data del modal o null
 */
async function fetchModalRuta(id) {
    try {
        const lang = typeof window.appLocale === 'string' ? window.appLocale : 'es';
        const res = await fetch(`/api/routes/${id}/modal?lang=` + encodeURIComponent(lang));
        if (!res.ok) return null;
        const json = await res.json();
        return json.data || null;
    } catch {
        return null;
    }
}

/**
 * Formatea duración en minutos a "Xh Ym".
 */
function formatearDuracion(minutos) {
    if (minutos == null) return '';
    const h = Math.floor(minutos / 60);
    const m = minutos % 60;
    return m > 0 ? `${h}h ${m}m` : `${h}h`;
}

/**
 * Elimina todos los marcadores actuales y crea uno por cada ruta en arrRutas.
 * Cada marcador al hacer click: pide GET /api/routes/{id}/modal, dibuja el GPX y abre la tarjeta.
 */
function manejadorGlobalMarcadores(arrRutas) {
    Object.values(objMarcadores).forEach((marcador) => {
        if (mapa.hasLayer(marcador)) {
            mapa.removeLayer(marcador);
        }
    });
    objMarcadores = {};

    arrRutas.forEach((objRuta) => {
        const lat = objRuta.start_latitude;
        const lng = objRuta.start_longitude;
        if (lat == null || lng == null) return;

        const icono = iconosMarcadorPorDificultad[objRuta.difficulty] || divIconoMedia;
        const marcador = L.marker([lat, lng], { icon: icono }).addTo(mapa);

        marcador.on('click', async function (e) {
            e.originalEvent?.stopPropagation?.();
            const modal = await fetchModalRuta(objRuta.id);
            if (!modal) return;

            if (capaGpxActual) {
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
                    mapa.fitBounds(capaGpxActual.getBounds());
                });
                capaGpxActual.on('error', function () {
                    if (capaGpxActual && mapa.hasLayer(capaGpxActual)) {
                        mapa.removeLayer(capaGpxActual);
                    }
                    capaGpxActual = null;
                });
                capaGpxActual.addTo(mapa);
            }

            abrirTarjetaRuta(modal, objRuta);
        });

        objMarcadores[objRuta.id] = marcador;
    });
}

/**
 * Rellena y muestra la tarjeta de detalle.
 * @param {object|null} modal - Respuesta de GET /api/routes/{id}/modal (data)
 * @param {object} listItem - Objeto del listado (id, name, difficulty, duration_minutes, etc.)
 */
function abrirTarjetaRuta(modal, listItem) {
    const elTarjeta = document.getElementById('ruta-tarjeta');
    if (!elTarjeta) return;

    const rellenarTexto = (id, texto) => {
        const el = document.getElementById(id);
        if (el) el.textContent = texto ?? '';
    };

    const nombre = modal?.name ?? listItem?.name ?? '';
    const dificultad = (modal?.difficulty ?? listItem?.difficulty ?? '').toUpperCase();
    const duracion = modal?.duration_minutes != null
        ? formatearDuracion(modal.duration_minutes)
        : (listItem?.duration_minutes != null ? formatearDuracion(listItem.duration_minutes) : '');
    const distancia = (modal?.distance_km ?? listItem?.distance_km) != null
        ? (modal?.distance_km ?? listItem?.distance_km) + ' km'
        : '';
    const slug = modal?.slug ?? listItem?.slug ?? '';

    rellenarTexto('tarjeta-titulo', nombre);
    rellenarTexto('tarjeta-descripcion', ''); // El listado/modal no incluye descripción larga; la página de detalle sí
    rellenarTexto('tarjeta-dificultad', dificultad);
    rellenarTexto('tarjeta-duracion', duracion);
    rellenarTexto('tarjeta-distancia', distancia);

    const elImg = document.getElementById('tarjeta-img');
    if (elImg) {
        elImg.src = modal?.image_preview ?? '';
        elImg.alt = nombre || 'Imagen Ruta';
    }

    const elBtnDetalle = document.getElementById('btn-ver-detalle-ruta');
    if (elBtnDetalle) {
        const base = typeof window.appBasePath === 'string' ? window.appBasePath : '';
        elBtnDetalle.href = slug ? base + '/rutas/' + encodeURIComponent(slug) : '#';
        elBtnDetalle.style.display = slug ? '' : 'none';
    }

    elTarjeta.classList.remove('hidden');
}

function cerrarTarjetaRuta() {
    const elTarjeta = document.getElementById('ruta-tarjeta');
    if (elTarjeta) elTarjeta.classList.add('hidden');
    if (capaGpxActual && mapa.hasLayer(capaGpxActual)) {
        mapa.removeLayer(capaGpxActual);
    }
    capaGpxActual = null;
}

function aplicarFiltrosCliente() {
    const strDificultad = document.getElementById('filtro-dificultad')?.value || 'todas';
    const strDuracion = document.getElementById('filtro-duracion')?.value || 'todas';

    arrRutasCompletas.forEach((objRuta) => {
        const marcador = objMarcadores[objRuta.id];
        if (!marcador) return;

        let mostrar = true;
        if (strDificultad !== 'todas' && objRuta.difficulty !== strDificultad) {
            mostrar = false;
        }
        if (strDuracion !== 'todas') {
            const min = objRuta.duration_minutes ?? 0;
            if (strDuracion === 'corta' && min >= 120) mostrar = false;
            else if (strDuracion === 'media' && (min < 120 || min > 240)) mostrar = false;
            else if (strDuracion === 'larga' && min <= 240) mostrar = false;
        }

        if (mostrar) {
            marcador.addTo(mapa);
        } else {
            mapa.removeLayer(marcador);
        }
    });
}

function reiniciarFiltros() {
    const elDificultad = document.getElementById('filtro-dificultad');
    const elDuracion = document.getElementById('filtro-duracion');
    if (elDificultad) elDificultad.value = 'todas';
    if (elDuracion) elDuracion.value = 'todas';

    arrRutasCompletas.forEach((objRuta) => {
        const marcador = objMarcadores[objRuta.id];
        if (marcador && !mapa.hasLayer(marcador)) {
            marcador.addTo(mapa);
        }
    });
}

function anadirUbicacionUsuario() {
    if (!navigator.geolocation) return;
    navigator.geolocation.getCurrentPosition(
        (pos) => {
            const { latitude, longitude } = pos.coords;
            const icono = L.divIcon({
                className: 'user-location-marker',
                html: '<div class="w-4 h-4 bg-blue-600 rounded-full border-2 border-white shadow-lg pulse"></div>',
                iconSize: [16, 16],
                iconAnchor: [8, 8],
            });
            L.marker([latitude, longitude], { icon: icono })
                .addTo(mapa)
                .bindPopup('Tu ubicación');
            // No abrir popup automáticamente para no tapar el mapa; el usuario puede hacer click en el marcador
        },
        () => {}
    );
}

/**
 * Configura listeners: filtros (dificultad, duración, reset), botón cerrar tarjeta,
 * stopPropagation en la tarjeta, y en el contenedor del mapa la lógica de
 * "click corto cierra tarjeta / arrastre no cierra" (mouse y touch).
 */
function configurarEventosFiltros() {
    const elFiltroDificultad = document.getElementById('filtro-dificultad');
    const elFiltroDuracion = document.getElementById('filtro-duracion');
    const elBtnReset = document.getElementById('btn-reset-filters');
    if (elFiltroDificultad) elFiltroDificultad.addEventListener('change', aplicarFiltrosCliente);
    if (elFiltroDuracion) elFiltroDuracion.addEventListener('change', aplicarFiltrosCliente);
    if (elBtnReset) elBtnReset.addEventListener('click', reiniciarFiltros);

    const elBtnCerrar = document.getElementById('btn-cerrar-tarjeta');
    if (elBtnCerrar) elBtnCerrar.addEventListener('click', cerrarTarjetaRuta);

    const elTarjeta = document.getElementById('ruta-tarjeta');
    if (elTarjeta) elTarjeta.addEventListener('click', function (e) { e.stopPropagation(); });

    const mapContainer = mapa ? mapa.getContainer() : null;
    if (mapContainer) {
        /* Detección click vs arrastre: guardamos posición al pulsar y al mover marcamos mapWasDragged;
           en click/touchend solo cerramos la tarjeta si !mapWasDragged. */
        mapContainer.addEventListener('mousedown', function (e) {
            mouseDownOnMap = true;
            mapDragStartX = e.clientX;
            mapDragStartY = e.clientY;
            mapWasDragged = false;
        });
        mapContainer.addEventListener('touchstart', function (e) {
            if (e.touches.length) {
                touchStartX = e.touches[0].clientX;
                touchStartY = e.touches[0].clientY;
                mapWasDragged = false;
            }
        }, { passive: true });
        mapContainer.addEventListener('touchmove', function (e) {
            if (e.touches.length && (Math.abs(e.touches[0].clientX - touchStartX) > DRAG_THRESHOLD_PX || Math.abs(e.touches[0].clientY - touchStartY) > DRAG_THRESHOLD_PX)) {
                mapWasDragged = true;
            }
        }, { passive: true });
        mapContainer.addEventListener('touchend', function (e) {
            const tarjeta = document.getElementById('ruta-tarjeta');
            if (!tarjeta || tarjeta.classList.contains('hidden') || mapWasDragged) return;
            const touch = e.changedTouches && e.changedTouches[0];
            if (touch) {
                const el = document.elementFromPoint(touch.clientX, touch.clientY);
                if (el && !tarjeta.contains(el)) {
                    cerrarTarjetaRuta();
                }
            }
        }, { passive: true });

        mapContainer.addEventListener('click', function (e) {
            const tarjeta = document.getElementById('ruta-tarjeta');
            if (tarjeta && !tarjeta.classList.contains('hidden') && !tarjeta.contains(e.target)) {
                if (!mapWasDragged) {
                    cerrarTarjetaRuta();
                }
            }
            mapWasDragged = false;
            mouseDownOnMap = false;
        });

        document.addEventListener('mousemove', function (e) {
            if (!mouseDownOnMap) return;
            if (Math.abs(e.clientX - mapDragStartX) > DRAG_THRESHOLD_PX || Math.abs(e.clientY - mapDragStartY) > DRAG_THRESHOLD_PX) {
                mapWasDragged = true;
            }
        });
        document.addEventListener('mouseup', function () {
            mouseDownOnMap = false;
        });
    }
}

/**
 * Punto de entrada: solo si existe #map (página de rutas), se inicializa el mapa,
 * se cargan las rutas, se configuran filtros y eventos (incl. click vs arrastre) y se pide la ubicación del usuario.
 */
document.addEventListener('DOMContentLoaded', function () {
    const elMapa = document.getElementById('map');
    if (!elMapa) return;
    iniciarMapa();
    cargarRutas();
    configurarEventosFiltros();
    anadirUbicacionUsuario();
});
