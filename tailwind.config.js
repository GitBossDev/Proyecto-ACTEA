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
        "./public/js/**/*.js",
    ],
    theme: {
        extend: {
            // Ponemos un beakpoint personalizado para tablets
            screens: {
                'lg': '992px', // Forzamos el salto en 992px
            },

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

