document.addEventListener('DOMContentLoaded', () => {
    const track = document.getElementById('carousel-track');
    const btnPrev = document.getElementById('btn-prev');
    const btnNext = document.getElementById('btn-next');

    // Validación de seguridad por si no estamos en la página correcta
    if (!track || !btnPrev || !btnNext) return;

    // Función principal de desplazamiento
    const scrollCarousel = (direction) => {
        // Obtenemos el ancho de la primera tarjeta + el gap (aprox 300-350px + 24px)
        const itemWidth = track.firstElementChild ? track.firstElementChild.offsetWidth + 24 : 374;

        const scrollAmount = direction === 'left' ? -itemWidth : itemWidth;

        track.scrollBy({
            left: scrollAmount,
            behavior: 'smooth'
        });
    };

    // Listeners para los botones
    btnPrev.addEventListener('click', () => scrollCarousel('left'));
    btnNext.addEventListener('click', () => scrollCarousel('right'));

    // Lógica para ocultar/mostrar botones según la posición del scroll
    const updateButtons = () => {
        // Margen de error pequeño (10px) para navegadores con zoom
        const maxScrollLeft = track.scrollWidth - track.clientWidth - 10;

        // Si estamos al principio (izq), deshabilitamos el botón 'Prev'
        if (track.scrollLeft <= 10) {
            btnPrev.classList.add('invisible', 'opacity-0');
        } else {
            btnPrev.classList.remove('invisible', 'opacity-0');
        }

        // Si estamos al final (der), deshabilitamos el botón 'Next'
        if (track.scrollLeft >= maxScrollLeft) {
            btnNext.classList.add('invisible', 'opacity-0');
        } else {
            btnNext.classList.remove('invisible', 'opacity-0');
        }
    };

    // Escuchamos el evento de scroll
    track.addEventListener('scroll', updateButtons);

    // Verificamos el estado inicial y al cambiar tamaño de ventana
    updateButtons();
    window.addEventListener('resize', updateButtons);
});
