/**
 * Módulo JavaScript para el mapa de rutas/senderos
 *
 * Contiene toda la lógica del frontend para:
 * - Inicialización del mapa Leaflet
 * - Carga de archivos GPX
 * - Interacción con marcadores y rutas
 * - Comunicación con el backend vía API
 */

document.addEventListener('DOMContentLoaded', function () {

    // 1. Comprobamos que el div del mapa existe para no causar errores en otras páginas
    const mapElement = document.getElementById('map');
    if (!mapElement) return;

    // 2. Inicializamos Leaflet
    // Coordenadas aprox de Alto Campoo: [43.033, -4.387]
    // Zoom: 13
    const map = L.map('map').setView([43.033, -4.387], 13);

    // 3. Añadimos la capa de "azulejos" (el dibujo del mapa)
    // Usamos OpenStreetMap que es gratuito y no requiere API Key
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
    }).addTo(map);

});
