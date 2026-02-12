/**
 * ═══════════════════════════════════════════════════════════════════════════
 * MÓDULO: TIEMPO EN DIRECTO (clima.js)
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * Se carga en la página de inicio. Obtiene el tiempo actual vía Open-Meteo
 * (códigos WMO) y actualiza la sección de clima: temperatura, texto e icono.
 * Iconos locales en assets/weather-icons-2.0.0.
 *
 * IDs del DOM: #seccion-clima, #clima-temperatura, #clima-texto,
 * #icono-clima, #fondo-decorativo.
 * usamos el api de open-meteo para obtener los datos meteorologicos
 * https://api.open-meteo.com/v1/forecast?latitude=43.03&longitude=-4.37&current_weather=true
 * la respuesta es un json con los siguientes campos:
 * - temperature: temperatura en grados Celsius
 * - weathercode: código meteorológico
 * - windspeed: velocidad del viento en km/h
 * - winddirection: dirección del viento en grados
 * - weathercode: código meteorológico
 * - weathercode: código meteorológico
 * Tambien la libreria weather-icons-2.0.0 para los iconos meteorologicos
 * https://github.com/erikflowers/weather-icons
 */

document.addEventListener('DOMContentLoaded', () => {
    const seccionClima = document.getElementById('seccion-clima');
    if (!seccionClima) return;

    const elTemperatura = document.getElementById('clima-temperatura');
    const elTextoClima = document.getElementById('clima-texto');
    const elIconoClima = document.getElementById('icono-clima');
    const elFondoDecorativo = document.getElementById('fondo-decorativo');

    const rutaBaseIconos = (seccionClima.dataset.iconosClima || '/assets/weather-icons-2.0.0/production/fill/darksky').replace(/\/?$/, '/');

    obtenerDatosMeteorologicos();

    async function obtenerDatosMeteorologicos() {
        try {
            const respuestaApi = await fetch('https://api.open-meteo.com/v1/forecast?latitude=43.03&longitude=-4.37&current_weather=true');
            if (!respuestaApi.ok) throw new Error('Error API');

            const datos = await respuestaApi.json();
            const temperatura = Math.round(datos.current_weather.temperature);
            const codigo = datos.current_weather.weathercode;

            const configuracion = obtenerConfiguracionClima(codigo);

            if (elTemperatura) elTemperatura.textContent = temperatura;
            if (elTextoClima) elTextoClima.textContent = configuracion.texto;
            if (elIconoClima) {
                elIconoClima.src = configuracion.imagen;
                elIconoClima.classList.remove('opacity-0');
            }
            if (elFondoDecorativo) {
                elFondoDecorativo.className = `absolute top-0 right-0 w-64 h-64 rounded-full blur-3xl -mr-16 -mt-16 opacity-30 transition-colors duration-500 ${configuracion.claseFondo}`;
            }
        } catch (error) {
            console.error('clima:', error);
            if (elTemperatura) elTemperatura.textContent = '--';
            if (elTextoClima) elTextoClima.textContent = 'No disponible';
        }
    }

    /**
     * Devuelve texto, URL del icono local y clase de fondo según código WMO (Open-Meteo).
     */
    function obtenerConfiguracionClima(codigo) {
        let resultado = {
            texto: 'Estado variable',
            imagen: `${rutaBaseIconos}partly-cloudy-day.svg`,
            claseFondo: 'bg-gray-200',
        };

        if (codigo === 0) {
            resultado = { texto: 'Cielo Despejado', imagen: `${rutaBaseIconos}clear-day.svg`, claseFondo: 'bg-yellow-200' };
        } else if (codigo >= 1 && codigo <= 3) {
            resultado = { texto: 'Parcialmente Nublado', imagen: `${rutaBaseIconos}partly-cloudy-day.svg`, claseFondo: 'bg-blue-100' };
        } else if (codigo >= 45 && codigo <= 48) {
            resultado = { texto: 'Niebla', imagen: `${rutaBaseIconos}fog.svg`, claseFondo: 'bg-gray-300' };
        } else if ((codigo >= 51 && codigo <= 67) || (codigo >= 80 && codigo <= 82)) {
            resultado = { texto: 'Lluvioso', imagen: `${rutaBaseIconos}rain.svg`, claseFondo: 'bg-blue-300' };
        } else if ((codigo >= 71 && codigo <= 77) || (codigo >= 85 && codigo <= 86)) {
            resultado = { texto: 'Nieve', imagen: `${rutaBaseIconos}snow.svg`, claseFondo: 'bg-cyan-100' };
        } else if (codigo >= 95 && codigo <= 99) {
            resultado = { texto: 'Tormenta', imagen: `${rutaBaseIconos}thunderstorm.svg`, claseFondo: 'bg-purple-200' };
        }

        return resultado;
    }
});
