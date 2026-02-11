/**
 * Carrusel de rutas destacadas (inicio).
 *
 * Carga las 5 rutas más visitadas desde GET /api/routes/featured y las pinta
 * en #carousel-track clonando #ruta-destacada-card-template. Al hacer click
 * en una carta envía POST /rutas/{slug}/view (una vez por sesión) y navega
 * a la página de la ruta. Los botones prev/next los maneja carrousel.js.
 */

window.carrouselRutasManager = window.carrouselRutasManager || {};
Object.assign(window.carrouselRutasManager, {
    API_TIMEOUT: 10000,
    API_RETRY_COUNT: 2,
    API_RETRY_DELAY: 1000,
    debug: window.carrouselRutasManager?.debug ?? false,

    _log(type, ...args) {
        try {
            if (this.debug && window.console && typeof window.console[type] === 'function') {
                window.console[type]('[carrouselRutasManager]', ...args);
            }
        } catch (e) { /* no-op */ }
    },

    getApiBaseURL() {
        if (window.apiConfig && typeof window.apiConfig.getBaseURL === 'function') {
            return window.apiConfig.getBaseURL();
        }
        if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
            return window.location.origin + '/api';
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
        let lastError = null;
        for (let attempt = 0; attempt <= this.API_RETRY_COUNT; attempt++) {
            try {
                const controller = new AbortController();
                const timeoutId = setTimeout(() => controller.abort(), this.API_TIMEOUT);
                const response = await fetch(url.toString(), {
                    method: 'GET',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: controller.signal,
                });
                clearTimeout(timeoutId);
                if (!response.ok) throw new Error(`HTTP ${response.status}`);
                const data = await response.json();
                return { ok: true, data };
            } catch (err) {
                lastError = err;
                if (attempt < this.API_RETRY_COUNT) {
                    await new Promise(r => setTimeout(r, this.API_RETRY_DELAY * Math.pow(2, attempt)));
                }
            }
        }
        return { ok: false, error: lastError };
    },

    formatearDuracion(minutos) {
        if (minutos == null) return 'N/A';
        const h = Math.floor(minutos / 60);
        const m = minutos % 60;
        return m > 0 ? `${h}h ${m}m` : `${h}h`;
    },

    async registrarVisita(slug) {
        const base = typeof window.appBasePath === 'string' ? window.appBasePath : '';
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        try {
            await fetch(base + '/rutas/' + encodeURIComponent(slug) + '/view', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': token,
                },
            });
        } catch (e) {
            this._log('warn', 'registrarVisita:', e.message);
        }
    },

    renderCards(rutas) {
        const track = document.getElementById('carousel-track');
        const template = document.getElementById('ruta-destacada-card-template');
        if (!track || !template || !Array.isArray(rutas) || rutas.length === 0) return;

        while (track.firstChild) track.removeChild(track.firstChild);

        const placeholderImg = document.querySelector('meta[name="placeholder-rutas-img"]')?.getAttribute('content')
            || (window.location.origin + '/assets/img/herorutas.jpg');

        rutas.forEach((ruta) => {
            const clone = template.content.cloneNode(true);
            const card = clone.querySelector('.ruta-destacada-card');
            const img = clone.querySelector('.ruta-destacada-img');
            const name = clone.querySelector('.ruta-destacada-name');
            const dificultad = clone.querySelector('.ruta-destacada-dificultad');
            const duracion = clone.querySelector('.ruta-destacada-duracion');
            const distancia = clone.querySelector('.ruta-destacada-distancia');
            const descripcion = clone.querySelector('.ruta-destacada-descripcion');
            const link = clone.querySelector('.ruta-destacada-link');

            const slug = ruta.slug || '';
            const base = typeof window.appBasePath === 'string' ? window.appBasePath : '';
            const urlRuta = slug ? base + '/rutas/' + encodeURIComponent(slug) : '#';

            if (img) {
                img.src = ruta.image_preview || placeholderImg;
                img.alt = ruta.name || 'Ruta';
            }
            if (name) name.textContent = ruta.name || '';
            if (dificultad) dificultad.textContent = (ruta.difficulty ? ruta.difficulty.charAt(0).toUpperCase() + ruta.difficulty.slice(1) : 'Media');
            if (duracion) duracion.textContent = this.formatearDuracion(ruta.duration_minutes);
            if (distancia) distancia.textContent = ruta.distance_km != null ? ruta.distance_km + ' km' : '';
            if (descripcion) descripcion.textContent = (ruta.description || '').substring(0, 90) + (ruta.description && ruta.description.length > 90 ? '...' : '');
            if (link) link.href = urlRuta;

            const goToRuta = () => {
                if (!slug) return;
                this.registrarVisita(slug);
                window.location.href = urlRuta;
            };

            if (card) {
                card.addEventListener('click', (e) => {
                    if (e.target.closest('a.ruta-destacada-link')) return;
                    goToRuta();
                });
            }
            if (link) {
                link.addEventListener('click', (e) => {
                    e.preventDefault();
                    goToRuta();
                });
            }

            const wrap = document.createElement('div');
            wrap.className = 'snap-center shrink-0 w-[300px] md:w-[350px]';
            wrap.appendChild(clone);
            track.appendChild(wrap);
        });

        // Hacer que carrousel.js actualice la visibilidad de prev/next (se ejecutó con el track vacío en DOMContentLoaded).
        window.dispatchEvent(new Event('resize'));
    },

    init() {
        const track = document.getElementById('carousel-track');
        const template = document.getElementById('ruta-destacada-card-template');
        if (!track || !template) return;

        const run = async () => {
            const lang = typeof window.appLocale === 'string' ? window.appLocale : 'es';
            const response = await this.fetchFromAPI('/api/routes/featured', { lang });
            if (!response.ok) return;
            const list = Array.isArray(response.data?.data) ? response.data.data : (Array.isArray(response.data) ? response.data : []);
            this.renderCards(list);
        };

        run();
    },
});

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => window.carrouselRutasManager.init());
} else {
    window.carrouselRutasManager.init();
}
