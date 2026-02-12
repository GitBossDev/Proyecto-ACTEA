//////////////////////////////////////////////////////////////////////////////////
//////////////////////////////////////////////////////////////////////////////////
// EJEMPLO DE USO DE TAILWIND PARA AÑADIR COLORES O ESTILOS PROPIOS
// ESTOS ESTILOS LOS AÑADIMOS ÚNICAMENTE SI LOS ESTILOS QUE YA ESTÁN DEFINIDOS
// POR TAILWIND NO NOS SIRVEN.
// EN NUESTRO CASO LOS COLORES CORPORATIVOS Y TIPOGRAFÍA
//////////////////////////////////////////////////////////////////////////////////
//////////////////////////////////////////////////////////////////////////////////
//////////////////////////////////////////////////////////////////////////////////
//////////////////////////////////////////////////////////////////////////////////
// tailwind.config.js
// module.exports = {
//   theme: {
//     extend: {
//       colors: {
//         'mi-azul': '#1a2b3c', // Tu color exacto
//       },
//       fontFamily: {
//         'principal': ['Montserrat', 'sans-serif'], // Tu fuente
//       },
//     },
//   },
// }



/** @type {import('tailwindcss').Config} */
module.exports = {
    // Ahora vigilamos las vistas de Laravel
    content: [
        "./resources/views/**/*.blade.php",
        "./resources/js/**/*.js",
        "./public/js/**/*.js",
        "./resources/css/**/*.css",
    ],
    theme: {
        extend: {
            // Ponemos un beakpoint personalizado para tablets
            // screens: {
            //     'tablet': '768px',
            // },
            // Los tamaños por defecto de Tailwind
            // Para que los tengas de referencia, no necesitas escribir esto en el config, ya existen:

            // sm: 640px (Móviles grandes)

            // md: 768px (Tablets)

            // lg: 1024px (Laptops/PCs)

            // xl: 1280px (Monitores grandes)

            colors: {
                'verde-bosque': '#004441',
                'verde-cerceta': '#008071',
                'verde-montania': '#36944B',
                'verde-claro': '#91C24E',
                'blanco-fondo': '#dedede',
                'negro-profundo': '#161616',
                'gris-sombra': '#737373',
                'blanco-nieve': '#F0F0F0',
            },
            fontFamily: {
                'titulos': ['"Alumni Sans"', 'sans-serif'],
                'cuerpo': ['Roboto', 'sans-serif'],
            },
            spacing: {
                'header': '90px', // Altura del diseño original
            }
        },
    },
    plugins: [],
}

