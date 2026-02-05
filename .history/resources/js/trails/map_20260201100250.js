/**
 * Módulo JavaScript para el mapa de rutas/senderos
 *
 * Contiene toda la lógica del frontend para:
 * - Inicialización del mapa Leaflet
 * - Carga de rutas desde la API (Fetch)
 * - Marcadores por ruta con iconos según dificultad
 * - Carga perezosa del track GPX al hacer hover sobre el marcador
 * - Modal de detalle al hacer click en el marcador
 * - Filtros por dificultad y duración (ocultar/mostrar marcadores en el cliente)
 * - Geolocalización del usuario en el mapa
 *
 * Solo se ejecuta en la página de rutas (comprueba existencia del div #map).
 */

/* -------------------------------------------------------------------------
   ESTADO GLOBAL
   -------------------------------------------------------------------------
   - map: Instancia del mapa Leaflet
   - allTrails: Array con todas las rutas cargadas (para filtrado client-side)
   - markers: Objeto { id: marker } para acceso rápido y mostrar/ocultar
   - currentGpxLayer: Capa GPX visible actualmente (solo una a la vez en hover)
   ------------------------------------------------------------------------- */

let map = null;
let allTrails = [];
let markers = {};
let currentGpxLayer = null;

/* -------------------------------------------------------------------------
   INICIALIZACIÓN DEL MAPA
   -------------------------------------------------------------------------
   Crea el mapa centrado en Alto Campoo y añade la capa de tiles de
   OpenStreetMap. No carga rutas aquí; eso lo hace loadTrails().
   ------------------------------------------------------------------------- */

function initMap() {
    map = L.map('map').setView([43.033, -4.387], 13);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
    }).addTo(map);
}

/* -------------------------------------------------------------------------
   CARGA DE RUTAS DESDE LA API
   -------------------------------------------------------------------------
   Hace Fetch a /api/trails/data (sin filtros) para obtener todas las rutas.
   Guarda el resultado en allTrails y pinta los marcadores. Si falla la
   petición, no se muestra nada (se podría mostrar un mensaje de error).
   ------------------------------------------------------------------------- */

async function loadTrails() {
    try {
        const response = await fetch('/api/trails/data');
        if (!response.ok) {
            throw new Error('Error al cargar rutas');
        }
        allTrails = await response.json();
        renderMarkers(allTrails);
    } catch (error) {
        console.error('Error cargando rutas:', error);
    }
}

/* -------------------------------------------------------------------------
   ICONOS DE MARCADORES POR DIFICULTAD
   -------------------------------------------------------------------------
   Cada dificultad usa un color corporativo de ACTEA:
   - baja (fácil): verde-bosque (#004441) - color corporativo
   - media: rojo (#EF4444) - alerta moderada
   - alta (difícil): negro-profundo (#161616) - color corporativo más oscuro
   
   Se usa style="background-color" porque los colores corporativos no son
   clases de Tailwind estándar y no se purgarían correctamente en producción.
   ------------------------------------------------------------------------- */

const markerIcons = {
    baja: L.divIconoFacil({
        className: 'custom-marker',
        html: '<div class="w-8 h-8 rounded-full border-2 border-white shadow-lg" style="background-color: #004441;"></div>',
        iconSize: [32, 32],
        iconAnchor: [16, 16],
    }),
    media: L.divIconoModerada({
        className: 'custom-marker',
        html: '<div class="w-8 h-8 rounded-full border-2 border-white shadow-lg" style="background-color: #EF4444;"></div>',
        iconSize: [32, 32],
        iconAnchor: [16, 16],
    }),
    alta: L.divIconoDificil({
        className: 'custom-marker',
        html: '<div class="w-8 h-8 rounded-full border-2 border-white shadow-lg" style="background-color: #161616;"></div>',
        iconSize: [32, 32],
        iconAnchor: [16, 16],
    }),
};

/* -------------------------------------------------------------------------
   RENDERIZADO DE MARCADORES
   -------------------------------------------------------------------------
   Limpia los marcadores anteriores (si los hay), crea un L.marker por cada
   ruta y lo guarda en markers[trail.id]. Asigna eventos:
   - mouseover: carga y muestra el track GPX (si existe gpx_url)
   - mouseout: quita el track GPX del mapa
   - click: abre el modal con los datos de la ruta
   ------------------------------------------------------------------------- */

function renderMarkers(trails) {
    Object.values(markers).forEach((m) => {
        if (map.hasLayer(m)) {
            map.removeLayer(m);
        }
    });
    markers = {};

    trails.forEach((trail) => {
        const lat = trail.lat_inicio;
        const lng = trail.lng_inicio;
        if (lat == null || lng == null) return;

        const icon = markerIcons[trail.dificultad] || markerIcons.media;
        const marker = L.marker([lat, lng], { icon }).addTo(map);

        marker.on('mouseover', function () {
            if (trail.gpx_url && typeof L.GPX !== 'undefined') {
                if (currentGpxLayer) {
                    map.removeLayer(currentGpxLayer);
                    currentGpxLayer = null;
                }
                currentGpxLayer = new L.GPX(trail.gpx_url, {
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
                currentGpxLayer.on('loaded', function () {
                    map.fitBounds(currentGpxLayer.getBounds());
                });
                currentGpxLayer.addTo(map);
            }
        });

        marker.on('mouseout', function () {
            if (currentGpxLayer) {
                map.removeLayer(currentGpxLayer);
                currentGpxLayer = null;
            }
        });

        marker.on('click', function () {
            openTrailModal(trail);
        });

        markers[trail.id] = marker;
    });
}

/* -------------------------------------------------------------------------
   MODAL DE DETALLE DE RUTA
   -------------------------------------------------------------------------
   Rellena los elementos del modal (titulo, descripcion, dificultad,
   duracion, distancia, imagen) y lo muestra quitando la clase 'hidden'.
   closeTrailModal() lo oculta de nuevo.
   ------------------------------------------------------------------------- */

function openTrailModal(trail) {
    const modal = document.getElementById('ruta-modal');
    if (!modal) return;

    const setText = (id, text) => {
        const el = document.getElementById(id);
        if (el) el.textContent = text || '';
    };

    setText('modal-titulo', trail.nombre);
    setText('modal-descripcion', trail.descripcion || '');
    setText('modal-dificultad', (trail.dificultad || '').toUpperCase());
    setText('modal-duracion', trail.duracion || '');
    setText('modal-distancia', trail.distancia_km != null ? trail.distancia_km + ' km' : '');

    const img = document.getElementById('modal-img');
    if (img) img.src = trail.imagen_url || '';
    if (img) img.alt = trail.nombre || 'Imagen Ruta';

    modal.classList.remove('hidden');
}

function closeTrailModal() {
    const modal = document.getElementById('ruta-modal');
    if (modal) modal.classList.add('hidden');
}

/* -------------------------------------------------------------------------
   FILTROS EN EL CLIENTE (OCULTAR / MOSTRAR MARCADORES)
   -------------------------------------------------------------------------
   Lee los valores de los selectores de dificultad y duración. Para cada
   ruta en allTrails, comprueba si cumple los filtros; si sí, el marcador
   se añade al mapa; si no, se quita. Así no hace falta otra petición al
   servidor y la respuesta es instantánea.
   ------------------------------------------------------------------------- */

function applyFiltersClient() {
    const dificultadSeleccionada = document.getElementById('filtro-dificultad')?.value || 'todas';
    const duracionSeleccionada = document.getElementById('filtro-duracion')?.value || 'todas';

    allTrails.forEach((trail) => {
        const marker = markers[trail.id];
        if (!marker) return;

        let show = true;

        if (dificultadSeleccionada !== 'todas' && trail.dificultad !== dificultadSeleccionada) {
            show = false;
        }

        if (duracionSeleccionada !== 'todas') {
            const minutos = trail.duracion_minutos ?? 0;
            if (duracionSeleccionada === 'corta' && minutos >= 120) show = false;
            else if (duracionSeleccionada === 'media' && (minutos < 120 || minutos > 240)) show = false;
            else if (duracionSeleccionada === 'larga' && minutos <= 240) show = false;
        }

        if (show) {
            marker.addTo(map);
        } else {
            map.removeLayer(marker);
        }
    });
}

function resetFilters() {
    const selDificultad = document.getElementById('filtro-dificultad');
    const selDuracion = document.getElementById('filtro-duracion');
    if (selDificultad) selDificultad.value = 'todas';
    if (selDuracion) selDuracion.value = 'todas';

    allTrails.forEach((trail) => {
        const marker = markers[trail.id];
        if (marker && !map.hasLayer(marker)) {
            marker.addTo(map);
        }
    });
}

/* -------------------------------------------------------------------------
   GEOLOCALIZACIÓN DEL USUARIO
   -------------------------------------------------------------------------
   Pide permiso al navegador para obtener la posición del usuario. Si
   acepta, añade un marcador azul en su ubicación y opcionalmente un
   popup. Si no hay soporte o el usuario deniega, no hace nada visible.
   ------------------------------------------------------------------------- */

function addUserLocation() {
    if (!navigator.geolocation) return;

    navigator.geolocation.getCurrentPosition(
        (position) => {
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;

            const userIcon = L.divIcon({
                className: 'user-location-marker',
                html: '<div class="w-4 h-4 bg-blue-600 rounded-full border-2 border-white shadow-lg pulse"></div>',
                iconSize: [16, 16],
                iconAnchor: [8, 8],
            });

            L.marker([lat, lng], { icon: userIcon })
                .addTo(map)
                .bindPopup('Tu ubicación')
                .openPopup();
        },
        () => { }
    );
}

/* -------------------------------------------------------------------------
   EVENT LISTENERS: FILTROS Y MODAL
   -------------------------------------------------------------------------
   Conecta los selectores y botones del HTML con las funciones de filtrado
   y cierre del modal.
   ------------------------------------------------------------------------- */

function setupFilterListeners() {
    const filtroDificultad = document.getElementById('filtro-dificultad');
    const filtroDuracion = document.getElementById('filtro-duracion');
    const btnReset = document.getElementById('btn-reset-filters');

    if (filtroDificultad) filtroDificultad.addEventListener('change', applyFiltersClient);
    if (filtroDuracion) filtroDuracion.addEventListener('change', applyFiltersClient);
    if (btnReset) btnReset.addEventListener('click', resetFilters);

    const btnCloseModal = document.getElementById('btn-close-modal');
    const modalBackdrop = document.getElementById('modal-backdrop');
    if (btnCloseModal) btnCloseModal.addEventListener('click', closeTrailModal);
    if (modalBackdrop) modalBackdrop.addEventListener('click', closeTrailModal);
}

/* -------------------------------------------------------------------------
   INICIALIZACIÓN AL CARGAR LA PÁGINA
   -------------------------------------------------------------------------
   Solo si existe el div #map (página de rutas), se inicializa el mapa,
   se cargan las rutas, se configuran los filtros y se pide la ubicación.
   ------------------------------------------------------------------------- */

document.addEventListener('DOMContentLoaded', function () {
    const mapElement = document.getElementById('map');
    if (!mapElement) return;

    initMap();
    loadTrails();
    setupFilterListeners();
    addUserLocation();
});
