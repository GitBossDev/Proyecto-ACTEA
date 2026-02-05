/**
 * Gestión del menú móvil desplegable
 *
 * Este módulo controla el menú lateral que aparece en pantallas pequeñas
 * (móvil/tablet) al hacer click en el botón hamburguesa. El menú se desliza
 * desde la derecha (translate-x-full -> translate-x-0) y se cierra al
 * hacer click en el botón X o en el fondo (backdrop).
 *
 * Solo afecta a elementos con id: btn-menu-abrir, menu-movil, btn-menu-cerrar.
 * Si no existen (por ejemplo en páginas sin header), no hace nada.
 */

document.addEventListener('DOMContentLoaded', function () {
    const btnAbrir = document.getElementById('btn-menu-abrir');
    const menuMovil = document.getElementById('menu-movil');
    const btnCerrar = document.getElementById('btn-menu-cerrar');

    /**
     * Abre el menú móvil quitando la clase que lo desplaza fuera de pantalla.
     */
    function openMenu() {
        if (menuMovil) {
            menuMovil.classList.remove('translate-x-full');
            menuMovil.classList.add('translate-x-0');
        }
    }

    /**
     * Cierra el menú móvil añadiendo la clase que lo desplaza a la derecha.
     */
    function closeMenu() {
        if (menuMovil) {
            menuMovil.classList.add('translate-x-full');
            menuMovil.classList.remove('translate-x-0');
        }
    }

    if (btnAbrir) btnAbrir.addEventListener('click', openMenu);
    if (btnCerrar) btnCerrar.addEventListener('click', closeMenu);

    /**
     * Cerrar al hacer click en el fondo (el contenedor del menú, no en los enlaces).
     */
    if (menuMovil) {
        menuMovil.addEventListener('click', function (e) {
            if (e.target === menuMovil) {
                closeMenu();
            }
        });
    }
});
