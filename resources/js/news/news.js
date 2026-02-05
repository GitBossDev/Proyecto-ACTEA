/**
 * Gestor de Noticias - Entorno de Pruebas con JSON estático
 *
 * Mapeo visual (según imagen suministrada):
 * - Header / Hero:
 * - Título principal: ubica en Blade -> <h1> (Últimas Novedades)
 * - Subtítulo: ubica en Blade -> <p> (texto breve bajo título)
 * - Tarjeta de noticia (plantilla #news-card-template):
 * - Imagen: .card-img
 * - Fecha: .card-date span
 * - Título tarjeta: .card-title
 * - Subtítulo/extracto: .card-excerpt
 * - Paginación: contenedor #paginacion-container (botones generados por JS)
 */
// No sobrescribimos `window.newsManager` si ya existe (permite activar `debug` desde consola
// antes de que el script se cargue). Mezclamos las propiedades nuevas sobre el objeto
// existente para no perder configuraciones previas.
window.newsManager = window.newsManager || {};
Object.assign(window.newsManager, {
    // Configuración de init / retries para evitar condiciones de carrera al cargar el DOM
    initAttempts: 0,
    MAX_INIT_ATTEMPTS: 5,
    INIT_RETRY_DELAY_MS: 200,

    // Si se necesita ver logs en desarrollo, activar `debug` desde la consola: window.newsManager.debug = true
    debug: window.newsManager.debug ?? false,
    _log(type, ...args) {
        try {
            if (this.debug && window.console && typeof window.console[type] === 'function') {
                window.console[type](...args);
            }
        } catch (e) { /* no-op */ }
    },

    // Placeholder SVG para imágenes que fallen
    placeholderSvg: (function(){
        const svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 400"><rect width="100%" height="100%" fill="#f3f4f6"/><text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" fill="#9ca3af" font-family="Arial, sans-serif" font-size="24">Sin imagen</text></svg>';
        return 'data:image/svg+xml;utf8,' + encodeURIComponent(svg);
    })(),

    // Elementos DOM serán obtenidos en init() para evitar referencias nulas si el script se ejecuta
    container: null,
    paginationContainer: null,
    template: null,

    // JSON de Listado (Inyectado directamente para pruebas)
    // Estructura actualizada: paginación 'meta' + 'links' top-level (first/last/next/prev)
    mockListResponse: {
        "data": [
            {
                "id": 3,
                "title": "Inicio de nueva temporada 2025-2026 de esquí",
                "slug": "inicio-de-nueva-temporada-2025-2026-de-esqui",
                "excerpt": "La Estación de Esquí y Montaña Alto Campoo intensifica durante estas semanas los preparativos de cara al inicio de la temporada 2025-2026 y avanza con los proyectos iniciados este verano e incluidos en el plan de mejora y modernización de la instalación impulsado por la Consejería de Cultura, Turismo y Deporte a través de Cantur, la empresa pública encargada de su gestión. <br><br>Las obras de mejora han centrado sus esfuerzos en la renovación de las infraestructuras esenciales para garantizar una temporada segura y cómoda para todos los visitantes. Entre las actuaciones destacadas se encuentra la modernización del sistema de innivación artificial, que permitirá ampliar el período de disfrute de las pistas incluso en condiciones meteorológicas adversas. <br><br>La renovación de las zonas comunes también ha sido una prioridad este verano. Las cafeterías y restaurantes de la estación han sido remozados, ofreciendo espacios más amplios y confortables donde los esquiadores podrán reponer fuerzas y disfrutar de la gastronomía local. Los vestuarios y taquillas también se han actualizado para ofrecer mayor comodidad a los visitantes. <br><br>El equipo de monitores y el personal de pistas ya se encuentra en fase de formación y actualización de protocolos de seguridad. Se han incorporado nuevos profesionales especializados en rescate en montaña y primeros auxilios, reforzando así la capacidad de respuesta ante cualquier eventualidad. <br><br>La previsión de apertura está fijada para principios de diciembre, aunque dependerá de las condiciones meteorológicas y del manto nivoso. Los abonos de temporada ya están disponibles con importantes descuentos para los que adquieran sus forfaits con antelación.",
                "image": {
                    "url": "/assets/img/noticia1index.jpg",
                    "preview_url": "/assets/img/noticia1index.jpg"
                },
                "published_at": "2025-01-01T12:35:24+00:00",
                "author": {
                    "id": 2,
                    "name": "Diego Actea"
                }
            },
            {
                "id": 4,
                "title": "Nueva máquina pisapistas en Alto Campoo",
                "slug": "nueva-maquina-pisapistas-en-alto-campoo",
                "excerpt": "El Consejero de Turismo visita Alto Campoo con motivo de la incorporación de una nueva máquina pisapistas, dotada con tecnología SNOWsat, que se suma a las cuatro máquinas ya existentes en la estación. <br><br>El consejero de Cultura, Turismo y Deporte, Luis Martínez Abad, ha visitado hoy la Estación de Esquí y Montaña Alto Campoo con motivo de la recepción de la segunda máquina pisapistas adquirida este último año en la instalación.<br><br>Con la llegada de esta segunda máquina, cuyo coste ha ascendido a 654.000 euros, la dotación de la estación cántabra se ve aumentada a cinco pisapistas.<br><br>principal objetivo de la inversión, 1,3 millones por las dos nuevas máquinas, es mejorar la calidad y el ritmo de preparación de pistas y dar mayor seguridad tanto a trabajadores como a los usuarios. La primera pisapistas ya funcionó en la temporada pasada.<br><br>Ambas corresponden al modelo PistenBully de la marca alemana Kassbohrer, que en España se distribuye a través de Casli, y cuentan con tecnología punta al llevar incorporado el sistema SNOWSat.  Este sistema utiliza los datos del GPS para generar una imagen cartográfica de las pistas y transferirla a la cabina para que el conductor conozca en tiempo real la profundidad de la nieve o los puntos y pistas que requieren más nieve o pisado de la misma.<br><br>«Estamos haciendo una apuesta importante por la estación de Alto Campoo, por renovarla, por impulsarla y seguimos en esta línea de trabajo que emprendimos ya hace dos años», ha afirmado el consejero, quien ha estado acompañado de Inés Mier, la directora general de Cantur, empresa pública que gestiona la estación, y de la directora de Alto Campoo, Cristina López.<br><br>La responsable de la estación ha señalado que con la incorporación de las dos últimas máquinas pisapistas Alto Campoo también gana en «autonomía».<br><br>«Vamos a tener muchísima más eficiencia a la hora de desarrollar los trabajos durante el invierno», ha explicar Cristina López, quien ha matizado que  contar con una flota de cinco máquinas «nos permitirá mantener el buen estado de las pistas, en caso de posibles roturas o averías de las máquinas más antiguas».",
                "image": {
                    "url": "/assets/img/noticia2index.jpg",
                    "preview_url": "/assets/img/noticia2index.jpg"
                },
                "published_at": "2024-02-02T12:35:10+00:00",
                "author": {
                    "id": 1,
                    "name": "Admin ACTEA"
                }
            }
        ],
        "links": {
            "first": "http://127.0.0.1:8000/api/news?page=1",
            "last": "http://127.0.0.1:8000/api/news?page=1",
            "prev": null,
            "next": null
        },
        "meta": {
            "current_page": 1,
            "from": 1,
            "last_page": 1,
            "links": [
                {
                    "url": null,
                    "label": "&laquo; Previous",
                    "page": null,
                    "active": false
                },
                {
                    "url": "http://127.0.0.1:8000/api/news?page=1",
                    "label": "1",
                    "page": 1,
                    "active": true
                },
                {
                    "url": null,
                    "label": "Next &raquo;",
                    "page": null,
                    "active": false
                }
            ],
            "path": "http://127.0.0.1:8000/api/news",
            "per_page": 10,
            "to": 2,
            "total": 2
        }
    },

    // JSON de Detalle (Inyectado directamente para pruebas)
    mockDetailResponse: {
        "data": {
            "id": 4,
            "title": "Test 4",
            "slug": "test-4",
            "content": "<p>test noticia</p>",
            "image": {
                "url": "/assets/img/noticia2index.jpg",
                "preview_url": "/assets/img/noticia2index.jpg",
                "description": null
            },
            "pdf": {
                "url": "http://127.0.0.1:8000/minio-proxy/news/pdfs/01KGF561ZGEEBRQE4HWR73HA7B.pdf",
                "filename": "Manual de LAMP",
                "size": "270.89 KB"
            },
            "published_at": "2026-02-02T12:35:10+00:00",
            "author": {
                "id": 1,
                "name": "Admin ACTEA"
            },
            "meta": {
                "created_at": "2026-02-02T12:28:03+00:00",
                "updated_at": "2026-02-02T12:35:10+00:00",
                "available_languages": [
                    "es"
                ]
            }
        }
    },

    init() {
        this._log('log', "Iniciando newsManager en modo pruebas...");

        // Intentamos obtener referencias al DOM; si no existen todavía reintentamos unas veces
        const tryInit = () => {
            this.container = document.getElementById('noticias-container');
            this.paginationContainer = document.getElementById('paginacion-container');
            this.template = document.getElementById('news-card-template');

            if (!this.container || !this.template) {
                this.initAttempts = (this.initAttempts || 0) + 1;
                if (this.initAttempts < this.MAX_INIT_ATTEMPTS) {
                    this._log('warn', 'newsManager: elementos DOM faltantes, reintentando init', this.initAttempts);
                    setTimeout(tryInit, this.INIT_RETRY_DELAY_MS);
                    return;
                }

                this._log('warn', 'newsManager: elementos DOM faltantes', { container: this.container, template: this.template });
                return;
            }

            this.fetchNews(1);
        };

        tryInit();
    },

    async fetchNews(page = 1) {
        const url = `/api/news?page=${encodeURIComponent(page)}`;
        try {
            const response = await fetch(url);
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const data = await response.json();
            this._log('debug', 'newsManager.fetchNews: respuesta API', data);

            // Detectamos varias formas en que la API puede devolver la lista
            let list = [];
            let meta = { links: [] };

            if (Array.isArray(data)) {
                // Respuesta directa: [ ... ]
                list = data;
            } else if (Array.isArray(data.data)) {
                // Forma común: { data: [ ... ], meta: { ... } }
                list = data.data;
                meta = data.meta || {};
            } else if (Array.isArray(data.data?.data)) {
                // Caso anidado: { data: { data: [ ... ], meta: {...} } }
                list = data.data.data;
                meta = data.data.meta || data.meta || {};
            } else {
                // No hay lista reconocible
                list = [];
                meta = data.meta || data.data?.meta || { links: [] };
            }

            this.renderCards(list);
            this.renderPagination(meta || { links: [] });

            // Si la API devuelve 0 elementos en entorno local, hacer fallback a mock para pruebas
            if (list.length === 0 && (window.location.hostname === '127.0.0.1' || window.location.hostname === 'localhost')) {
                this._log('info', 'newsManager.fetchNews: API devolvió 0 elementos en entorno local, usando mock para pruebas.');
                setTimeout(() => {
                    this.renderCards(this.mockListResponse.data);
                    this.renderPagination(this.mockListResponse.meta);
                }, 0);
            }
        } catch (err) {
            this._log('warn', 'newsManager.fetchNews failed, usando datos de prueba:', err);
            // Fallback a mock para entorno de pruebas. Mantenemos pequeño retardo por UX.
            setTimeout(() => {
                this.renderCards(this.mockListResponse.data);
                this.renderPagination(this.mockListResponse.meta);
            }, 400);
        }
    },

    ordenarPorFecha(newsItems) {
        /**
         * Ordena las noticias de más reciente a más antigua basándose en la fecha de publicación.
         * Este ordenamiento se aplica automáticamente sin necesidad de interacción del usuario.
         *
         * @param {Array} newsItems - Array de noticias a ordenar
         * @returns {Array} Array de noticias ordenadas por fecha (descendente)
         */
        if (!Array.isArray(newsItems)) return [];

        return [...newsItems].sort((a, b) => {
            try {
                // Obtenemos las fechas de publicación
                const dateA = a.published_at ? new Date(a.published_at).getTime() : 0;
                const dateB = b.published_at ? new Date(b.published_at).getTime() : 0;
                
                // Ordenamos de más reciente a más antigua (descendente)
                return dateB - dateA;
            } catch (e) {
                this._log('warn', 'newsManager.ordenarPorFecha: error ordenando fechas', e);
                return 0;
            }
        });
    },

    renderCards(newsItems) {
        if (!this.container || !this.template) {
            this._log('warn', 'newsManager.renderCards: elemento container/template no disponible');
            return;
        }

        // Usamos remove.child para la limpieza
        while (this.container.firstChild) this.container.removeChild(this.container.firstChild);

        this._log('debug', 'newsManager.renderCards: renderizando', newsItems.length, 'items');

        try {
            // Comprobamos si hay elementos
            if (!Array.isArray(newsItems) || newsItems.length === 0) {
                // En caso de que no los haya, mostramos una división con mensaje de noticias vacias para el usuario
                const empty = document.createElement('div');
                empty.className = 'col-span-full text-center py-12 text-gray-500';
                empty.textContent = 'No hay noticias disponibles en este momento.';
                this.container.appendChild(empty);
                return;
            }

            // Ordenar noticias por fecha (más reciente a más antigua)
            const sortedNews = this.ordenarPorFecha(newsItems);

            sortedNews.forEach(item => {
                const clone = this.template.content.cloneNode(true);

                // Imagen de la tarjeta
                // NOTA: en el listado se utiliza `image.preview_url` (thumbnail). Si no existe, cae a `image.url`.
                const img = clone.querySelector('.card-img');
                if (img) {
                    const thumb = item.image?.preview_url || item.image?.url || '';
                    // Para depuración, guardamos la URL en data- y establecemos loading lazy
                    img.dataset.src = thumb;
                    img.loading = 'lazy';
                    img.alt = item.title || 'Noticia';
                    img.src = thumb;

                    // Manejador de error para detectar 404/500 y proporcionar fallback visual
                    img.addEventListener('error', (e) => {
                        this._log('warn', 'newsManager: Error cargando imagen de tarjeta', { itemId: item.id, url: thumb, event: e });
                        try {
                            img.src = this.placeholderSvg;
                        } catch (_) {
                            // En caso de que algo falle, no hacemos nada más
                        }
                    }, { once: true });
                }


                // Título de la tarjeta
                const title = clone.querySelector('.card-title');
                if (title) title.textContent = item.title || '';

                // Extracto (texto breve bajo el título)
                const excerpt = clone.querySelector('.card-excerpt');
                if (excerpt) excerpt.textContent = item.excerpt || '';

                // Fecha de publicación (pequeño texto con icono)
                const dateSpan = clone.querySelector('.card-date span');
                let fecha = '';
                if (item.published_at) {
                    try {
                        fecha = new Date(item.published_at).toLocaleDateString('es-ES', {
                            day: '2-digit', month: 'long', year: 'numeric'
                        });
                    } catch (e) {
                        this._log('warn', 'newsManager.renderCards: fecha inválida en item', item.id, item.published_at);
                    }
                }
                if (dateSpan) dateSpan.textContent = fecha;

                // Comportamiento al clicar la tarjeta (navegación a detalle por enlace amigable)
                const cardEl = clone.querySelector('.card-element');
                if (cardEl) {
                    cardEl.style.cursor = 'pointer';
                    cardEl.addEventListener('click', () => {
                        // Navegar directamente a la página de detalle
                        if (item.slug) {
                            window.location.href = `/novedades/${item.slug}`;
                        }
                    });
                }

                this.container.appendChild(clone);
            });
        } catch (err) {
            console.error('newsManager.renderCards error:', err);
        }
    },

    renderPagination(meta) {
        // Paginación: genera los botones que se muestran en la parte inferior (ver UI 'paginación')
        if (!this.paginationContainer) return;
        // Limpiamos contenedor
        this.paginationContainer.textContent = '';

        const decodeHtml = (html) => {
            const txt = document.createElement('textarea');
            txt.innerHTML = html; // usamos un elemento para decodificar entidades HTML de forma segura
            return txt.value;
        };

        meta.links.forEach(link => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.textContent = decodeHtml(link.label);
            btn.className = `px-4 py-2 rounded-lg font-bold ${link.active ? 'bg-verde-bosque text-white' : 'bg-white text-gray-400 border hover:bg-gray-50'}`;

            if (link.page) {
                btn.addEventListener('click', () => this.fetchNews(link.page));
            } else if (link.url) {
                try {
                    const url = new URL(link.url, window.location.origin);
                    const pageParam = url.searchParams.get('page');
                    if (pageParam) btn.addEventListener('click', () => this.fetchNews(pageParam));
                } catch (e) {
                    // URL inválida -> no hacemos nada
                }
            }

            this.paginationContainer.appendChild(btn);
        });
    }
});

if (document.readyState === 'loading') {
    // DOM no cargado — esperamos al evento DOMContentLoaded para iniciar
    document.addEventListener('DOMContentLoaded', () => window.newsManager.init());
} else {
    // DOM ya cargado — iniciamos inmediatamente
    window.newsManager.init();
}