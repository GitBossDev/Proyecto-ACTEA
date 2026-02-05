/**
 * Gestor de FAQ (Preguntas Frecuentes) - Entorno de Pruebas con JSON estático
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

    // JSON de FAQ (Inyectado directamente para pruebas)
    // Estructura: array de categorías, cada una con título y lista de FAQs
    mockFaqResponse: {
        "data": [
            {
                "id": 1,
                "category": "Información General",
                "items": [
                    {
                        "id": 1,
                        "question": "¿Cuál es el mejor momento para visitar Alto Campoo?",
                        "answer": "Alto Campoo es un destino atractivo durante todo el año. En primavera y verano podrás disfrutar de temperaturas agradables ideales para senderismo. En otoño los bosques se tiñen de colores espectaculares. El invierno es perfecto para actividades de nieve y esquí."
                    },
                    {
                        "id": 2,
                        "question": "¿Necesito reservar con antelación?",
                        "answer": "Para las rutas de libre acceso no es necesario reservar. Sin embargo, si deseas participar en actividades guiadas, talleres o experiencias especiales, te recomendamos reservar con al menos una semana de antelación, especialmente en temporada alta."
                    },
                    {
                        "id": 3,
                        "question": "¿Hay aparcamiento disponible?",
                        "answer": "Sí, contamos con varios aparcamientos gratuitos en los principales puntos de acceso a las rutas. Durante los fines de semana y festivos en temporada alta, estos pueden llenarse, por lo que recomendamos llegar temprano."
                    },
                    {
                        "id": 4,
                        "question": "¿Es apto para familias con niños pequeños?",
                        "answer": "Absolutamente. Tenemos rutas de diferentes niveles de dificultad. Las rutas marcadas como 'Baja' son perfectas para familias con niños pequeños. Además, ofrecemos actividades especiales diseñadas específicamente para los más pequeños."
                    }
                ]
            },
            {
                "id": 2,
                "category": "Rutas y Seguridad",
                "items": [
                    {
                        "id": 5,
                        "question": "¿Qué debo llevar para hacer una ruta?",
                        "answer": "Te recomendamos llevar: calzado apropiado para montaña, ropa por capas, protección solar, agua suficiente, algo de comida, un pequeño botiquín, móvil cargado, y opcionalmente bastones de senderismo y un mapa de la zona."
                    },
                    {
                        "id": 6,
                        "question": "¿Hay cobertura de móvil en las rutas?",
                        "answer": "La cobertura móvil varía según la zona y el operador. En las áreas más cercanas a los pueblos suele haber buena cobertura, pero en zonas de montaña puede ser limitada o inexistente. Siempre informa a alguien de tu plan de ruta antes de salir."
                    },
                    {
                        "id": 7,
                        "question": "¿Las rutas están señalizadas?",
                        "answer": "Sí, todas nuestras rutas oficiales están debidamente señalizadas con postes indicadores y marcas de pintura. También proporcionamos mapas descargables en formato PDF y archivos KML para GPS."
                    },
                    {
                        "id": 8,
                        "question": "¿Qué hago en caso de emergencia?",
                        "answer": "En caso de emergencia, llama al 112. Intenta proporcionar tu ubicación exacta. Si llevas la ruta descargada en el móvil, podrás indicar tus coordenadas. En nuestro centro de visitantes hay personal entrenado en primeros auxilios."
                    }
                ]
            },
            {
                "id": 3,
                "category": "Servicios e Instalaciones",
                "items": [
                    {
                        "id": 9,
                        "question": "¿Hay restaurantes o lugares donde comer?",
                        "answer": "En Alto Campoo encontrarás varios restaurantes y bares. También hay áreas de picnic habilitadas en diferentes puntos. Te recomendamos llevar tu propia comida si planeas hacer rutas largas alejadas de los núcleos principales."
                    },
                    {
                        "id": 10,
                        "question": "¿Se admiten mascotas?",
                        "answer": "Sí, las mascotas son bienvenidas en la mayoría de las rutas, siempre que vayan atadas y sus dueños recojan los excrementos. En algunas zonas protegidas puede haber restricciones específicas que estarán debidamente señalizadas."
                    },
                    {
                        "id": 11,
                        "question": "¿Hay alojamiento en la zona?",
                        "answer": "Sí, en la zona de Alto Campoo y pueblos cercanos encontrarás una amplia variedad de opciones: hoteles, casas rurales, apartamentos y campings. Te recomendamos reservar con antelación, especialmente en temporada alta."
                    },
                    {
                        "id": 12,
                        "question": "¿Puedo alquilar equipo de senderismo?",
                        "answer": "Sí, en nuestro centro de visitantes ofrecemos alquiler de bastones, mochilas, GPS y otros equipos básicos. Para actividades especializadas como esquí o escalada, contamos con tiendas especializadas en la zona."
                    }
                ]
            }
        ]
    },

    init() {
        this._log('log', "Iniciando faqManager en modo pruebas...");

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

    async fetchFaq() {
        // Usamos el endpoint /api/faq para obtener las preguntas frecuentes
        const url = '/api/faq';
        try {
            const response = await fetch(url);
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const data = await response.json();
            this._log('debug', 'faqManager.fetchFaq: respuesta API', data);

            // Detectamos varias formas en que la API puede devolver el FAQ
            let categories = [];

            if (Array.isArray(data)) {
                // Respuesta directa: [ ... ]
                categories = data;
            } else if (Array.isArray(data.data)) {
                // Forma común: { data: [ ... ] }
                categories = data.data;
            } else if (Array.isArray(data.data?.data)) {
                // Caso anidado: { data: { data: [ ... ] } }
                categories = data.data.data;
            } else {
                // No hay lista reconocible
                categories = [];
            }

            this.renderCategories(categories);

            // Si la API devuelve 0 elementos en entorno local, hacer fallback a mock para pruebas
            if (categories.length === 0 && (window.location.hostname === '127.0.0.1' || window.location.hostname === 'localhost')) {
                this._log('info', 'faqManager.fetchFaq: API devolvió 0 elementos en entorno local, usando mock para pruebas.');
                setTimeout(() => {
                    this.renderCategories(this.mockFaqResponse.data);
                }, 0);
            }
        } catch (err) {
            this._log('warn', 'faqManager.fetchFaq failed, usando datos de prueba:', err);
            // Fallback a mock para entorno de pruebas
            setTimeout(() => {
                this.renderCategories(this.mockFaqResponse.data);
            }, 400);
        }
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

                        // Establecer pregunta
                        const questionText = itemClone.querySelector('.faq-question-text');
                        if (questionText) questionText.textContent = item.question || '';

                        // Establecer respuesta
                        const answerText = itemClone.querySelector('.faq-answer-text');
                        if (answerText) answerText.textContent = item.answer || '';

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
});

// Inicializar cuando el documento esté listo
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => window.faqManager.init());
} else {
    window.faqManager.init();
}
