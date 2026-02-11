document.addEventListener('DOMContentLoaded', () => {
    // Función reutilizable para inicializar cualquier carrusel
    const initCarousel = (trackId, btnPrevId, btnNextId) => {
        const track = document.getElementById(trackId);
        const btnPrev = document.getElementById(btnPrevId);
        const btnNext = document.getElementById(btnNextId);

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
    };

    // Inicializar carrusel de rutas destacadas
    initCarousel('carousel-track', 'btn-prev', 'btn-next');
    
    // Inicializar carrusel de noticias/novedades
    initCarousel('carousel-news-track', 'btn-news-prev', 'btn-news-next');
});
