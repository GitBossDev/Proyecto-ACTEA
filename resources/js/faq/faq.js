/**
 * Gestor de FAQ (Preguntas Frecuentes) - Conexion dinamica con backend
 *
 * Mapeo visual (según imagen suministrada):
 *  - Header / Hero:
 *      - Título principal: ubicado en Blade -> <h1> (Preguntas Frecuentes)
 *      - Subtítulo: ubicado en Blade -> <p> (texto breve bajo título)
 *  - Categoría: Sección con título y lista de FAQ
 *      - Título categoría: .faq-category-title
 *  - Elemento FAQ (pregunta-respuesta):
 *      - Pregunta: .faq-question (botón expandible)
 *      - Texto pregunta: .faq-question-text
 *      - Icono: .faq-icon (se rota al expandir)
 *      - Respuesta: .faq-answer (se expande/contrae)
 *      - Texto respuesta: .faq-answer-text
 */

// Configuración del manager
window.faqManager = window.faqManager || {};
Object.assign(window.faqManager, {
    // Configuración de init / retries para evitar condiciones de carrera al cargar el DOM
    initAttempts: 0,
    MAX_INIT_ATTEMPTS: 5,
    INIT_RETRY_DELAY_MS: 200,

    // Si se necesita ver logs en desarrollo, activar `debug` desde la consola: window.faqManager.debug = true
    debug: window.faqManager.debug ?? false,
    _log(type, ...args) {
        try {
            if (this.debug && window.console && typeof window.console[type] === 'function') {
                window.console[type](...args);
            }
        } catch (e) { /* no-op */ }
    },

    // Elementos DOM
    container: null,
    categoryTemplate: null,
    itemTemplate: null,

    // Configuracion API
    API_TIMEOUT: 10000,
    API_RETRY_COUNT: 2,
    API_RETRY_DELAY: 1000,

    // Estado interno
    isLoading: false,

    init() {
        this._log('log', 'Inicializando gestion dinamica de FAQ...');

        // Intentamos obtener referencias al DOM; si no existen todavía reintentamos unas veces
        const tryInit = () => {
            this.container = document.getElementById('faq-categories-container');
            this.categoryTemplate = document.getElementById('faq-category-template');
            this.itemTemplate = document.getElementById('faq-item-template');

            if (!this.container || !this.categoryTemplate || !this.itemTemplate) {
                this.initAttempts = (this.initAttempts || 0) + 1;
                if (this.initAttempts < this.MAX_INIT_ATTEMPTS) {
                    this._log('warn', 'faqManager: elementos DOM faltantes, reintentando init', this.initAttempts);
                    setTimeout(tryInit, this.INIT_RETRY_DELAY_MS);
                    return;
                }

                this._log('warn', 'faqManager: elementos DOM faltantes', { container: this.container, templates: { category: this.categoryTemplate, item: this.itemTemplate } });
                return;
            }

            this.fetchFaq();
        };

        tryInit();
    },

    // Obtiene las FAQ desde la API, con manejo de errores y reintentos, y luego las renderiza
    async fetchFaq() {
        if (this.isLoading) return;
        this.isLoading = true;

        try {
            const lang = document.documentElement.lang?.startsWith('en') ? 'en' : 'es';
            const response = await this.fetchFromAPI('/api/faqs', { lang });
            if (!response.ok) throw response.error;

            const categories = this.normalizeFaqResponse(response.data);
            this.renderCategories(categories);
        } catch (err) {
            this._log('warn', 'faqManager.fetchFaq failed:', err);
            this.renderCategories([]);
        } finally {
            this.isLoading = false;
        }
    },

    // Obtiene la URL base de la API, con lógica para desarrollo y producción
    getApiBaseURL() {
        if (window.apiConfig && typeof window.apiConfig.getBaseURL === 'function') {
            return window.apiConfig.getBaseURL();
        }
        if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
            return 'http://localhost:8000/api';
        }
        return 'https://proyectoactea.com/api';
    },

    // Realiza una petición GET a la API con manejo de errores y reintentos
    async fetchFromAPI(endpoint, params = {}) {
        // Construir URL con parámetros de consulta
        const url = new URL(endpoint, this.getApiBaseURL());
        // Agregar parámetros de consulta a la URL
        Object.entries(params).forEach(([key, value]) => {
            // Solo agregar el parámetro si su valor no es undefined o null
            if (value !== undefined && value !== null) {
                // Agregar el parámetro a la URL
                url.searchParams.append(key, value);
            }
        });

        // Variable para almacenar el último error ocurrido en los intentos
        let lastError = null;

        // Intentar la petición con reintentos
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
                return { ok: true, data };
            } catch (err) {
                lastError = err;
                this._log('warn', `Intento ${attempt + 1}/${this.API_RETRY_COUNT + 1} fallido:`, err.message);

                if (attempt < this.API_RETRY_COUNT) {
                    const delay = this.API_RETRY_DELAY * Math.pow(2, attempt);
                    await new Promise(resolve => setTimeout(resolve, delay));
                }
            }
        }

        return { ok: false, error: lastError };
    },

    normalizeFaqResponse(data) {
        let categories = [];

        if (Array.isArray(data)) {
            categories = data;
        } else if (Array.isArray(data?.data)) {
            categories = data.data;
        } else if (Array.isArray(data?.data?.data)) {
            categories = data.data.data;
        }

        return categories.map((category) => ({
            category: category.category || category.name || '',
            items: Array.isArray(category.items)
                ? category.items
                : (Array.isArray(category.questions) ? category.questions : [])
        }));
    },

    renderCategories(categories) {
        if (!this.container || !this.categoryTemplate || !this.itemTemplate) {
            this._log('warn', 'faqManager.renderCategories: elementos necesarios no disponibles');
            return;
        }

        // Limpiar contenedor
        while (this.container.firstChild) this.container.removeChild(this.container.firstChild);

        this._log('debug', 'faqManager.renderCategories: renderizando', categories.length, 'categorías');

        try {
            // Comprobamos si hay elementos
            if (!Array.isArray(categories) || categories.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'col-span-full text-center py-12 text-gray-500';
                empty.textContent = 'No hay preguntas frecuentes disponibles en este momento.';
                this.container.appendChild(empty);
                return;
            }

            categories.forEach(category => {
                // Clonar template de categoría
                const categoryClone = this.categoryTemplate.content.cloneNode(true);

                // Establecer título de categoría
                const categoryTitle = categoryClone.querySelector('.faq-category-title');
                if (categoryTitle) categoryTitle.textContent = category.category || '';

                // Obtener el contenedor de la lista
                const faqList = categoryClone.querySelector('.faq-list');
                if (faqList && Array.isArray(category.items)) {
                    // Renderizar cada pregunta-respuesta
                    category.items.forEach(item => {
                        const itemClone = this.itemTemplate.content.cloneNode(true);

                        // Introducción de datos por HTML para permitir formato básico
                        // Establecer pregunta (permitir HTML basico)
                        const questionText = itemClone.querySelector('.faq-question-text');
                        if (questionText) questionText.innerHTML = this.sanitizeHtml(item.question || '');

                        // Establecer respuesta (permitir HTML basico)
                        const answerText = itemClone.querySelector('.faq-answer-text');
                        if (answerText) answerText.innerHTML = this.sanitizeHtml(item.answer || '');

                        // Obtener botón pregunta y div respuesta
                        const questionBtn = itemClone.querySelector('.faq-question');
                        const answerDiv = itemClone.querySelector('.faq-answer');
                        const icon = itemClone.querySelector('.faq-icon');

                        // Configurar comportamiento de expansión
                        if (questionBtn && answerDiv) {
                            questionBtn.addEventListener('click', () => {
                                const isExpanded = questionBtn.getAttribute('aria-expanded') === 'true';
                                
                                if (isExpanded) {
                                    // Contraer
                                    questionBtn.setAttribute('aria-expanded', 'false');
                                    answerDiv.classList.remove('max-h-96');
                                    answerDiv.classList.add('max-h-0');
                                    if (icon) icon.style.transform = 'rotate(0deg)';
                                } else {
                                    // Expandir
                                    questionBtn.setAttribute('aria-expanded', 'true');
                                    answerDiv.classList.remove('max-h-0');
                                    answerDiv.classList.add('max-h-96');
                                    if (icon) icon.style.transform = 'rotate(45deg)';
                                }
                            });
                        }

                        faqList.appendChild(itemClone);
                    });
                }

                this.container.appendChild(categoryClone);
            });
        } catch (err) {
            this._log('error', 'faqManager.renderCategories error:', err);
        }
    }
,
    // Sanitiza HTML basico para evitar scripts/eventos peligrosos
    sanitizeHtml(html) {
        const template = document.createElement('template');
        template.innerHTML = html;

        const blockedTags = new Set(['script', 'style', 'iframe', 'object', 'embed']);
        const walker = document.createTreeWalker(template.content, NodeFilter.SHOW_ELEMENT, null);

        const nodesToRemove = [];
        while (walker.nextNode()) {
            const el = walker.currentNode;
            const tagName = el.tagName.toLowerCase();
            if (blockedTags.has(tagName)) {
                nodesToRemove.push(el);
                continue;
            }

            // Eliminar atributos on* y javascript: en href/src
            [...el.attributes].forEach((attr) => {
                const name = attr.name.toLowerCase();
                const value = attr.value || '';

                if (name.startsWith('on')) {
                    el.removeAttribute(attr.name);
                    return;
                }

                if ((name === 'href' || name === 'src') && value.trim().toLowerCase().startsWith('javascript:')) {
                    el.removeAttribute(attr.name);
                }
            });
        }

        nodesToRemove.forEach((node) => node.remove());
        return template.innerHTML;
    }
});

// Inicializar cuando el documento esté listo
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => window.faqManager.init());
} else {
    window.faqManager.init();
}
