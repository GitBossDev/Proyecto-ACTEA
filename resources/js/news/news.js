/**
 * Gestor de Noticias - Entorno de Pruebas con JSON estático
 *
 * Mapeo visual (según imagen suministrada):
 *  - Header / Hero:
 *      - Título principal: ubica en Blade -> <h1> (Últimas Novedades)
 *      - Subtítulo: ubica en Blade -> <p> (texto breve bajo título)
 *  - Tarjeta de noticia (plantilla #news-card-template):
 *      - Imagen: .card-img
 *      - Chip categoría/autoria: .card-category
 *      - Fecha: .card-date span
 *      - Título tarjeta: .card-title
 *      - Subtítulo/extracto: .card-excerpt
 *  - Paginación: contenedor #paginacion-container (botones generados por JS)
 *  - Modal detalle de noticia (#noticia-modal):
 *      - Título: #modal-titulo
 *      - Fecha: #fecha-texto
 *      - Imagen grande: #modal-imagen
 *      - Contenido HTML: #modal-contenido
 *      - Documentos adjuntos (PDF): #modal-pdf-container / #pdf-link-wrapper
 */
window.newsManager = {
    // Configuración de init / retries para evitar condiciones de carrera al cargar el DOM
    initAttempts: 0,
    MAX_INIT_ATTEMPTS: 6,
    INIT_RETRY_DELAY_MS: 200,

    // Si se necesita ver logs en desarrollo, activar `debug` desde la consola: window.newsManager.debug = true
    debug: false,
    _log(type, ...args) {
        try {
            if (this.debug && window.console && typeof window.console[type] === 'function') {
                window.console[type](...args);
            }
        } catch (e) { /* no-op */ }
    },

    // Placeholder SVG embebido para imágenes que fallen
    placeholderSvg: (function(){
        const svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 400"><rect width="100%" height="100%" fill="#f3f4f6"/><text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" fill="#9ca3af" font-family="Arial, sans-serif" font-size="24">Sin imagen</text></svg>';
        return 'data:image/svg+xml;utf8,' + encodeURIComponent(svg);
    })(),

    // Elementos DOM serán obtenidos en init() para evitar referencias nulas si el script se ejecuta
    container: null,
    paginationContainer: null,
    template: null,
    modal: null,

    // JSON de Listado (Inyectado directamente para pruebas)
    // Estructura actualizada: paginación 'meta' + 'links' top-level (first/last/next/prev)
    mockListResponse: {
        "data": [
            {
                "id": 3,
                "title": "Noticia para propuesta desde Diego",
                "slug": "noticia-para-propuesta-desde-diego-2",
                "excerpt": "Ahora sin traduccion",
                "image": {
                    "url": "http://127.0.0.1:8000/minio-proxy/news/images/01KGF0QS0R5M4YC022KYE6MZ6W.jpg",
                    "preview_url": "http://127.0.0.1:8000/minio-proxy/news/images/01KGF0QS0R5M4YC022KYE6MZ6W_preview.jpg"
                },
                "published_at": "2026-02-02T12:35:24+00:00",
                "author": {
                    "id": 2,
                    "name": "Diego Actea"
                }
            },
            {
                "id": 4,
                "title": "Test 4",
                "slug": "test-4",
                "excerpt": "test noticia",
                "image": {
                    "url": "http://127.0.0.1:8000/minio-proxy/news/images/01KGF561A3KK6T3X1J63G5N0A5.jpg",
                    "preview_url": "http://127.0.0.1:8000/minio-proxy/news/images/01KGF561A3KK6T3X1J63G5N0A5_preview.jpg"
                },
                "published_at": "2026-02-02T12:35:10+00:00",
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
                "url": "http://127.0.0.1:8000/minio-proxy/news/images/01KGF561A3KK6T3X1J63G5N0A5.jpg",
                "preview_url": "http://127.0.0.1:8000/minio-proxy/news/images/01KGF561A3KK6T3X1J63G5N0A5_preview.jpg",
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
            this.modal = document.getElementById('noticia-modal');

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

            // Cerrar modal al hacer click en overlay
            document.getElementById('modal-overlay')?.addEventListener('click', () => this.closeModal());

            this.fetchNews(1);
        };

        tryInit();
    },

    async fetchNews(page = 1) {
        // Usamos el endpoint /api/news para mantener consistencia con otros módulos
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

    renderCards(newsItems) {
        if (!this.container || !this.template) {
            this._log('warn', 'newsManager.renderCards: elemento container/template no disponible');
            return;
        }

        // Limpieza: removemos children en lugar de innerHTML para mantener integridad del DOM
        while (this.container.firstChild) this.container.removeChild(this.container.firstChild);

        this._log('debug', 'newsManager.renderCards: renderizando', newsItems.length, 'items');

        try {
            // Si no hay elementos, mostramos estado vacío
            if (!Array.isArray(newsItems) || newsItems.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'col-span-full text-center py-12 text-gray-500';
                empty.textContent = 'No hay noticias disponibles en este momento.';
                this.container.appendChild(empty);
                return;
            }

            newsItems.forEach(item => {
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

                // Chip categoría/autoria (corresponde al pequeño badge en la esquina superior)
                const category = clone.querySelector('.card-category');
                if (category) category.textContent = item.author?.name || '';

                // Título de la tarjeta (se corresponde con 'Título tarjeta' en la UI)
                const title = clone.querySelector('.card-title');
                if (title) title.textContent = item.title || '';

                // Extracto / subtítulo (texto breve bajo el título)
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

                // Comportamiento al clicar la tarjeta (navegación a detalle por slug)
                const cardEl = clone.querySelector('.card-element');
                if (cardEl) cardEl.addEventListener('click', () => {
                    // Navegar a la página de detalle usando el slug
                    window.location.href = `/novedades/${item.slug}`;
                });

                this.container.appendChild(clone);
            });
        } catch (err) {
            console.error('newsManager.renderCards error:', err);
        }
    },

    async fetchSingleNews(slug) {
        // Intenta obtener detalle desde API y, si falla, usa el mock (útil para entorno pruebas y modal dinámico)
        try {
            const res = await fetch(`/api/news/${encodeURIComponent(slug)}`);
            if (res.ok) {
                const json = await res.json();
                // API devuelve { data: {...} }
                this.openModal(json.data || json);
                return;
            }

            // Intentar obtener cuerpo JSON para log más detallado
            let body = null;
            try { body = await res.json(); } catch (e) { body = await res.text().catch(() => null); }
            this._log('warn', 'newsManager.fetchSingleNews: respuesta no OK', res.status, body);
        } catch (err) {
            this._log('warn', 'newsManager.fetchSingleNews: error fetch', err.message);
        }

        // Fallback a datos mock
        if (this.mockDetailResponse && this.mockDetailResponse.data) {
            this.openModal(this.mockDetailResponse.data);
        }
    },

    openModal(data) {
        // Modal — Título del detalle (id: modal-titulo)
        document.getElementById('modal-titulo').textContent = data.title;
        // Modal — Imagen destacada (id: modal-imagen)
        document.getElementById('modal-imagen').src = data.image.url;
        // Modal — Contenido HTML de la noticia (id: modal-contenido). Se sanitiza con DOMPurify si está disponible
        const modalContenido = document.getElementById('modal-contenido');
        if (window.DOMPurify && typeof DOMPurify.sanitize === 'function') {
            modalContenido.innerHTML = DOMPurify.sanitize(data.content);
        } else {
            // Si el backend garantiza contenido HTML seguro, se puede asignar directamente.
            // Recomendamos añadir DOMPurify en producción para evitar XSS.
            modalContenido.innerHTML = data.content || '';
            if (data.content) this._log('warn', 'newsManager: Se está insertando HTML sin sanitizar. Considera usar DOMPurify.');
        }

        const fecha = new Date(data.published_at).toLocaleDateString('es-ES', {
            day: '2-digit', month: 'long', year: 'numeric'
        });
        document.getElementById('fecha-texto').textContent = fecha;

        const pdfContainer = document.getElementById('modal-pdf-container');
        const pdfWrapper = document.getElementById('pdf-link-wrapper');

        if (data.pdf && data.pdf.url) {
            pdfContainer.classList.remove('hidden');
            // Construimos nodos DOM en vez de usar innerHTML para evitar inyecciones
            while (pdfWrapper.firstChild) pdfWrapper.removeChild(pdfWrapper.firstChild);

            const link = document.createElement('a');
            link.href = data.pdf.url;
            link.target = '_blank';
            link.className = 'flex items-center p-4 bg-gray-50 rounded-lg border border-gray-200 hover:border-verde-bosque transition-all group';

            const iconWrapper = document.createElement('div');
            iconWrapper.className = 'bg-red-100 p-3 rounded-lg mr-4';

            const textDiv = document.createElement('div');
            textDiv.className = 'text-left';
            const filenameP = document.createElement('p');
            filenameP.className = 'text-sm font-bold text-gray-800';
            filenameP.textContent = data.pdf.filename || 'Documento';
            const sizeP = document.createElement('p');
            sizeP.className = 'text-xs text-gray-400';
            sizeP.textContent = data.pdf.size || '';

            textDiv.appendChild(filenameP);
            textDiv.appendChild(sizeP);
            link.appendChild(iconWrapper);
            link.appendChild(textDiv);
            pdfWrapper.appendChild(link);
        } else if (pdfContainer) {
            pdfContainer.classList.add('hidden');
            while (pdfWrapper.firstChild) pdfWrapper.removeChild(pdfWrapper.firstChild);
        }

        if (this.modal) {
            this.modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }
    },

    closeModal() {
        if (this.modal) {
            this.modal.classList.add('hidden');
            document.body.style.overflow = 'auto';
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
};

document.addEventListener('DOMContentLoaded', () => window.newsManager.init());