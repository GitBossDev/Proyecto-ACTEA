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
            link.className = 'inline-flex items-center gap-2 bg-verde-bosque text-white font-bold py-3 px-6 rounded-xl hover:bg-verde-cerceta transition';

            const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            icon.setAttribute('class', 'w-5 h-5');
            icon.setAttribute('fill', 'none');
            icon.setAttribute('stroke', 'currentColor');
            icon.setAttribute('viewBox', '0 0 24 24');
            const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            path.setAttribute('stroke-linecap', 'round');
            path.setAttribute('stroke-linejoin', 'round');
            path.setAttribute('stroke-width', '2');
            path.setAttribute('d', 'M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z');
            icon.appendChild(path);

            const label = document.createElement('span');
            label.textContent = 'Descargar PDF';

            link.appendChild(icon);
            link.appendChild(label);
            pdfWrapper.appendChild(link);
        } else {
            pdfContainer.classList.add('hidden');
        }

        loading.classList.add('hidden');
        detail.classList.remove('hidden');
    }

    try {
        const res = await fetch(`/api/news/${encodeURIComponent(slug)}`);

        if (res.ok) {
            const json = await res.json();
            // API devuelve { data: { ... } }
            render(json.data || json);
            return;
        }

        if (res.status === 404) {
            loading.innerHTML = '<p class="text-red-500 font-bold">No se encontró la noticia (404).</p>';
            return;
        }

        window.newsManager && window.newsManager._log && window.newsManager._log('warn', 'news-detail: respuesta API no OK', res.status);
        loading.innerHTML = '<p class="text-red-500 font-bold">Error al cargar la noticia.</p>';
    } catch (err) {
        window.newsManager && window.newsManager._log && window.newsManager._log('warn', 'news-detail: error fetch', err.message);
        loading.innerHTML = '<p class="text-red-500 font-bold">Error al cargar la noticia (conexión fallida).</p>';
    }
});