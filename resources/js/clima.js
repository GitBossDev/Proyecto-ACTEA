/**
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
        }
    }

    /**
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
    }
});
