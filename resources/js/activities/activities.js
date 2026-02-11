/**
 * activities.js - Listado y detalle de Actividades (API con fallback a mocks)
 * Ahora incluye navegación por subcategorías cargadas dinámicamente desde la API
 */

window.activitiesManager = {
    debug: false,
    currentSubcategoria: null,
    categoriesData: null,
    apiBaseUrl: '/api',
    _log(type, ...args) {
        try { if (this.debug && window.console && typeof window.console[type] === 'function') window.console[type](...args); } catch (e) { }
    },

    placeholderSvg: (function () {
        const svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 400"><rect width="100%" height="100%" fill="#f3f4f6"/><text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" fill="#9ca3af" font-family="Arial, sans-serif" font-size="24">Sin imagen</text></svg>';
        return 'data:image/svg+xml;utf8,' + encodeURIComponent(svg);
    })(),

    // Mapeo de imágenes para las categorías (placeholders locales)
    categoryImages: {
        'negocios-locales': '/assets/img/comercio-local.jpg',
        'donde-alojarse': '/assets/img/alojamiento.jpg',
        'gastronomia': '/assets/img/gastronomia.jpg',
        'cultura': '/assets/img/cultura.jpg'
    },

    // Datos organizados por subcategoría
    mockDataBySubcategoria: {
        'comercio-local': [
            {
                id: 1,
                title: 'Tienda de Productos Locales',
                slug: 'tienda-productos-locales',
                excerpt: 'Productos artesanales y locales de Cantabria.',
                image: {
                    url: 'https://images.unsplash.com/photo-1556740738-b6a63e27c4df?w=600&h=800&fit=crop',
                    preview_url: 'https://images.unsplash.com/photo-1556740738-b6a63e27c4df?w=600&h=800&fit=crop'
                },
                published_at: '2026-01-10T10:00:00+00:00',
                subcategoria: 'comercio-local'
            },
            {
                id: 2,
                title: 'Mercado de Abastos',
                slug: 'mercado-abastos',
                excerpt: 'Mercado tradicional con productos frescos de la zona.',
                image: {
                    url: 'https://images.unsplash.com/photo-1488459716781-31db52582fe9?w=600&h=800&fit=crop',
                    preview_url: 'https://images.unsplash.com/photo-1488459716781-31db52582fe9?w=600&h=800&fit=crop'
                },
                published_at: '2026-01-12T10:00:00+00:00',
                subcategoria: 'comercio-local'
            }
        ],
        'alojamiento': [
            {
                id: 3,
                title: 'Casa Rural El Roble',
                slug: 'casa-rural-el-roble',
                excerpt: 'Acogedora casa rural en plena naturaleza.',
                image: {
                    url: 'https://images.unsplash.com/photo-1510798831971-661eb04b3739?w=600&h=800&fit=crop',
                    preview_url: 'https://images.unsplash.com/photo-1510798831971-661eb04b3739?w=600&h=800&fit=crop'
                },
                published_at: '2026-01-08T10:00:00+00:00',
                subcategoria: 'alojamiento'
            },
            {
                id: 4,
                title: 'Hotel Rural La Montaña',
                slug: 'hotel-rural-montana',
                excerpt: 'Hotel con vistas espectaculares a la montaña.',
                image: {
                    url: 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=600&h=800&fit=crop',
                    preview_url: 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=600&h=800&fit=crop'
                },
                published_at: '2026-01-05T10:00:00+00:00',
                subcategoria: 'alojamiento'
            }
        ],
        'gastronomia': [
            {
                id: 5,
                title: 'Restaurante El Valle',
                slug: 'restaurante-el-valle',
                excerpt: 'Cocina tradicional cántabra con productos de temporada.',
                image: {
                    url: 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=600&h=800&fit=crop',
                    preview_url: 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=600&h=800&fit=crop'
                },
                published_at: '2026-01-15T10:00:00+00:00',
                subcategoria: 'gastronomia'
            },
            {
                id: 6,
                title: 'Quesería Artesanal',
                slug: 'queseria-artesanal',
                excerpt: 'Quesos elaborados con leche de vacas de la región.',
                image: {
                    url: 'https://images.unsplash.com/photo-1486297678162-eb2a19b0a32d?w=600&h=800&fit=crop',
                    preview_url: 'https://images.unsplash.com/photo-1486297678162-eb2a19b0a32d?w=600&h=800&fit=crop'
                },
                published_at: '2026-01-18T10:00:00+00:00',
                subcategoria: 'gastronomia'
            }
        ],
        'cultura': [
            {
                id: 7,
                title: 'Museo Etnográfico',
                slug: 'museo-etnografico',
                excerpt: 'Descubre la historia y tradiciones de la región.',
                image: {
                    url: 'https://images.unsplash.com/photo-1539037116277-4db20889f2d4?w=600&h=800&fit=crop',
                    preview_url: 'https://images.unsplash.com/photo-1539037116277-4db20889f2d4?w=600&h=800&fit=crop'
                },
                published_at: '2026-01-20T10:00:00+00:00',
                subcategoria: 'cultura'
            },
            {
                id: 8,
                title: 'Iglesia Románica de San Pedro',
                slug: 'iglesia-romanica-san-pedro',
                excerpt: 'Joya del románico rural del siglo XII.',
                image: {
                    url: 'https://images.unsplash.com/photo-1478738073861-1f47afb4fff9?w=600&h=800&fit=crop',
                    preview_url: 'https://images.unsplash.com/photo-1478738073861-1f47afb4fff9?w=600&h=800&fit=crop'
                },
                published_at: '2026-01-22T10:00:00+00:00',
                subcategoria: 'cultura'
            }
        ]
    },

    // Mock para compatibilidad con código existente (deprecated, usar mockDataBySubcategoria)
    mockListResponse: {
        data: [],
        meta: { links: [] }
    },

    mockDetailResponse: {
        data: {
            id: 1,
            title: 'Tienda de Productos Locales',
            slug: 'tienda-productos-locales',
            content: '<p>Tienda especializada en productos artesanales y locales de Cantabria.</p><p>Encontrarás quesos, embutidos, miel, conservas y otros productos típicos de la región.</p>',
            images: ['/assets/img/ruta1index.jpg', '/assets/img/ruta3index.jpg'],
            published_at: '2026-01-10T10:00:00+00:00'
        }
    },

    mockDetailsBySlug: {
        'tienda-productos-locales': {
            id: 1,
            title: 'Tienda de Productos Locales',
            slug: 'tienda-productos-locales',
            content: '<p>Tienda especializada en productos artesanales y locales de Cantabria.</p><p>Encontrarás quesos, embutidos, miel, conservas y otros productos típicos de la región.</p>',
            images: ['/assets/img/ruta1index.jpg'],
            published_at: '2026-01-10T10:00:00+00:00'
        },
        'mercado-abastos': {
            id: 2,
            title: 'Mercado de Abastos',
            slug: 'mercado-abastos',
            content: '<p>Mercado tradicional con productos frescos de la zona.</p><p>Pescado, carne, verduras y frutas de temporada directamente de los productores.</p>',
            images: ['/assets/img/ruta2index.jpg'],
            published_at: '2026-01-12T10:00:00+00:00'
        },
        'casa-rural-el-roble': {
            id: 3,
            title: 'Casa Rural El Roble',
            slug: 'casa-rural-el-roble',
            content: '<p>Acogedora casa rural en plena naturaleza, perfecta para desconectar.</p><p>Capacidad para 6 personas, chimenea, jardín y vistas a la montaña.</p>',
            images: ['/assets/img/ruta3index.jpg'],
            published_at: '2026-01-08T10:00:00+00:00'
        },
        'hotel-rural-montana': {
            id: 4,
            title: 'Hotel Rural La Montaña',
            slug: 'hotel-rural-montana',
            content: '<p>Hotel con vistas espectaculares a la montaña.</p><p>Habitaciones confortables, restaurante con cocina local y spa.</p>',
            images: ['/assets/img/ruta4index.jpg'],
            published_at: '2026-01-05T10:00:00+00:00'
        },
        'restaurante-el-valle': {
            id: 5,
            title: 'Restaurante El Valle',
            slug: 'restaurante-el-valle',
            content: '<p>Cocina tradicional cántabra con productos de temporada.</p><p>Especialidad en cocidos, guisos de caza y postres caseros.</p>',
            images: ['/assets/img/ruta1index.jpg'],
            published_at: '2026-01-15T10:00:00+00:00'
        },
        'queseria-artesanal': {
            id: 6,
            title: 'Quesería Artesanal',
            slug: 'queseria-artesanal',
            content: '<p>Quesos elaborados con leche de vacas de la región.</p><p>Visitas guiadas y degustación de sus distintas variedades de queso.</p>',
            images: ['/assets/img/ruta2index.jpg'],
            published_at: '2026-01-18T10:00:00+00:00'
        },
        'museo-etnografico': {
            id: 7,
            title: 'Museo Etnográfico',
            slug: 'museo-etnografico',
            content: '<p>Descubre la historia y tradiciones de la región.</p><p>Colección de herramientas agrícolas, trajes típicos y objetos cotidianos de antaño.</p>',
            images: ['/assets/img/ruta3index.jpg'],
            published_at: '2026-01-20T10:00:00+00:00'
        },
        'iglesia-romanica-san-pedro': {
            id: 8,
            title: 'Iglesia Románica de San Pedro',
            slug: 'iglesia-romanica-san-pedro',
            content: '<p>Joya del románico rural del siglo XII.</p><p>Destaca por sus capiteles decorados y su ábside semicircular. Horario de visitas: 10:00 - 14:00 y 16:00 - 19:00.</p>',
            images: ['/assets/img/ruta4index.jpg'],
            published_at: '2026-01-22T10:00:00+00:00'
        }
    },

    // Inicializador que detecta si estamos en listado o en detalle
    init() {
        document.addEventListener('DOMContentLoaded', () => {
            // Listado
            const listContainer = document.getElementById('actividades-container');
            if (listContainer) {
                this.initList();
            }

            // Detalle
            const detailPage = document.getElementById('actividad-page');
            if (detailPage) {
                this.initDetail(detailPage.dataset.slug);
            }
        });
    },

    async initList() {
        const subcategoriasContainer = document.getElementById('subcategorias-container');
        const loadingIndicator = document.getElementById('subcategorias-loading');
        const actividadesContainer = document.getElementById('actividades-container');
        const breadcrumbContainer = document.getElementById('breadcrumb-container');
        const breadcrumbBack = document.getElementById('breadcrumb-back');
        const breadcrumbTitle = document.getElementById('breadcrumb-title');
        const template = document.getElementById('actividad-card-template');
        const pagContainer = document.getElementById('actividades-paginacion');

        // Cargar categorías desde la API
        await this.loadCategories(subcategoriasContainer, loadingIndicator);

        // Configurar botón de volver
        if (breadcrumbBack) {
            breadcrumbBack.addEventListener('click', () => {
                this.showSubcategorias({
                    subcategoriasContainer,
                    actividadesContainer,
                    breadcrumbContainer,
                    pagContainer
                });
            });
        }
    },

    async loadCategories(container, loadingIndicator) {
        try {
            const response = await fetch(`${this.apiBaseUrl}/activity-categories`);
            
            if (!response.ok) {
                throw new Error('No se pudieron cargar las categorías');
            }

            const json = await response.json();
            this.categoriesData = json.data;
            
            this.renderCategories(container, loadingIndicator);

        } catch (error) {
            this._log('error', 'Error al cargar categorías:', error);
            
            // Fallback a datos mock si falla la API
            this.categoriesData = this.getMockCategories();
            this.renderCategories(container, loadingIndicator);
        }
    },

    getMockCategories() {
        return [
            { id: 1, name: 'Negocios locales', slug: 'negocios-locales', order: 1 },
            { id: 2, name: 'Donde alojarse', slug: 'donde-alojarse', order: 2 },
            { id: 3, name: 'Gastronomía', slug: 'gastronomia', order: 3 },
            { id: 4, name: 'Cultura', slug: 'cultura', order: 4 }
        ];
    },

    renderCategories(container, loadingIndicator) {
        // Ocultar loading
        if (loadingIndicator) {
            loadingIndicator.classList.add('hidden');
        }

        // Limpiar contenedor
        const categoriasExistentes = container.querySelectorAll('.subcategoria-card');
        categoriasExistentes.forEach(card => card.remove());

        if (!this.categoriesData || this.categoriesData.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'col-span-full text-center py-12 text-gray-500';
            empty.textContent = 'No hay categorías disponibles.';
            container.appendChild(empty);
            return;
        }

        // Renderizar cada categoría
        this.categoriesData.forEach(category => {
            const card = this.createCategoryCard(category);
            container.appendChild(card);
        });
    },

    createCategoryCard(category) {
        const article = document.createElement('article');
        article.className = 'subcategoria-card group relative rounded-xl overflow-hidden cursor-pointer shadow-md hover:shadow-xl transition-shadow';
        article.dataset.subcategoria = category.slug;
        article.dataset.categoryName = category.name;

        const imageUrl = this.categoryImages[category.slug] || '/assets/img/heroactividades.jpg';

        article.innerHTML = `
            <div class="relative aspect-[3/2] overflow-hidden">
                <img class="w-full h-full object-cover transition duration-500 group-hover:scale-110" 
                     src="${imageUrl}" 
                     alt="${category.name}"
                     onerror="this.src='/assets/img/heroactividades.jpg'">
                
                <div class="absolute inset-0 bg-gradient-to-t from-negro-profundo/90 via-negro-profundo/50 to-transparent flex items-end justify-center pb-4">
                    <h3 class="text-white text-xl md:text-2xl font-titulos font-bold uppercase tracking-wide text-center max-w-[90%] leading-snug group-hover:text-verde-claro transition">
                        ${category.name}
                    </h3>
                </div>
            </div>
        `;

        // Evento click
        article.addEventListener('click', () => {
            this.showActivitiesBySubcategoria(category.slug, category.name, {
                subcategoriasContainer: document.getElementById('subcategorias-container'),
                actividadesContainer: document.getElementById('actividades-container'),
                breadcrumbContainer: document.getElementById('breadcrumb-container'),
                breadcrumbTitle: document.getElementById('breadcrumb-title'),
                template: document.getElementById('actividad-card-template'),
                pagContainer: document.getElementById('actividades-paginacion')
            });
        });

        return article;
    },

    async showActivitiesBySubcategoria(subcategoriaSlug, subcategoriaName, elements) {
        const { subcategoriasContainer, actividadesContainer, breadcrumbContainer, breadcrumbTitle, template, pagContainer } = elements;
        
        this.currentSubcategoria = subcategoriaSlug;
        
        // Ocultar subcategorías y mostrar actividades
        if (subcategoriasContainer) subcategoriasContainer.classList.add('hidden');
        if (actividadesContainer) {
            actividadesContainer.classList.remove('hidden');
            
            // Mostrar loading
            const loadingPlaceholder = document.getElementById('actividades-loading-placeholder');
            if (loadingPlaceholder) loadingPlaceholder.classList.remove('hidden');
            
            // Limpiar actividades anteriores
            const oldCards = actividadesContainer.querySelectorAll('.actividad-card');
            oldCards.forEach(card => card.remove());
        }
        
        // Mostrar breadcrumb
        if (breadcrumbContainer) breadcrumbContainer.classList.remove('hidden');
        if (breadcrumbTitle) {
            breadcrumbTitle.textContent = subcategoriaName || subcategoriaSlug;
        }
        
        // Scroll suave al inicio de la sección
        window.scrollTo({ top: 0, behavior: 'smooth' });
        
        // Cargar actividades desde la API
        await this.loadActivitiesByCategory(subcategoriaSlug, actividadesContainer, template, pagContainer);
    },

    async loadActivitiesByCategory(categorySlug, container, template, pagContainer) {
        const loadingPlaceholder = document.getElementById('actividades-loading-placeholder');
        
        try {
            const response = await fetch(`${this.apiBaseUrl}/activity-categories/${encodeURIComponent(categorySlug)}`);
            
            if (!response.ok) {
                throw new Error('No se pudieron cargar las actividades');
            }

            const json = await response.json();
            const activities = json.data.activities || [];
            
            // Transformar los datos de la API al formato esperado
            const transformedActivities = activities.map(activity => ({
                id: activity.id,
                title: activity.name,
                slug: activity.slug,
                excerpt: activity.description,
                image: {
                    url: activity.image_preview || null,
                    preview_url: activity.image_preview || null
                },
                published_at: activity.published_at,
                subcategoria: categorySlug
            }));
            
            this.renderList(transformedActivities, container, template);
            
        } catch (error) {
            this._log('error', 'Error al cargar actividades:', error);
            
            // Fallback a mock si falla la API
            const mockActivities = this.mockDataBySubcategoria[categorySlug] || [];
            this.renderList(mockActivities, container, template);
        } finally {
            // Ocultar loading
            if (loadingPlaceholder) loadingPlaceholder.classList.add('hidden');
            
            // Limpiar paginación (por ahora no hay paginación)
            if (pagContainer) pagContainer.innerHTML = '';
        }
    },

    showSubcategorias(elements) {
        const { subcategoriasContainer, actividadesContainer, breadcrumbContainer, pagContainer } = elements;
        
        this.currentSubcategoria = null;
        
        // Mostrar subcategorías y ocultar actividades
        if (subcategoriasContainer) subcategoriasContainer.classList.remove('hidden');
        if (actividadesContainer) actividadesContainer.classList.add('hidden');
        
        // Ocultar breadcrumb
        if (breadcrumbContainer) breadcrumbContainer.classList.add('hidden');
        
        // Limpiar paginación
        if (pagContainer) pagContainer.innerHTML = '';
        
        // Scroll suave al inicio de la sección
        window.scrollTo({ top: 0, behavior: 'smooth' });
    },

    renderList(items, container, template) {
        while (container.firstChild) container.removeChild(container.firstChild);

        if (!Array.isArray(items) || items.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'col-span-full text-center py-12 text-gray-500';
            empty.textContent = 'No hay actividades disponibles en esta categoría.';
            container.appendChild(empty);
            return;
        }

        items.forEach(item => {
            const clone = template.content.cloneNode(true);
            const img = clone.querySelector('.actividad-img');
            if (img) {
                const thumb = item.image?.preview_url || item.image?.url || '';
                img.src = thumb || this.placeholderSvg;
                img.alt = item.title || 'Actividad';
                img.loading = 'lazy';
                img.addEventListener('error', () => { img.src = this.placeholderSvg; }, { once: true });
            }

            const titleEl = clone.querySelector('.actividad-title');
            if (titleEl) titleEl.textContent = item.title || '';

            const cardEl = clone.querySelector('.actividad-card');
            if (cardEl) cardEl.addEventListener('click', () => {
                try {
                    // Guardamos el detalle con la subcategoría actual
                    const detailData = {
                        ...item,
                        currentSubcategoria: this.currentSubcategoria
                    };
                    sessionStorage.setItem('actividad-detail', JSON.stringify(detailData));
                } catch (e) {
                    this._log('warn', 'activitiesManager: no se pudo guardar el detalle en sessionStorage');
                }
                window.location.href = `/actividades/${encodeURIComponent(item.slug)}`;
            });

            container.appendChild(clone);
        });
    },

    async initDetail(slug) {
        const loading = document.getElementById('actividad-loading');
        const detail = document.getElementById('actividad-detail');
        const heroImg = document.getElementById('actividad-hero-img');
        const heroTitle = document.getElementById('actividad-hero-title');
        const imagesContainer = document.getElementById('actividad-images');
        const contentEl = document.getElementById('actividad-contenido');
        const fechaWrapper = document.getElementById('actividad-fecha-wrapper');
        const fechaEl = document.getElementById('actividad-fecha-texto');
        const pdfContainer = document.getElementById('actividad-pdf-container');
        const pdfLinks = document.getElementById('actividad-pdf-links');

        // Intentamos fetch a la API
        try {
            const res = await fetch(`${this.apiBaseUrl}/other-activities/${encodeURIComponent(slug)}`);
            if (res.ok) {
                const json = await res.json();
                const activityData = json.data;
                
                // Transformar datos de la API al formato esperado
                const transformedData = {
                    id: activityData.id,
                    title: activityData.name,
                    slug: activityData.slug,
                    content: activityData.description,
                    image: activityData.image,
                    published_at: activityData.meta?.created_at || new Date().toISOString()
                };
                
                this.renderDetail(transformedData, {
                    heroImg,
                    heroTitle,
                    imagesContainer,
                    contentEl,
                    loading,
                    detail,
                    fechaWrapper,
                    fechaEl,
                    pdfContainer,
                    pdfLinks
                });
                return;
            }
            // no OK -> fallback a mock
        } catch (e) {
            this._log('warn', 'Error al cargar detalle desde API, usando fallback', e);
            // ignore and fallback
        }

        // Fallback a mock
        const cached = this.getCachedDetail(slug);
        const fallback = this.getMockDetailBySlug(slug);
        const merged = this.mergeDetailData(cached, fallback) || this.mockDetailResponse.data;

        this.renderDetail(merged, {
            heroImg,
            heroTitle,
            imagesContainer,
            contentEl,
            loading,
            detail,
            fechaWrapper,
            fechaEl,
            pdfContainer,
            pdfLinks
        });
    },

    getMockDetailBySlug(slug) {
        if (!slug) return null;
        return this.mockDetailsBySlug[slug] || null;
    },

    getCachedDetail(slug) {
        try {
            const raw = sessionStorage.getItem('actividad-detail');
            if (!raw) return null;
            const parsed = JSON.parse(raw);
            if (parsed && parsed.slug === slug) return parsed;
        } catch (e) {
            this._log('warn', 'activitiesManager: no se pudo leer sessionStorage');
        }
        return null;
    },

    mergeDetailData(primary, fallback) {
        if (!primary && !fallback) return null;
        return {
            ...(fallback || {}),
            ...(primary || {})
        };
    },

    renderDetail(data, els) {
        const {
            heroImg,
            heroTitle,
            imagesContainer,
            contentEl,
            loading,
            detail,
            fechaWrapper,
            fechaEl,
            pdfContainer,
            pdfLinks
        } = els;
        if (!data) {
            if (loading) loading.innerHTML = '<p class="text-red-500 font-bold">No se encontró la actividad.</p>';
            return;
        }

        heroTitle.textContent = data.title || '';
        const heroSrc = data.image?.url || data.image?.preview_url || (Array.isArray(data.images) ? data.images[0] : '');
        if (heroSrc) heroImg.src = heroSrc;
        heroImg.alt = data.image?.description || data.title || 'Actividad';
        heroImg.addEventListener('error', () => {
            heroImg.src = this.placeholderSvg;
        }, { once: true });

        if (fechaEl) {
            if (data.published_at) {
                const fecha = new Date(data.published_at).toLocaleDateString('es-ES', {
                    day: '2-digit', month: 'long', year: 'numeric'
                });
                fechaEl.textContent = fecha;
                if (fechaWrapper) fechaWrapper.classList.remove('hidden');
            } else if (fechaWrapper) {
                fechaWrapper.classList.add('hidden');
            }
        }

        // Imágenes adicionales desactivadas por requerimiento
        while (imagesContainer.firstChild) imagesContainer.removeChild(imagesContainer.firstChild);
        imagesContainer.classList.add('hidden');

        // Contenido (posible HTML). Sanitizar si existe DOMPurify
        if (window.DOMPurify && typeof DOMPurify.sanitize === 'function') {
            contentEl.innerHTML = DOMPurify.sanitize(data.content || '');
        } else {
            contentEl.innerHTML = data.content || '';
            if (data.content) this._log('warn', 'activitiesManager: HTML insertado sin sanitizar. Considera usar DOMPurify.');
        }

        if (pdfContainer && pdfLinks) {
            while (pdfLinks.firstChild) pdfLinks.removeChild(pdfLinks.firstChild);
            let pdfs = data.pdfs || data.pdf || [];
            if (!Array.isArray(pdfs)) pdfs = [pdfs];

            const validPdfs = pdfs.filter(pdf => pdf && (pdf.url || pdf.link));
            if (validPdfs.length > 0) {
                validPdfs.forEach(pdf => {
                    const link = document.createElement('a');
                    link.href = pdf.url || pdf.link;
                    link.target = '_blank';
                    link.rel = 'noopener noreferrer';
                    link.className = 'block w-full bg-verde-bosque text-white font-bold py-3 px-6 rounded-xl text-center hover:bg-verde-cerceta transition';
                    link.textContent = pdf.filename || pdf.name || 'Descargar documento';
                    pdfLinks.appendChild(link);
                });
                pdfContainer.classList.remove('hidden');
            } else {
                pdfContainer.classList.add('hidden');
            }
        }

        if (loading) loading.classList.add('hidden');
        if (detail) detail.classList.remove('hidden');
    }
};

window.activitiesManager.init();