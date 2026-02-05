/**
 * ═══════════════════════════════════════════════════════════════════════════
 * MÓDULO: MAPA DE DETALLE DE RUTA (mapaDetalleRuta.js)
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * Solo se usa en la página /rutas/{slug}. Dibuja un mapa con la ruta actual
 * (un solo GPX) centrado en el inicio de la ruta y un marcador de ubicación
 * con flecha que rota según el rumbo (bearing). Usa watchPosition con maximumAge.
 *
 * Requiere: L (Leaflet) y L.GPX cargados en el layout (gpx.js es type="module", puede cargar después).
 * ID del DOM: #ruta-detail-map (contenedor del mapa).
 */

const L = typeof window !== 'undefined' ? window.L : undefined;

/** Espera a que L.GPX esté definido (el script gpx.js puede cargar async). Máximo ~5 s. */
function esperarLGPX() {
    return new Promise((resolve) => {
        if (typeof L !== 'undefined' && typeof L.GPX !== 'undefined') {
            resolve();
            return;
        }
        const intervalo = 50;
        const maxIntentos = 100;
        let intentos = 0;
        const id = setInterval(() => {
            intentos++;
            if (typeof L !== 'undefined' && typeof L.GPX !== 'undefined') {
                clearInterval(id);
                resolve();
                return;
            }
            if (intentos >= maxIntentos) {
                clearInterval(id);
                resolve();
            }
        }, intervalo);
    });
}

/** Centro por defecto (Alto Campoo) y zoom, igual que en map.js. */
const CENTRO_DEFECTO = [43.033, -4.387];
const ZOOM_DEFECTO = 13;

/** Bearing en grados (0 = Norte, 90 = Este) entre dos puntos WGS84. */
function obtenerBearing(lat1, lng1, lat2, lng2) {
    const toRad = (x) => (x * Math.PI) / 180;
    const dLon = toRad(lng2 - lng1);
    const lat1r = toRad(lat1);
    const lat2r = toRad(lat2);
    const y = Math.sin(dLon) * Math.cos(lat2r);
    const x =
        Math.cos(lat1r) * Math.sin(lat2r) -
        Math.sin(lat1r) * Math.cos(lat2r) * Math.cos(dLon);
    const br = Math.atan2(y, x);
    return ((br * 180) / Math.PI + 360) % 360;
}

/** Verde bosque corporativo (igual que en tailwind: verde-bosque). */
const VERDE_BOSQUE = '#004441';
/** Verde más oscuro para borde del círculo. */
const VERDE_BOSQUE_OSCURO = '#003330';

/** Tamaño del icono de ubicación en píxeles (debe coincidir con iconSize en L.divIcon). */
const TAMANO_ICONO_UBICACION = 40;

/** Crea el HTML del icono flecha: círculo verde con borde, flecha blanca con trazo; sombra y rotación (0 = Norte). */
function dibujarFlechaHTML(bearingDeg) {
    return `<div class="flex justify-center items-center" style="transform: rotate(${bearingDeg}deg); filter: drop-shadow(0 2px 6px rgba(0,0,0,0.25));">
        <svg xmlns="http://www.w3.org/2000/svg" height="${TAMANO_ICONO_UBICACION}" width="${TAMANO_ICONO_UBICACION}" viewBox="0 -960 960 960">
            <circle cx="480" cy="-480" r="420" fill="rgba(0,68,65,0.15)" stroke="none"/>
            <circle cx="480" cy="-480" r="400" fill="${VERDE_BOSQUE}" stroke="${VERDE_BOSQUE_OSCURO}" stroke-width="2"/>
            <path d="m200-120-40-40 320-720 320 720-40 40-280-120-280 120Zm84-124 196-84 196 84-196-440-196 440Zm196-84Z" fill="#fff" stroke="${VERDE_BOSQUE}" stroke-width="1" stroke-linejoin="round"/>
        </svg>
    </div>`;
}

/**
 * Inicializa el mapa Leaflet en el contenedor dado (mismo rol que iniciarMapa en map.js).
 * @param {string} idContenedor - ID del div del mapa
 * @param {[number, number]} centro - [lat, lng] para setView
 * @param {number} zoom - nivel de zoom
 * @returns {L.Map|null}
 */
function iniciarMapa(idContenedor, centro, zoom) {
    if (typeof L === 'undefined') return null;
    const mapa = L.map(idContenedor).setView(centro, zoom);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
    }).addTo(mapa);
    return mapa;
}

/**
 * Inicializa el mapa de detalle: un solo track GPX + marcador de ubicación con flecha.
 * Espera a L.GPX si hace falta, centra en el inicio de la ruta y hace fitBounds al cargar el GPX.
 *
 * @param {string} gpxUrl - URL del archivo GPX de la ruta
 * @param {number|null} [startLatitude] - latitud inicio de ruta (opcional)
 * @param {number|null} [startLongitude] - longitud inicio de ruta (opcional)
 */
export async function iniciarMapaDetalleRuta(gpxUrl, startLatitude, startLongitude) {
    if (!gpxUrl || typeof L === 'undefined') return;
    if (!document.getElementById('ruta-detail-map')) return;

    const tieneInicio =
        startLatitude != null &&
        startLongitude != null &&
        !Number.isNaN(Number(startLatitude)) &&
        !Number.isNaN(Number(startLongitude));

    const centro = tieneInicio
        ? [Number(startLatitude), Number(startLongitude)]
        : CENTRO_DEFECTO;

    const mapa = iniciarMapa('ruta-detail-map', centro, ZOOM_DEFECTO);
    if (!mapa) return;

    requestAnimationFrame(() => {
        mapa.invalidateSize();
    });

    await esperarLGPX();

    if (typeof L.GPX === 'undefined') return;

    const capaGpx = new L.GPX(gpxUrl, {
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
    capaGpx.on('loaded', function () {
        mapa.fitBounds(capaGpx.getBounds(), {
            padding: [20, 20],
            maxZoom: 15,
        });
    });
    capaGpx.on('error', function (e) {
        console.error('mapaDetalleRuta: error cargando GPX', e);
        if (mapa.hasLayer(capaGpx)) mapa.removeLayer(capaGpx);
    });
    capaGpx.addTo(mapa);

    let ultimaLat = null;
    let ultimaLng = null;
    let ultimoBearing = 0;

    const iconoInicial = L.divIcon({
        className: 'ruta-detail-user-marker',
        html: dibujarFlechaHTML(0),
        iconSize: [TAMANO_ICONO_UBICACION, TAMANO_ICONO_UBICACION],
        iconAnchor: [TAMANO_ICONO_UBICACION / 2, TAMANO_ICONO_UBICACION / 2],
    });
    const marcadorUsuario = L.marker(centro, { icon: iconoInicial }).addTo(mapa);

    function actualizarPosicionUsuario(lat, lng) {
        marcadorUsuario.setLatLng([lat, lng]);
        let bearing = ultimoBearing;
        if (ultimaLat != null && ultimaLng != null) {
            bearing = obtenerBearing(ultimaLat, ultimaLng, lat, lng);
            ultimoBearing = bearing;
        }
        ultimaLat = lat;
        ultimaLng = lng;
        marcadorUsuario.setIcon(
            L.divIcon({
                className: 'ruta-detail-user-marker',
                html: dibujarFlechaHTML(bearing),
                iconSize: [TAMANO_ICONO_UBICACION, TAMANO_ICONO_UBICACION],
                iconAnchor: [TAMANO_ICONO_UBICACION / 2, TAMANO_ICONO_UBICACION / 2],
            })
        );
    }

    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const { latitude, longitude } = pos.coords;
                actualizarPosicionUsuario(latitude, longitude);
                mapa.panTo([latitude, longitude], { animate: true });
            },
            () => {}
        );

        navigator.geolocation.watchPosition(
            (pos) => {
                const { latitude, longitude } = pos.coords;
                actualizarPosicionUsuario(latitude, longitude);
            },
            () => {},
            { enableHighAccuracy: true, maximumAge: 200 }
        );
    }
}
