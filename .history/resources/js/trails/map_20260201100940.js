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
   - mapa: instancia del mapa Leaflet
   - arrRutasCompletas: array con todas las rutas cargadas (para filtrado en cliente)
   - objMarcadores: objeto { id: marcador } para acceso rápido y mostrar/ocultar
   - capaGpxActual: capa GPX visible actualmente (solo una a la vez en hover)
   ------------------------------------------------------------------------- */

let mapa = null;
let arrRutasCompletas = [];
let objMarcadores = {};
let capaGpxActual = null;

/* -------------------------------------------------------------------------
   INICIALIZACIÓN DEL MAPA
   -------------------------------------------------------------------------
   Crea el mapa centrado en Alto Campoo y añade la capa de tiles de
   OpenStreetMap. No carga rutas aquí; eso lo hace cargarRutas().
   ------------------------------------------------------------------------- */

function iniciarMapa() {
    mapa = L.map('map').setView([43.033, -4.387], 13);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
    }).addTo(mapa);
}

/* -------------------------------------------------------------------------
   CARGA DE RUTAS DESDE LA API
   -------------------------------------------------------------------------
   Hace Fetch a /api/trails/data (sin filtros) para obtener todas las rutas.
   Guarda el resultado en arrRutasCompletas y pinta los marcadores.
   Si falla la petición, no se muestra nada (se podría mostrar un mensaje de error).
   ------------------------------------------------------------------------- */

async function cargarRutas() {
    try {
        const respuesta = await fetch('/api/trails/data');
        if (!respuesta.ok) {
            throw new Error('Error al cargar rutas');
        }
        arrRutasCompletas = await respuesta.json();
        manejadorGlobalMarcadores(arrRutasCompletas);
    } catch (err) {
        console.error('Error cargando rutas:', err);
    }
}

/* -------------------------------------------------------------------------
   ICONOS DE MARCADORES POR DIFICULTAD
   -------------------------------------------------------------------------
   Cada dificultad usa un color corporativo de ACTEA:
   - baja (fácil): verde corporativo (#004441)
   - media: rojo (#EF4444)
   - alta (difícil): negro (#161616)
   Se usa style="background-color" porque los colores corporativos no son
   clases de Tailwind estándar.
   ------------------------------------------------------------------------- */

const divIconoFacil = L.divIcon({
    className: 'custom-marker',
    html: '<div class="w-8 h-8 rounded-full border-2 border-white shadow-lg" style="background-color: #004441;"></div>',
    iconSize: [32, 32],
    iconAnchor: [16, 16],
});

const divIconoMedia = L.divIcon({
    className: 'custom-marker',
    html: '<div class="w-8 h-8 rounded-full border-2 border-white shadow-lg" style="background-color: #EF4444;"></div>',
    iconSize: [32, 32],
    iconAnchor: [16, 16],
});

const divIconoDificil = L.divIcon({
    className: 'custom-marker',
    html: '<div class="w-8 h-8 rounded-full border-2 border-white shadow-lg" style="background-color: #161616;"></div>',
    iconSize: [32, 32],
    iconAnchor: [16, 16],
});

const iconosMarcadorPorDificultad = {
    baja: divIconoFacil,
    media: divIconoMedia,
    alta: divIconoDificil,
};

/* -------------------------------------------------------------------------
   MANEJADOR GLOBAL DE MARCADORES
   -------------------------------------------------------------------------
   Limpia los marcadores anteriores (si los hay), crea un L.marker por cada
   ruta y lo guarda en objMarcadores[id]. Asigna eventos:
   - mouseover: carga y muestra el track GPX (si existe gpx_url)
   - mouseout: quita el track GPX del mapa
   - click: abre el modal con los datos de la ruta
   ------------------------------------------------------------------------- */

function manejadorGlobalMarcadores(arrRutas) {
    Object.values(objMarcadores).forEach((marcador) => {
        if (mapa.hasLayer(marcador)) {
            mapa.removeLayer(marcador);
        }
    });
    objMarcadores = {};

    arrRutas.forEach((objRuta) => {
        const dobleLatitudRuta = objRuta.lat_inicio;
        const dobleLongitudRuta = objRuta.lng_inicio;
        if (dobleLatitudRuta == null || dobleLongitudRuta == null) return;

        const icono = iconosMarcadorPorDificultad[objRuta.dificultad] || divIconoMedia;
        const marcador = L.marker([dobleLatitudRuta, dobleLongitudRuta], { icon: icono }).addTo(mapa);

        marcador.on('mouseover', function () {
            if (objRuta.gpx_url && typeof L.GPX !== 'undefined') {
                if (capaGpxActual) {
                    mapa.removeLayer(capaGpxActual);
                    capaGpxActual = null;
                }
                capaGpxActual = new L.GPX(objRuta.gpx_url, {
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
                capaGpxActual.addTo(mapa);
            }
        });

        marcador.on('mouseout', function () {
            if (capaGpxActual) {
                mapa.removeLayer(capaGpxActual);
                capaGpxActual = null;
            }
        });

        marcador.on('click', function () {
            abrirModalRuta(objRuta);
        });

        objMarcadores[objRuta.id] = marcador;
    });
}

/* -------------------------------------------------------------------------
   MODAL DE DETALLE DE RUTA
   -------------------------------------------------------------------------
   Rellena los elementos del modal (título, descripción, dificultad,
   duración, distancia, imagen) y lo muestra quitando la clase 'hidden'.
   cerrarModalRuta() lo oculta de nuevo.
   ------------------------------------------------------------------------- */

function abrirModalRuta(objRuta) {
    const elModal = document.getElementById('ruta-modal');
    if (!elModal) return;

    const establecerTexto = (strIdElemento, strTexto) => {
        const el = document.getElementById(strIdElemento);
        if (el) el.textContent = strTexto || '';
    };

    establecerTexto('modal-titulo', objRuta.nombre);
    establecerTexto('modal-descripcion', objRuta.descripcion || '');
    establecerTexto('modal-dificultad', (objRuta.dificultad || '').toUpperCase());
    establecerTexto('modal-duracion', objRuta.duracion || '');
    establecerTexto('modal-distancia', objRuta.distancia_km != null ? objRuta.distancia_km + ' km' : '');

    const elImg = document.getElementById('modal-img');
    if (elImg) elImg.src = objRuta.imagen_url || '';
    if (elImg) elImg.alt = objRuta.nombre || 'Imagen Ruta';

    elModal.classList.remove('hidden');
}

function cerrarModalRuta() {
    const elModal = document.getElementById('ruta-modal');
    if (elModal) elModal.classList.add('hidden');
}

/* -------------------------------------------------------------------------
   FILTROS EN EL CLIENTE (OCULTAR / MOSTRAR MARCADORES)
   -------------------------------------------------------------------------
   Lee los valores de los selectores de dificultad y duración. Para cada
   ruta en arrRutasCompletas, comprueba si cumple los filtros; si sí, el
   marcador se añade al mapa; si no, se quita. Respuesta instantánea sin
   nueva petición al servidor.
   ------------------------------------------------------------------------- */

function aplicarFiltrosCliente() {
    const strDificultadSeleccionada = document.getElementById('filtro-dificultad')?.value || 'todas';
    const strDuracionSeleccionada = document.getElementById('filtro-duracion')?.value || 'todas';

    arrRutasCompletas.forEach((objRuta) => {
        const marcador = objMarcadores[objRuta.id];
        if (!marcador) return;

        let booleanoMostrar = true;

        if (strDificultadSeleccionada !== 'todas' && objRuta.dificultad !== strDificultadSeleccionada) {
            booleanoMostrar = false;
        }

        if (strDuracionSeleccionada !== 'todas') {
            const intMinutosDuracion = objRuta.duracion_minutos ?? 0;
            if (strDuracionSeleccionada === 'corta' && intMinutosDuracion >= 120) booleanoMostrar = false;
            else if (strDuracionSeleccionada === 'media' && (intMinutosDuracion < 120 || intMinutosDuracion > 240)) booleanoMostrar = false;
            else if (strDuracionSeleccionada === 'larga' && intMinutosDuracion <= 240) booleanoMostrar = false;
        }

        if (booleanoMostrar) {
            marcador.addTo(mapa);
        } else {
            mapa.removeLayer(marcador);
        }
    });
}

function reiniciarFiltros() {
    const elSelectDificultad = document.getElementById('filtro-dificultad');
    const elSelectDuracion = document.getElementById('filtro-duracion');
    if (elSelectDificultad) elSelectDificultad.value = 'todas';
    if (elSelectDuracion) elSelectDuracion.value = 'todas';

    arrRutasCompletas.forEach((objRuta) => {
        const marcador = objMarcadores[objRuta.id];
        if (marcador && !mapa.hasLayer(marcador)) {
            marcador.addTo(mapa);
        }
    });
}

/* -------------------------------------------------------------------------
   GEOLOCALIZACIÓN DEL USUARIO
   -------------------------------------------------------------------------
   Pide permiso al navegador para obtener la posición del usuario. Si
   acepta, añade un marcador azul en su ubicación y un popup.
   Si no hay soporte o el usuario deniega, no hace nada visible.
   ------------------------------------------------------------------------- */

function anadirUbicacionUsuario() {
    if (!navigator.geolocation) return;

    navigator.geolocation.getCurrentPosition(
        (objPosicion) => {
            const dobleLatitud = objPosicion.coords.latitude;
            const dobleLongitud = objPosicion.coords.longitude;

            const iconoUbicacionUsuario = L.divIcon({
                className: 'user-location-marker',
                html: '<div class="w-4 h-4 bg-blue-600 rounded-full border-2 border-white shadow-lg pulse"></div>',
                iconSize: [16, 16],
                iconAnchor: [8, 8],
            });

            L.marker([dobleLatitud, dobleLongitud], { icon: iconoUbicacionUsuario })
                .addTo(mapa)
                .bindPopup('Tu ubicación')
                .openPopup();
        },
        () => { }
    );
}

/* -------------------------------------------------------------------------
   CONFIGURACIÓN DE OYENTES: FILTROS Y MODAL
   -------------------------------------------------------------------------
   Conecta los selectores y botones del HTML con las funciones de filtrado
   y cierre del modal.
   ------------------------------------------------------------------------- */

function configurarOyentesFiltros() {
    const elFiltroDificultad = document.getElementById('filtro-dificultad');
    const elFiltroDuracion = document.getElementById('filtro-duracion');
    const elBtnReset = document.getElementById('btn-reset-filters');

    if (elFiltroDificultad) elFiltroDificultad.addEventListener('change', aplicarFiltrosCliente);
    if (elFiltroDuracion) elFiltroDuracion.addEventListener('change', aplicarFiltrosCliente);
    if (elBtnReset) elBtnReset.addEventListener('click', reiniciarFiltros);

    const elBtnCerrarModal = document.getElementById('btn-close-modal');
    const elFondoModal = document.getElementById('modal-backdrop');
    if (elBtnCerrarModal) elBtnCerrarModal.addEventListener('click', cerrarModalRuta);
    if (elFondoModal) elFondoModal.addEventListener('click', cerrarModalRuta);
}

/* -------------------------------------------------------------------------
   INICIALIZACIÓN AL CARGAR LA PÁGINA
   -------------------------------------------------------------------------
   Solo si existe el div #map (página de rutas), se inicializa el mapa,
   se cargan las rutas, se configuran los filtros y se pide la ubicación.
   ------------------------------------------------------------------------- */

document.addEventListener('DOMContentLoaded', function () {
    const elContenedorMapa = document.getElementById('map');
    if (!elContenedorMapa) return;

    iniciarMapa();
    cargarRutas();
    configurarOyentesFiltros();
    anadirUbicacionUsuario();
});
