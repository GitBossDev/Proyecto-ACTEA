/**
 * activities.js - Listado y detalle de Actividades (API con fallback a mocks)
 */

window.activitiesManager = {
    debug: false,
    _log(type, ...args) {
        try { if (this.debug && window.console && typeof window.console[type] === 'function') window.console[type](...args); } catch (e) { }
    },

    placeholderSvg: (function () {
        const svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 400"><rect width="100%" height="100%" fill="#f3f4f6"/><text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" fill="#9ca3af" font-family="Arial, sans-serif" font-size="24">Sin imagen</text></svg>';
        return 'data:image/svg+xml;utf8,' + encodeURIComponent(svg);
    })(),

    // Mocks de ejemplo
    mockListResponse: {
        data: [
            {
                id: 1,
                title: 'Gastronomía',
                slug: 'gastronomia',
                excerpt: 'Prueba la increíble gastronomía local de Cantabria.',
                image: {
                    url: 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=600&h=800&fit=crop',
                    preview_url: 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=600&h=800&fit=crop'
                },
                published_at: '2026-01-10T10:00:00+00:00'
            },
            {
                id: 2,
                title: 'Cultura',
                slug: 'cultura',
                excerpt: 'Experiencia la única e inolvidable cultura de Cantabria.',
                image: {
                    url: 'https://images.unsplash.com/photo-1539037116277-4db20889f2d4?w=600&h=800&fit=crop',
                    preview_url: 'https://images.unsplash.com/photo-1539037116277-4db20889f2d4?w=600&h=800&fit=crop'
                },
                published_at: '2025-01-15T09:00:00+00:00'
            },
            {
                id: 3,
                title: 'Observatorio',
                slug: 'observacion-aves-braña',
                excerpt: 'Actividad ideal para amantes de la ornitología.',
                image: {
                    url: 'https://images.unsplash.com/photo-1419242902214-272b3f66ee7a?w=600&h=800&fit=crop',
                    preview_url: 'https://images.unsplash.com/photo-1419242902214-272b3f66ee7a?w=600&h=800&fit=crop'
                },
                published_at: '2026-01-15T09:00:00+00:00'
            },
            {
                id: 4,
                title: 'Alojamiento',
                slug: 'alojamiento',
                excerpt: 'Casas rurales y hoteles para una estancia relajante.',
                image: {
                    url: 'https://images.unsplash.com/photo-1510798831971-661eb04b3739?w=600&h=800&fit=crop',
                    preview_url: 'https://images.unsplash.com/photo-1510798831971-661eb04b3739?w=600&h=800&fit=crop'
                },
                published_at: '2024-01-20T12:00:00+00:00'
            }
        ],
        meta: { links: [] }
    },

    mockDetailResponse: {
        data: {
            id: 1,
            title: 'Ruta guiada por el valle del Híjar',
            slug: 'ruta-valle-hijar',
            content: '<p>Salida desde el pueblo, recorrido por sendas tradicionales y paradas en miradores. Ideal para toda la familia.</p><p>Duración aproximada: 3 horas. Dificultad: baja.</p>',
            images: ['/assets/img/ruta1index.jpg', '/assets/img/ruta3index.jpg'],
            published_at: '2026-01-10T10:00:00+00:00'
        }
    },

    mockDetailsBySlug: {
        gastronomia: {
            id: 1,
            title: 'Gastronomía Local',
            slug: 'gastronomia',
            content: '<p>Productos de km 0, quesos artesanos y cocina tradicional con toques contemporáneos. Recorre mercados y fogones locales.</p>',
            images: ['/assets/img/ruta1index.jpg', '/assets/img/ruta3index.jpg'],
            published_at: '2026-01-10T10:00:00+00:00'
        },
        cultura: {
            id: 2,
            title: 'Cultura y Patrimonio',
            slug: 'cultura',
            content: '<p>Descubre museos, arquitectura popular y tradiciones vivas. Una inmersión en la historia del territorio.</p>',
            images: ['/assets/img/ruta2index.jpg', '/assets/img/ruta4index.jpg'],
            published_at: '2025-01-15T09:00:00+00:00'
        },
        'observacion-aves-braña': {
            id: 3,
            title: 'Observación de Aves en la Braña',
            slug: 'observacion-aves-braña',
            content: '<p>Ruta suave con puntos de avistamiento, guías especializados y recomendaciones de fotografía de naturaleza.</p>',
            images: ['/assets/img/ruta3index.jpg', '/assets/img/ruta1index.jpg'],
            published_at: '2026-01-15T09:00:00+00:00'
        },
        alojamiento: {
            id: 4,
            title: 'Alojamiento Rural',
            slug: 'alojamiento',
            content: '<p>Selección de casas rurales y hoteles con encanto para una estancia relajante y cercana a la montaña.</p>',
            images: ['/assets/img/ruta4index.jpg', '/assets/img/ruta2index.jpg'],
            published_at: '2024-01-20T12:00:00+00:00'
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

    initList() {
        const container = document.getElementById('actividades-container');
        const template = document.getElementById('actividad-card-template');
        const pagContainer = document.getElementById('actividades-paginacion');

        // Renderea inmediatamente usando el mock (no hay API implementada por defecto)
        this.renderList(this.mockListResponse.data, container, template);
        // Paginación simple: mock no tiene múltiples páginas
        if (pagContainer) pagContainer.innerHTML = '';
    },

    renderList(items, container, template) {
        while (container.firstChild) container.removeChild(container.firstChild);

        if (!Array.isArray(items) || items.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'col-span-full text-center py-12 text-gray-500';
            empty.textContent = 'No hay actividades disponibles en este momento.';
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
                    sessionStorage.setItem('actividad-detail', JSON.stringify(item));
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

        // Intentamos fetch a un endpoint (si existe), si no usamos mock
        try {
            const res = await fetch(`/api/activities/${encodeURIComponent(slug)}`);
            if (res.ok) {
                const json = await res.json();
                this.renderDetail(json.data || json, {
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