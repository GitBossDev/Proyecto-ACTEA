/**
 * ═══════════════════════════════════════════════════════════════════════════════
 * Destinos (Puntos de interés) - Misma estructura que news.js
 * ═══════════════════════════════════════════════════════════════════════════════
 *
 * - Carga dinámica desde GET /api/points-of-interest (paginado)
 * - Paginación con meta.links (igual que novedades)
 * - Elementos: #destinos-container, #destinos-paginacion, #destino-card-template
 */

window.destinosManager = window.destinosManager || {};
Object.assign(window.destinosManager, {
    initAttempts: 0,
    MAX_INIT_ATTEMPTS: 5,
    INIT_RETRY_DELAY_MS: 200,

    API_TIMEOUT: 10000,
    API_RETRY_COUNT: 2,
    API_RETRY_DELAY: 1000,
    DESTINOS_POR_PAGINA: 9,

    debug: window.destinosManager?.debug ?? false,
    currentPage: 1,
    cache: {},
    isLoading: false,

    container: null,
    paginationContainer: null,
    template: null,
    _initialized: false,

    _log(type, ...args) {
        try {
            if (this.debug && window.console && typeof window.console[type] === 'function') {
                window.console[type]('[destinosManager]', ...args);
            }
        } catch (e) { /* no-op */ }
    },

    placeholderSvg: (function () {
        const svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 400"><rect width="100%" height="100%" fill="#f3f4f6"/><text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" fill="#9ca3af" font-family="Arial, sans-serif" font-size="24">Sin imagen</text></svg>';
        return 'data:image/svg+xml;utf8,' + encodeURIComponent(svg);
    })(),

    init() {
        if (this._initialized) {
            this._log('debug', 'Init ya ejecutado, omitiendo');
            return;
        }
        this._log('log', 'Inicializando listado de destinos...');
        const tryInit = () => {
            this.container = document.getElementById('destinos-container');
            this.paginationContainer = document.getElementById('destinos-paginacion');
            this.template = document.getElementById('destino-card-template');

            if (!this.container || !this.template) {
                this.initAttempts++;
                if (this.initAttempts < this.MAX_INIT_ATTEMPTS) {
                    this._log('warn', `Reintentando init (${this.initAttempts}/${this.MAX_INIT_ATTEMPTS})`);
                    setTimeout(tryInit, this.INIT_RETRY_DELAY_MS);
                    return;
                }
                this._log('error', 'No se encontraron elementos necesarios');
                return;
            }
            this._initialized = true;
            this._log('log', 'Elementos encontrados, cargando destinos...');
            this.fetchDestinos(1);
        };
        tryInit();
    },

    getApiBaseURL() {
        if (window.apiConfig && typeof window.apiConfig.getBaseURL === 'function') {
            return window.apiConfig.getBaseURL();
        }
        if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
            return 'http://localhost:8000/api';
        }
        return (window.location.origin || 'https://proyectoactea.com') + '/api';
    },

    async fetchFromAPI(endpoint, params = {}) {
        const url = new URL(endpoint, this.getApiBaseURL());
        Object.entries(params).forEach(([key, value]) => {
            if (value !== undefined && value !== null) {
                url.searchParams.append(key, value);
            }
        });
        const cacheKey = url.toString();
        const CACHE_TTL = 5 * 60 * 1000;
        if (this.cache[cacheKey] && Date.now() - this.cache[cacheKey].timestamp < CACHE_TTL) {
            this._log('debug', 'Usando caché:', cacheKey);
            return { ok: true, data: this.cache[cacheKey].data };
        }
        let lastError = null;
        for (let attempt = 0; attempt <= this.API_RETRY_COUNT; attempt++) {
            try {
                const controller = new AbortController();
                const timeoutId = setTimeout(() => controller.abort(), this.API_TIMEOUT);
                const response = await fetch(url.toString(), {
                    method: 'GET',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: controller.signal,
                });
                clearTimeout(timeoutId);
                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                const data = await response.json();
                this.cache[cacheKey] = { data, timestamp: Date.now() };
                return { ok: true, data };
            } catch (err) {
                lastError = err;
                this._log('warn', `Intento ${attempt + 1}/${this.API_RETRY_COUNT + 1} fallido:`, err.message);
                if (attempt < this.API_RETRY_COUNT) {
                    await new Promise(r => setTimeout(r, this.API_RETRY_DELAY * Math.pow(2, attempt)));
                }
            }
        }
        return { ok: false, error: lastError };
    },

    normalizeListResponse(data) {
        if (!data) return { list: [], meta: { links: [] } };
        if (Array.isArray(data)) return { list: data, meta: { links: [] } };
        if (Array.isArray(data.data)) {
            return { list: data.data, meta: data.meta || { links: [] } };
        }
        if (Array.isArray(data.data?.data)) {
            return { list: data.data.data, meta: data.data.meta || data.meta || { links: [] } };
        }
        return { list: [], meta: data.meta || { links: [] } };
    },

    async fetchDestinos(page = 1) {
        if (this.isLoading) return;
        this.isLoading = true;
        try {
            const lang = typeof window.appLocale === 'string' ? window.appLocale : 'es';
            const response = await this.fetchFromAPI('/api/points-of-interest', {
                page,
                per_page: this.DESTINOS_POR_PAGINA,
                lang,
            });
            if (!response.ok) throw response.error;
            const { list, meta } = this.normalizeListResponse(response.data);
            this.renderCards(list);
            this.renderPagination(meta || { links: [] });
        } catch (err) {
            this._log('error', 'Error en fetchDestinos:', err);
            this.showError('Error al cargar destinos. Inténtalo de nuevo más tarde.');
        } finally {
            this.isLoading = false;
        }
    },

    showError(message) {
        if (this.container) {
            const error = document.createElement('div');
            error.className = 'col-span-full text-center py-8 text-red-500 bg-red-50 rounded-lg border border-red-200';
            error.innerHTML = `<p class="font-bold">${message}</p>`;
            this.container.appendChild(error);
        }
    },

    renderCards(listaDestinos) {
        if (!this.container || !this.template) return;
        while (this.container.firstChild) this.container.removeChild(this.container.firstChild);

        if (!Array.isArray(listaDestinos) || listaDestinos.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'col-span-full text-center py-12 text-gray-500';
            empty.textContent = 'No hay destinos disponibles en este momento.';
            this.container.appendChild(empty);
            return;
        }

        listaDestinos.forEach((item) => {
            const clone = this.template.content.cloneNode(true);
            const img = clone.querySelector('.destino-img');
            if (img) {
                img.src = item.image_preview || item.image?.preview_url || item.image?.url || '';
                img.alt = item.name || 'Destino';
                img.loading = 'lazy';
                img.addEventListener('error', () => { img.src = this.placeholderSvg; }, { once: true });
            }
            const title = clone.querySelector('.destino-title');
            if (title) title.textContent = item.name || '';
            const description = clone.querySelector('.destino-description');
            if (description) description.textContent = item.description || '';

            const link = clone.querySelector('.destino-link');
            const card = clone.querySelector('.destino-card');
            if (item.slug) {
                const base = typeof window.appBasePath === 'string' ? window.appBasePath : '';
                const href = base + '/destinos/' + encodeURIComponent(item.slug);
                if (link) {
                    link.href = href;
                    link.addEventListener('click', (e) => e.stopPropagation());
                }
                if (card) {
                    card.style.cursor = 'pointer';
                    card.addEventListener('click', (e) => {
                        if (e.target.closest('.destino-link')) return;
                        window.location.href = href;
                    });
                }
            }
            this.container.appendChild(clone);
        });
    },

    buildPaginationLinks(meta) {
        const current = Number(meta.current_page) || 1;
        const last = Number(meta.last_page) || 1;
        const links = [];
        if (current > 1) links.push({ label: 'Anterior', url: null, page: current - 1, active: false });
        links.push({ label: String(current), url: null, page: current, active: true });
        if (current < last) links.push({ label: 'Siguiente', url: null, page: current + 1, active: false });
        return links;
    },

    renderPagination(meta) {
        if (!this.paginationContainer) return;
        this.paginationContainer.textContent = '';

        const totalPages = Number(meta?.last_page || 1);
        if (Number.isFinite(totalPages) && totalPages <= 1) {
            this.paginationContainer.classList.add('hidden');
            return;
        }
        this.paginationContainer.classList.remove('hidden');

        let links = meta.links && meta.links.length > 0 ? meta.links : this.buildPaginationLinks(meta);
        // Evitar duplicados (p. ej. si la API devuelve links duplicados)
        const seen = new Set();
        links = links.filter((link) => {
            const key = `${link.label ?? ''}-${link.page ?? ''}-${link.url ?? ''}-${link.active ?? false}`;
            if (seen.has(key)) return false;
            seen.add(key);
            return true;
        });
        if (links.length === 0) return;

        const decodeHtml = (html) => {
            const txt = document.createElement('textarea');
            txt.innerHTML = html;
            return txt.value;
        };
        const isFirstPage = Number(meta.current_page) === 1;
        const isLastPage = Number(meta.current_page) === Number(meta.last_page);

        links.forEach((link) => {
            let labelText = decodeHtml(link.label || '');
            const normalized = labelText.toLowerCase().trim();
            if (normalized === 'pagination.previous' || /previous|«/i.test(labelText)) labelText = 'Anterior';
            else if (normalized === 'pagination.next' || /next|»/i.test(labelText)) labelText = 'Siguiente';

            if ((isFirstPage || (!link.url && link.page == null)) && /previous|anterior|«/i.test(labelText)) return;
            if ((isLastPage || (!link.url && link.page == null)) && /next|siguiente|»/i.test(labelText)) return;

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.textContent = labelText;
            const isActive = link.active;
            const isDisabled = !link.url && link.page == null;
            btn.className = `px-4 py-2 rounded-lg font-bold transition-all uppercase shadow-sm ${
                isActive 
                    ? 'bg-verde-bosque text-white border border-verde-bosque' 
                    : isDisabled
                    ? 'bg-gray-100 text-gray-300 cursor-not-allowed border border-gray-300'
                    : 'bg-gray-100 text-verde-bosque border border-gray-300 hover:bg-verde-bosque hover:text-white active:transform active:scale-95'
            }`;

            if (isDisabled) btn.disabled = true;
            else if (link.page != null) {
                btn.addEventListener('click', () => {
                    this.currentPage = link.page;
                    this.fetchDestinos(link.page);
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                });
            } else if (link.url) {
                try {
                    const urlObj = new URL(link.url, window.location.origin);
                    const pageParam = urlObj.searchParams.get('page');
                    if (pageParam) {
                        btn.addEventListener('click', () => {
                            this.currentPage = pageParam;
                            this.fetchDestinos(pageParam);
                            window.scrollTo({ top: 0, behavior: 'smooth' });
                        });
                    }
                } catch (e) { this._log('warn', 'URL inválida en paginación:', link.url); }
            }
            this.paginationContainer.appendChild(btn);
        });
    },
});

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        if (document.getElementById('destinos-container')) window.destinosManager.init();
    });
} else {
    if (document.getElementById('destinos-container')) window.destinosManager.init();
}
