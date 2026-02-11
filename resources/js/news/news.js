/**
 * ═══════════════════════════════════════════════════════════════════════════════
 * 📰 Gestor de Noticias - Conexión Dinámica con Backend Laravel
 * ═══════════════════════════════════════════════════════════════════════════════
 *
 * Funcionalidades:
 * - Carga dinámica de noticias desde /api/news (MySQL)
 * - Paginación automática con botones navegables
 * - Renderización de tarjetas con lazy loading de imágenes
 * - Manejo robusto de errores con reintentos
 * - Debugging habilitado desde consola: window.newsManager.debug = true
 *
 * Elementos HTML requeridos:
 * - #noticias-container: Grid donde se inyectan las tarjetas
 * - #paginacion-container: Contenedor de botones de paginación
 * - #news-card-template: Template HTML de tarjeta (plantilla)
 */

// No sobrescribimos window.newsManager si ya existe
window.newsManager = window.newsManager || {};
Object.assign(window.newsManager, {
    // Configuración de inicialización
    initAttempts: 0,
    MAX_INIT_ATTEMPTS: 5,
    INIT_RETRY_DELAY_MS: 200,

    // Configuración de API
    API_TIMEOUT: 10000,      // 10 segundos timeout
    API_RETRY_COUNT: 2,       // Reintentar hasta 2 veces
    API_RETRY_DELAY: 1000,    // 1 segundo entre reintentos
    CACHE_TTL: 5 * 60 * 1000, // Cache de 5 minutos

    // Estado interno
    debug: window.newsManager.debug ?? false,
    currentPage: 1,
    cache: {},
    isLoading: false,

    // Logger condicionado al flag de debug
    _log(type, ...args) {
        try {
            if (this.debug && window.console && typeof window.console[type] === 'function') {
                window.console[type]('[newsManager]', ...args);
            }
        } catch (e) { /* no-op */ }
    },

    // Placeholder SVG para imágenes que fallen
    // SVG inline para reemplazar imágenes que fallen
    placeholderSvg: (function () {
        const svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 400"><rect width="100%" height="100%" fill="#f3f4f6"/><text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" fill="#9ca3af" font-family="Arial, sans-serif" font-size="24">Sin imagen</text></svg>';
        return 'data:image/svg+xml;utf8,' + encodeURIComponent(svg);
    })(),

    // Elementos DOM (obtenidos en init)
    container: null,
    paginationContainer: null,
    template: null,


    // Inicializa referencias DOM y arranca la carga inicial
    init() {
        this._log('log', 'Inicializando gestión dinámica de noticias...');

        // Reintenta la inicialización hasta encontrar los elementos requeridos
        const tryInit = () => {
            this.container = document.getElementById('noticias-container');
            this.paginationContainer = document.getElementById('paginacion-container');
            this.template = document.getElementById('news-card-template');

            if (!this.container || !this.template) {
                this.initAttempts++;
                if (this.initAttempts < this.MAX_INIT_ATTEMPTS) {
                    this._log('warn', `Reintentando init (${this.initAttempts}/${this.MAX_INIT_ATTEMPTS})`);
                    setTimeout(tryInit, this.INIT_RETRY_DELAY_MS);
                    return;
                }
                this._log('error', 'No se encontraron elementos necesarios después de los reintentos');
                return;
            }

            this._log('log', 'Elementos encontrados, cargando noticias...');
            this.fetchNews(1);
        };

        tryInit();
    },

    /**
     * Limpia el caché (útil para forzar recarga)
     */
    // Limpia caché local de peticiones
    clearCache() {
        this.cache = {};
        this._log('log', 'Caché limpiado');
    },

    /**
     * Recarga manualmente las noticias de la página actual
     */
    // Fuerza recarga de la pagina actual
    reload() {
        this._log('log', 'Recargando noticias...');
        this.clearCache();
        this.fetchNews(this.currentPage);
    },

    /**
     * Obtiene la URL base de la API
     * Permite detección automática de desarrollo vs producción
     */
    // Determina el host base de la API segun entorno
    getApiBaseURL() {
        if (window.apiConfig) {
            return window.apiConfig.getBaseURL();
        }
        // Fallback si apiConfig no está cargado
        if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
            return 'http://localhost:8000/api';
        }
        return 'https://proyectoactea.com/api';
    },

    /**
     * Realiza una petición a la API con reintentos
     */
    // Peticion GET con reintentos, timeout y cache
    async fetchFromAPI(endpoint, params = {}) {
        // Construir URL con query params
        const url = new URL(endpoint, this.getApiBaseURL());
        Object.entries(params).forEach(([key, value]) => {
            if (value !== undefined && value !== null) {
                url.searchParams.append(key, value);
            }
        });

        const cacheKey = url.toString();

        // Verificar cache
        if (this.cache[cacheKey] && Date.now() - this.cache[cacheKey].timestamp < this.CACHE_TTL) {
            this._log('debug', 'Usando datos en caché para:', cacheKey);
            return { ok: true, data: this.cache[cacheKey].data };
        }

        let lastError = null;

        // Reintentos con backoff exponencial
        for (let attempt = 0; attempt <= this.API_RETRY_COUNT; attempt++) {
            try {
                const controller = new AbortController();
                const timeoutId = setTimeout(() => controller.abort(), this.API_TIMEOUT);

                const response = await fetch(url.toString(), {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    signal: controller.signal
                });

                clearTimeout(timeoutId);

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                const data = await response.json();

                // Guardar en caché
                this.cache[cacheKey] = {
                    data: data,
                    timestamp: Date.now()
                };

                this._log('debug', 'Respuesta API exitosa:', data);
                return { ok: true, data: data };

            } catch (err) {
                lastError = err;
                this._log('warn', `Intento ${attempt + 1}/${this.API_RETRY_COUNT + 1} fallido:`, err.message);

                if (attempt < this.API_RETRY_COUNT) {
                    const delay = this.API_RETRY_DELAY * Math.pow(2, attempt);
                    await new Promise(resolve => setTimeout(resolve, delay));
                }
            }
        }

        this._log('error', 'Todos los intentos fallaron:', lastError);
        return { ok: false, error: lastError };
    },

    /**
     * Normaliza la respuesta de listado para soportar variantes de API
     */
    // Normaliza distintos formatos de respuesta del backend
    normalizeListResponse(data) {
        if (!data) {
            return { list: [], meta: { links: [] } };
        }

        if (Array.isArray(data)) {
            return { list: data, meta: { links: [] } };
        }

        if (Array.isArray(data.data)) {
            return { list: data.data, meta: data.meta || { links: [] } };
        }

        if (Array.isArray(data.data?.data)) {
            return { list: data.data.data, meta: data.data.meta || data.meta || { links: [] } };
        }

        return { list: [], meta: data.meta || { links: [] } };
    },

    // Carga pagina de noticias y actualiza UI
    async fetchNews(page = 1) {
        // Evita peticiones concurrentes
        if (this.isLoading) return;
        this.isLoading = true;

        try {
            const lang = typeof window.appLocale === 'string' ? window.appLocale : 'es';
            const response = await this.fetchFromAPI('/api/news', { page, lang });

            if (!response.ok) {
                throw response.error;
            }

            const { list, meta } = this.normalizeListResponse(response.data);

            this.renderCards(list);
            this.renderPagination(meta || { links: [] });

            // Si no hay datos, renderCards mostrará el estado vacío
        } catch (err) {
            this._log('error', 'Error en fetchNews:', err);
            this.showError('Error al cargar noticias. Intentalo de nuevo mas tarde.');
        } finally {
            this.isLoading = false;
        }
    },

    /**
     * Muestra un mensaje de error en la interfaz
     */
    // Inserta un mensaje de error en el grid de noticias
    showError(message) {
        if (this.container) {
            const error = document.createElement('div');
            error.className = 'col-span-full text-center py-8 text-red-500 bg-red-50 rounded-lg border border-red-200';
            error.innerHTML = `<p class="font-bold">${message}</p>`;
            this.container.appendChild(error);
        }
    },

    // Ordena noticias por fecha descendente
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

    // Renderiza tarjetas en el contenedor principal
    renderCards(newsItems) {
        /**
         * Renderiza las tarjetas de noticias con imágenes lazy-loaded
         */
        if (!this.container || !this.template) {
            this._log('warn', 'Container o template no disponible');
            return;
        }

        // Limpiar contenedor
        while (this.container.firstChild) {
            this.container.removeChild(this.container.firstChild);
        }

        this._log('debug', 'Renderizando', newsItems.length, 'tarjetas');

        try {
            if (!Array.isArray(newsItems) || newsItems.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'col-span-full text-center py-12 text-gray-500';
                empty.textContent = 'No hay noticias disponibles en este momento.';
                this.container.appendChild(empty);
                return;
            }

            // Ordenar por fecha (más reciente primero)
            const sortedNews = this.ordenarPorFecha(newsItems);

            sortedNews.forEach((item, index) => {
                const clone = this.template.content.cloneNode(true);

                // Imagen con lazy loading
                const img = clone.querySelector('.card-img');
                if (img) {
                    const imageUrl = item.image_preview || item.image?.preview_url || item.image?.url || '';

                    // Usar loading="lazy" nativo del navegador
                    img.loading = 'lazy';
                    img.alt = item.title || 'Noticia';
                    img.src = imageUrl;

                    // Fallback si la imagen no carga
                    img.addEventListener('error', () => {
                        this._log('warn', 'Error cargando imagen:', imageUrl);
                        img.src = this.placeholderSvg;
                    }, { once: true });
                }

                // Titulo
                const title = clone.querySelector('.card-title');
                if (title) title.textContent = item.title || '';

                // Extracto
                const excerpt = clone.querySelector('.card-excerpt');
                if (excerpt) excerpt.textContent = item.excerpt || '';

                // Fecha
                const dateSpan = clone.querySelector('.card-date span');
                if (dateSpan) {
                    if (item.published_at_formatted) {
                        dateSpan.textContent = item.published_at_formatted;
                    } else if (item.published_at) {
                        try {
                            const fecha = new Date(item.published_at).toLocaleDateString('es-ES', {
                                day: '2-digit',
                                month: 'long',
                                year: 'numeric'
                            });
                            dateSpan.textContent = fecha;
                        } catch (e) {
                            this._log('warn', 'Fecha inválida:', item.published_at);
                        }
                    }
                }

                // Navegacion al click y enlace del botón Ver Detalles
                const cardEl = clone.querySelector('.card-element');
                const cardLink = clone.querySelector('.card-link');

                if (item.slug) {
                    const base = typeof window.appBasePath === 'string' ? window.appBasePath : '';
                    const newsUrl = base + '/novedades/' + encodeURIComponent(item.slug);

                    // Enlace en el botón Ver Detalles
                    if (cardLink) {
                        cardLink.href = newsUrl;
                        // Prevenir la propagación del click para que no active el click de la tarjeta
                        cardLink.addEventListener('click', (e) => {
                            e.stopPropagation();
                        });
                    }

                    // Click en la tarjeta completa
                    if (cardEl) {
                        cardEl.style.cursor = 'pointer';
                        cardEl.addEventListener('click', (e) => {
                            // No navegar si se hizo click en el botón
                            if (e.target.closest('.card-link')) return;
                            window.location.href = newsUrl;
                        });
                    }
                }

                this.container.appendChild(clone);
            });

            // Inicializar Intersection Observer para imagenes si es soportado
            this.initLazyLoadingObserver();

        } catch (err) {
            this._log('error', 'Error renderizando tarjetas:', err);
        }
    },

    // Observa imagenes con data-src para cargar con "lazy loading"
    initLazyLoadingObserver() {
        if (!('IntersectionObserver' in window)) return;

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    if (img.dataset.src && !img.src) {
                        img.src = img.dataset.src;
                    }
                    observer.unobserve(img);
                }
            });
        }, {
            rootMargin: '50px' // Cargar 50px antes de entrar en vista
        });

        // Observar todas las imagenes lazy
        this.container?.querySelectorAll('img[data-src]').forEach(img => {
            observer.observe(img);
        });
    },

    // Renderiza botones de paginacion en base a meta.links
    renderPagination(meta) {
        /**
         * Renderiza los botones de paginación
         */
        if (!this.paginationContainer) return;

        // Limpia el contenedor
        this.paginationContainer.textContent = '';

        const totalPages = Number(meta?.last_page || 1);
        if (Number.isFinite(totalPages) && totalPages <= 1) {
            this.paginationContainer.classList.add('hidden');
            return;
        }

        this.paginationContainer.classList.remove('hidden');

        if (!meta.links || meta.links.length === 0) {
            this._log('debug', 'Sin links de paginación');
            return;
        }

        // Decodifica entidades HTML en labels del backend
        const decodeHtml = (html) => {
            const txt = document.createElement('textarea');
            txt.innerHTML = html;
            return txt.value;
        };

        const isFirstPage = Number(meta.current_page) === 1;
        const isLastPage = Number(meta.current_page) === Number(meta.last_page);

        meta.links.forEach(link => {
            const btn = document.createElement('button');
            btn.type = 'button';
            let labelText = decodeHtml(link.label || '');

            // Cambio: forzar textos de paginacion en castellano (Anterior/Siguiente).
            const normalizedLabel = labelText.toLowerCase().trim();
            if (normalizedLabel === 'pagination.previous' || /previous|«/i.test(labelText)) {
                labelText = 'Anterior';
            } else if (normalizedLabel === 'pagination.next' || /next|»/i.test(labelText)) {
                labelText = 'Siguiente';
            }

            btn.textContent = labelText;

            // Oculta el boton de pagina previa en la primera pagina.
            if ((isFirstPage || (!link.url && !link.page)) && /previous|anterior|«/i.test(labelText)) {
                return;
            }

            // Oculta el boton de pagina siguiente en la ultima pagina.
            if ((isLastPage || (!link.url && !link.page)) && /next|siguiente|»/i.test(labelText)) {
                return;
            }

            const isActive = link.active;
            const isDisabled = !link.url && !link.page;

            btn.className = `px-4 py-2 rounded-lg font-bold transition-all uppercase shadow-sm ${
                isActive 
                    ? 'bg-verde-bosque text-white border border-verde-bosque' 
                    : isDisabled
                    ? 'bg-gray-100 text-gray-300 cursor-not-allowed border border-gray-300'
                    : 'bg-gray-100 text-verde-bosque border border-gray-300 hover:bg-verde-bosque hover:text-white active:transform active:scale-95'
            }`;

            if (isDisabled) {
                btn.disabled = true;
            } else if (link.page) {
                // Cuando API da el numero de pagina directamente
                btn.addEventListener('click', () => {
                    this._log('debug', 'Navegando a página:', link.page);
                    this.currentPage = link.page;
                    this.fetchNews(link.page);
                    // Scroll al top
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                });
            } else if (link.url) {
                // Cuando API da la URL completa con ?page=
                try {
                    const url = new URL(link.url, window.location.origin);
                    const pageParam = url.searchParams.get('page');
                    if (pageParam) {
                        btn.addEventListener('click', () => {
                            this._log('debug', 'Navegando a página (desde URL):', pageParam);
                            this.currentPage = pageParam;
                            this.fetchNews(pageParam);
                            window.scrollTo({ top: 0, behavior: 'smooth' });
                        });
                    }
                } catch (e) {
                    this._log('warn', 'URL inválida en paginación:', link.url);
                }
            }

            this.paginationContainer.appendChild(btn);
        });
    },
});

if (document.readyState === 'loading') {
    // DOM no cargado — esperamos al evento DOMContentLoaded para iniciar
    document.addEventListener('DOMContentLoaded', () => window.newsManager.init());
} else {
    // DOM ya cargado — iniciamos inmediatamente
    window.newsManager.init();
}