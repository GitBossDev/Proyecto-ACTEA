/**
 * news-detail.js - Carga el detalle de una noticia por slug (vía API) y lo renderiza
 */

document.addEventListener('DOMContentLoaded', async () => {
    const container = document.getElementById('noticia-page');
    if (!container) return;

    const slug = container.dataset.slug;
    const loading = document.getElementById('noticia-loading');
    const detail = document.getElementById('noticia-detail');

    const titleEl = document.getElementById('noticia-titulo');
    const imgEl = document.getElementById('noticia-imagen');
    const contentEl = document.getElementById('noticia-contenido');
    const fechaEl = document.getElementById('fecha-texto');
    const tagsContainer = document.getElementById('noticia-tags');
    const pdfContainer = document.getElementById('noticia-pdf-container');
    const pdfWrapper = document.getElementById('pdf-link-wrapper');

    function render(data) {
        if (!data) {
            loading.innerHTML = '<p class="text-red-500 font-bold">No se encontró la noticia.</p>';
            return;
        }

        titleEl.textContent = data.title || '';
        // Imagen principal (hero)
        imgEl.src = data.image?.url || (window.newsManager && window.newsManager.placeholderSvg) || '';
        imgEl.alt = data.image?.description || data.title || 'Noticia';
        imgEl.addEventListener('error', () => {
            try { imgEl.src = (window.newsManager && window.newsManager.placeholderSvg) || ''; } catch (e) { /* no-op */ }
        }, { once: true });

        // Contenido HTML (sanitizado si DOMPurify está disponible)
        if (window.DOMPurify && typeof DOMPurify.sanitize === 'function') {
            contentEl.innerHTML = DOMPurify.sanitize(data.content || '');
        } else {
            contentEl.innerHTML = data.content || '';
            if (data.content) window.newsManager && window.newsManager._log && window.newsManager._log('warn', 'news-detail: HTML insertado sin sanitizar. Considera usar DOMPurify.');
        }

        // Fecha
        const fecha = new Date(data.published_at).toLocaleDateString('es-ES', {
            day: '2-digit', month: 'long', year: 'numeric'
        });
        fechaEl.textContent = fecha;

        // Tags: no se usan en este despliegue — ocultamos contenedor si existe
        if (tagsContainer) {
            tagsContainer.classList.add('hidden');
        }

        // Soportamos tanto objeto PDF como array de PDFs; solo mostramos máximo 1 (el primero)
        let pdf = data.pdf;
        if (Array.isArray(pdf)) pdf = pdf[0] || null;

        if (pdf && pdf.url) {
            pdfContainer.classList.remove('hidden');
            // Construimos DOM en lugar de usar innerHTML para evitar inyecciones
            while (pdfWrapper.firstChild) pdfWrapper.removeChild(pdfWrapper.firstChild);

            const link = document.createElement('a');
            link.href = pdf.url;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.setAttribute('aria-label', `Descargar PDF: ${pdf.filename || 'Documento'}`);
            link.className = 'flex items-center p-4 bg-white rounded-lg shadow-md border border-gray-100 hover:border-verde-bosque transition-all group mb-4';

            // Badge izquierdo con texto PDF
            const badge = document.createElement('div');
            badge.className = 'bg-verde-bosque text-white font-bold w-12 h-12 flex items-center justify-center rounded-md mr-4';
            badge.textContent = 'PDF';

            const textDiv = document.createElement('div');
            textDiv.className = 'text-left';
            const filenameP = document.createElement('p');
            filenameP.className = 'text-sm font-bold text-gray-800';
            filenameP.textContent = pdf.filename || 'Documento';
            const sizeP = document.createElement('p');
            sizeP.className = 'text-xs text-gray-400';
            sizeP.textContent = pdf.size_formatted || pdf.size || '';

            textDiv.appendChild(filenameP);
            if (sizeP.textContent) textDiv.appendChild(sizeP);

            link.appendChild(badge);
            link.appendChild(textDiv);
            pdfWrapper.appendChild(link);
        } else {
            pdfContainer.classList.add('hidden');
        }

        loading.classList.add('hidden');
        detail.classList.remove('hidden');
    }

    try {
        // Intentamos la petición al backend; si falla, manejamos mediante mocks definidos en news.js
        let res = null;
        try {
            res = await fetch(`/api/news/${encodeURIComponent(slug)}`);
        } catch (fetchErr) {
            // Error de red / CORS -> lo registramos y seguiremos con mocks
            window.newsManager && window.newsManager._log && window.newsManager._log('warn', 'news-detail: error fetch (capturado)', fetchErr.message);
            res = null;
        }

        if (res && res.ok) {
            const json = await res.json();
            // API devuelve { data: { ... } }
            render(json.data || json);
            return;
        }

        // Si es 404 mostramos mensaje y luego intentamos fallback con mocks locales
        if (res && res.status === 404) {
            loading.innerHTML = '<p class="text-red-500 font-bold">No se encontró la noticia (404).</p>';
        }

        // Intentar usar los mocks que están en window.newsManager (mockDetailResponse o mockListResponse)
        if (window.newsManager) {
            const md = window.newsManager;

            // 1) Si mockDetailResponse corresponde al slug solicitado, usarlo
            if (md.mockDetailResponse && md.mockDetailResponse.data && md.mockDetailResponse.data.slug === slug) {
                md._log && md._log('info', 'news-detail: usando mockDetailResponse por falta de API', slug);
                render(md.mockDetailResponse.data);
                return;
            }

            // 2) Si no, buscar el slug en mockListResponse y construir un detalle básico
            const found = md.mockListResponse && Array.isArray(md.mockListResponse.data)
                ? md.mockListResponse.data.find(it => it.slug === slug)
                : null;

            if (found) {
                const detail = {
                    id: found.id,
                    title: found.title,
                    slug: found.slug,
                    content: found.excerpt ? `<p>${found.excerpt}</p>` : '',
                    image: found.image || null,
                    pdf: null,
                    published_at: found.published_at
                };

                md._log && md._log('info', 'news-detail: usando mockListResponse para detalle (slug encontrado)', slug);
                render(detail);
                return;
            }

            // 3) Fallback general al mockDetailResponse si existe
            if (md.mockDetailResponse && md.mockDetailResponse.data) {
                md._log && md._log('info', 'news-detail: usando mockDetailResponse por fallback', slug);
                render(md.mockDetailResponse.data);
                return;
            }
        }

        // Si no hemos encontrado nada, mostrar error final
        if (!res) {
            loading.innerHTML = '<p class="text-red-500 font-bold">Error al cargar la noticia (conexión fallida).</p>';
        }

        if (res && res.status !== 404) {
            window.newsManager && window.newsManager._log && window.newsManager._log('warn', 'news-detail: respuesta API no OK', res.status);
        }
    } catch (err) {
        window.newsManager && window.newsManager._log && window.newsManager._log('warn', 'news-detail: error fetch', err.message);
    }});