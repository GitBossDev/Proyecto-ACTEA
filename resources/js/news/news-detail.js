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
    const pdfContainer = document.getElementById('noticia-pdf-container');
    const pdfWrapper = document.getElementById('pdf-link-wrapper');

    function render(data) {
        if (!data) {
            loading.innerHTML = '<p class="text-red-500 font-bold">No se encontró la noticia.</p>';
            return;
        }

        titleEl.textContent = data.title || '';
        imgEl.src = data.image?.url || '';
        if (window.DOMPurify && typeof DOMPurify.sanitize === 'function') {
            contentEl.innerHTML = DOMPurify.sanitize(data.content || '');
        } else {
            contentEl.innerHTML = data.content || '';
            if (data.content) window.newsManager && window.newsManager._log && window.newsManager._log('warn', 'news-detail: HTML insertado sin sanitizar. Considera usar DOMPurify.');
        }

        const fecha = new Date(data.published_at).toLocaleDateString('es-ES', {
            day: '2-digit', month: 'long', year: 'numeric'
        });
        fechaEl.textContent = fecha;

        if (data.pdf && data.pdf.url) {
            pdfContainer.classList.remove('hidden');
            // Construimos DOM en lugar de usar innerHTML para evitar inyecciones
            while (pdfWrapper.firstChild) pdfWrapper.removeChild(pdfWrapper.firstChild);

            const link = document.createElement('a');
            link.href = data.pdf.url;
            link.target = '_blank';
            link.className = 'flex items-center p-4 bg-gray-50 rounded-lg border border-gray-200 hover:border-verde-bosque transition-all group';

            const iconWrapper = document.createElement('div');
            iconWrapper.className = 'bg-red-100 p-3 rounded-lg mr-4';
            iconWrapper.innerHTML = '<svg class="w-6 h-6 text-red-500" fill="currentColor" viewBox="0 0 20 20"><path d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z"></path></svg>';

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

        // Respuesta 404 -> Not Found
        if (res.status === 404) {
            loading.innerHTML = '<p class="text-red-500 font-bold">No se encontró la noticia (404).</p>';
            // Si hay mock disponible en window.newsManager, usarlo (entorno pruebas)
            if (window.newsManager && window.newsManager.mockDetailResponse) {
                window.newsManager._log && window.newsManager._log('info', 'news-detail: usando mockDetailResponse por 404');
                render(window.newsManager.mockDetailResponse.data);
            }
            return;
        }

        window.newsManager && window.newsManager._log && window.newsManager._log('warn', 'news-detail: respuesta API no OK', res.status);
    } catch (err) {
        window.newsManager && window.newsManager._log && window.newsManager._log('warn', 'news-detail: error fetch', err.message);
}});