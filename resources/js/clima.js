/**
<<<<<<< HEAD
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
=======
 * Módulo para gestionar el widget del clima en la página de inicio.
 * 
 * Se conecta a la API de Open-Meteo para recuperar la temperatura y condiciones
 * actuales de la zona de Alto Campoo (lat: 43.03, long: -4.37).
 */

document.addEventListener('DOMContentLoaded', () => {

    // Referencia al contenedor principal de la sección del tiempo
    // Usamos camelCase para las variables de JavaScript
    const contenedorTiempo = document.getElementById('seccion-tiempo');

    // Si no existe el contenedor (ej. estamos en otra página), no hacemos nada
    if (!contenedorTiempo) return;

    // Referencias a los elementos del DOM que vamos a actualizar
    const elementoValorTemperatura = document.getElementById('dato-temperatura');
    const elementoTextoCondicion = document.getElementById('texto-condicion');

    // Llamamos a la función principal
    obtenerDatosMeteorologicos();

    /**
     * Función asíncrona que realiza la petición a la API y actualiza el DOM.
     */
    async function obtenerDatosMeteorologicos() {
        try {
            // URL de la API Open-Meteo con las coordenadas de Alto Campoo
            const strUrlApi = 'https://api.open-meteo.com/v1/forecast?latitude=43.03&longitude=-4.37&current_weather=true';

            const respuestaApi = await fetch(strUrlApi);

            if (!respuestaApi.ok) {
                throw new Error('No se pudo conectar con el servicio de clima');
            }

            // Convertimos la respuesta a JSON
            const objDatosMeteorologicos = await respuestaApi.json();

            // Obtenemos la temperatura y la redondeamos
            // Prefijo 'int' para indicar que esperamos un entero
            const intValorTemperatura = Math.round(objDatosMeteorologicos.current_weather.temperature);

            // Obtenemos el código de clima (WMO Weather interpretation codes)
            const intCodigoClima = objDatosMeteorologicos.current_weather.weathercode;

            // Obtenemos la descripción en texto basada en el código
            // Prefijo 'str' para indicar cadena de texto
            const strDescripcionClima = interpretarCodigoClima(intCodigoClima);

            // ACTUALIZACIÓN DEL DOM
            // --------------------------------------------------------

            if (elementoValorTemperatura) {
                // Actualizamos el número de grados
                elementoValorTemperatura.textContent = `${intValorTemperatura}°C`;
            }

            if (elementoTextoCondicion) {
                // Actualizamos el texto descriptivo (ej. "Cielo despejado")
                elementoTextoCondicion.textContent = strDescripcionClima;
            }

        } catch (error) {
            console.error('Error en el widget del clima:', error);

            // En caso de fallo, mostramos valores por defecto o indicadores de error
            if (elementoValorTemperatura) elementoValorTemperatura.textContent = '--';
            if (elementoTextoCondicion) elementoTextoCondicion.textContent = 'No disponible';
>>>>>>> 42fe186395af32faf9ca41af73df87becc805d42
        }
    }

    /**
<<<<<<< HEAD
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
=======
     * Convierte el código numérico WMO de Open-Meteo a una descripción legible en español.
     * 
     * @param {number} intCodigo - El código numérico del clima
     * @returns {string} - Descripción textual del clima
     */
    function interpretarCodigoClima(intCodigo) {
        // Mapeo básico de códigos WMO
        if (intCodigo === 0) return 'Cielo despejado';
        if (intCodigo >= 1 && intCodigo <= 3) return 'Parcialmente nublado';
        if (intCodigo >= 45 && intCodigo <= 48) return 'Niebla';
        if (intCodigo >= 51 && intCodigo <= 55) return 'Llovizna';
        if (intCodigo >= 56 && intCodigo <= 57) return 'Llovizna helada';
        if (intCodigo >= 61 && intCodigo <= 65) return 'Lluvia';
        if (intCodigo >= 66 && intCodigo <= 67) return 'Lluvia helada';
        if (intCodigo >= 71 && intCodigo <= 75) return 'Nieve';
        if (intCodigo >= 77) return 'Granizo menudo';
        if (intCodigo >= 80 && intCodigo <= 82) return 'Chubascos de lluvia';
        if (intCodigo >= 85 && intCodigo <= 86) return 'Chubascos de nieve';
        if (intCodigo >= 95 && intCodigo <= 99) return 'Tormenta eléctrica';

        return 'Estado variable';
>>>>>>> 42fe186395af32faf9ca41af73df87becc805d42
    }
});
