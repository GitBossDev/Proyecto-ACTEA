# 📡 Documentación API REST - Noticias ACTEA

**Versión:** 1.0.0  
**Base URL:** `http://localhost:8000/api`  
**Formato:** JSON  
**Autenticación:** No requerida (API pública)

---

## 📋 Tabla de Contenidos

1. [Endpoints Disponibles](#endpoints-disponibles)
2. [Listado de Noticias](#1-listado-de-noticias)
3. [Detalle de Noticia](#2-detalle-de-noticia)
4. [Últimas Noticias](#3-últimas-noticias)
5. [Ejemplos de Uso](#ejemplos-de-uso)
6. [Códigos de Estado](#códigos-de-estado)
7. [Manejo de Errores](#manejo-de-errores)

---

## 🔗 Endpoints Disponibles

| Método | Endpoint | Descripción |
|--------|----------|-------------|
| `GET` | `/api/news` | Listado paginado de noticias |
| `GET` | `/api/news/latest/{count}` | Últimas N noticias |
| `GET` | `/api/news/{slug}` | Detalle completo de una noticia |

---

## 1. Listado de Noticias

Obtiene un listado paginado de noticias publicadas, ordenadas por fecha de publicación (más recientes primero).

### Endpoint

```
GET /api/news
```

### Parámetros de Query

| Parámetro | Tipo | Requerido | Default | Descripción |
|-----------|------|-----------|---------|-------------|
| `lang` | string | No | `es` | Idioma de respuesta: `es` o `en` |
| `per_page` | integer | No | `10` | Cantidad de noticias por página (1-50) |
| `page` | integer | No | `1` | Número de página |

### Ejemplo de Request

```
GET /api/news?lang=es&per_page=10&page=1
```

### Estructura de Respuesta

```json
{
  "data": [
    {
      "id": 1,
      "title": "Título de la Noticia",
      "slug": "titulo-de-la-noticia",
      "excerpt": "Extracto del contenido de la noticia limitado a 200 caracteres...",
      "image": {
        "url": "http://localhost:9000/actea/news/images/01JH123ABC.jpg",
        "preview_url": "http://localhost:9000/actea/news/images/01JH123ABC_preview.jpg"
      },
      "published_at": "2026-01-30T20:00:00+00:00",
      "author": {
        "id": 1,
        "name": "Admin ACTEA"
      }
    },
    {
      "id": 2,
      "title": "Segunda Noticia",
      "slug": "segunda-noticia",
      "excerpt": "Otro extracto de noticia...",
      "image": {
        "url": "http://localhost:9000/actea/news/images/01JH456DEF.jpg",
        "preview_url": "http://localhost:9000/actea/news/images/01JH456DEF_preview.jpg"
      },
      "published_at": "2026-01-29T18:30:00+00:00",
      "author": {
        "id": 1,
        "name": "Admin ACTEA"
      }
    }
  ],
  "links": {
    "first": "http://localhost:8000/api/news?page=1",
    "last": "http://localhost:8000/api/news?page=3",
    "prev": null,
    "next": "http://localhost:8000/api/news?page=2"
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 3,
    "path": "http://localhost:8000/api/news",
    "per_page": 10,
    "to": 10,
    "total": 25
  }
}
```

### Campos de Respuesta

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | integer | ID único de la noticia |
| `title` | string | Título en el idioma solicitado |
| `slug` | string | URL-friendly identifier |
| `excerpt` | string | Resumen de 200 caracteres max |
| `image.url` | string | URL de la imagen optimizada (1920x1080) |
| `image.preview_url` | string | URL de la imagen miniatura (500px) |
| `published_at` | string | Fecha ISO 8601 de publicación |
| `author.id` | integer | ID del autor |
| `author.name` | string | Nombre del autor |

---

## 2. Detalle de Noticia

Obtiene el contenido completo de una noticia específica usando su slug.

### Endpoint

```
GET /api/news/{slug}
```

### Parámetros de URL

| Parámetro | Tipo | Descripción |
|-----------|------|-------------|
| `slug` | string | Identificador único de la noticia |

### Parámetros de Query

| Parámetro | Tipo | Requerido | Default | Descripción |
|-----------|------|-----------|---------|-------------|
| `lang` | string | No | `es` | Idioma de respuesta: `es` o `en` |

### Ejemplo de Request

```
GET /api/news/titulo-de-la-noticia?lang=es
```

### Estructura de Respuesta

```json
{
  "data": {
    "id": 1,
    "title": "Título de la Noticia",
    "slug": "titulo-de-la-noticia",
    "content": "<p>Contenido completo de la noticia en formato HTML...</p>",
    "image": {
      "url": "http://localhost:9000/actea/news/images/01JH123ABC.jpg",
      "preview_url": "http://localhost:9000/actea/news/images/01JH123ABC_preview.jpg",
      "description": "Descripción alternativa de la imagen"
    },
    "pdf": {
      "url": "http://localhost:9000/actea/news/pdfs/documento.pdf",
      "filename": "Documento Informativo 2026.pdf",
      "size": "2.45 MB"
    },
    "published_at": "2026-01-30T20:00:00+00:00",
    "author": {
      "id": 1,
      "name": "Admin ACTEA"
    },
    "meta": {
      "created_at": "2026-01-30T19:00:00+00:00",
      "updated_at": "2026-01-30T19:30:00+00:00",
      "available_languages": ["es", "en"]
    }
  }
}
```

### Campos de Respuesta

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | integer | ID único de la noticia |
| `title` | string | Título en el idioma solicitado |
| `slug` | string | URL-friendly identifier |
| `content` | string | Contenido HTML completo |
| `image.url` | string | URL de la imagen optimizada |
| `image.preview_url` | string | URL de la miniatura |
| `image.description` | string\|null | Texto alternativo para SEO |
| `pdf` | object\|null | Documento adjunto (si existe) |
| `pdf.url` | string | URL del PDF |
| `pdf.filename` | string | Nombre original del archivo |
| `pdf.size` | string | Tamaño formateado |
| `published_at` | string | Fecha ISO 8601 |
| `author` | object | Información del autor |
| `meta.created_at` | string | Fecha de creación |
| `meta.updated_at` | string | Última actualización |
| `meta.available_languages` | array | Idiomas disponibles |

---

## 3. Últimas Noticias

Obtiene las últimas N noticias publicadas (útil para secciones de "Noticias Recientes").

### Endpoint

```
GET /api/news/latest/{count}
```

### Parámetros de URL

| Parámetro | Tipo | Default | Descripción |
|-----------|------|---------|-------------|
| `count` | integer | `5` | Cantidad de noticias (max: 20) |

### Parámetros de Query

| Parámetro | Tipo | Requerido | Default | Descripción |
|-----------|------|-----------|---------|-------------|
| `lang` | string | No | `es` | Idioma de respuesta: `es` o `en` |

### Ejemplo de Request

```
GET /api/news/latest/5?lang=en
```

### Estructura de Respuesta

```json
{
  "data": [
    {
      "id": 3,
      "title": "Latest News Title",
      "slug": "latest-news-title",
      "excerpt": "News excerpt in English...",
      "image": {
        "url": "http://localhost:9000/actea/news/images/01JH789GHI.jpg",
        "preview_url": "http://localhost:9000/actea/news/images/01JH789GHI_preview.jpg"
      },
      "published_at": "2026-01-30T22:00:00+00:00",
      "author": {
        "id": 1,
        "name": "Admin ACTEA"
      }
    }
  ]
}
```

**Nota:** Esta respuesta NO está paginada. Retorna un array directo de noticias.

---

## 📝 Ejemplos de Uso

### Ejemplo 1: Fetch JavaScript (Listado)

```javascript
/**
 * Obtiene el listado de noticias en español (página 1)
 */
async function getNewsList(page = 1, lang = 'es') {
  try {
    const response = await fetch(
      `http://localhost:8000/api/news?lang=${lang}&per_page=10&page=${page}`,
      {
        method: 'GET',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json'
        }
      }
    );

    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }

    const data = await response.json();
    
    console.log('Noticias:', data.data);
    console.log('Total:', data.meta.total);
    console.log('Página actual:', data.meta.current_page);
    console.log('Última página:', data.meta.last_page);

    return data;

  } catch (error) {
    console.error('Error al obtener noticias:', error);
    throw error;
  }
}

// Uso
getNewsList(1, 'es').then(data => {
  // Poblar el DOM con las noticias
  renderNewsList(data.data);
  renderPagination(data.meta);
});
```

### Ejemplo 2: Fetch JavaScript (Detalle)

```javascript
/**
 * Obtiene el detalle de una noticia por slug
 */
async function getNewsDetail(slug, lang = 'es') {
  try {
    const response = await fetch(
      `http://localhost:8000/api/news/${slug}?lang=${lang}`,
      {
        method: 'GET',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json'
        }
      }
    );

    if (!response.ok) {
      if (response.status === 404) {
        throw new Error('Noticia no encontrada');
      }
      throw new Error(`HTTP error! status: ${response.status}`);
    }

    const { data } = await response.json();
    
    console.log('Noticia:', data);

    return data;

  } catch (error) {
    console.error('Error al obtener noticia:', error);
    throw error;
  }
}

// Uso
getNewsDetail('titulo-de-la-noticia', 'es').then(news => {
  // Poblar el DOM con el contenido
  document.getElementById('news-title').textContent = news.title;
  document.getElementById('news-content').innerHTML = news.content;
  document.getElementById('news-image').src = news.image.url;
  document.getElementById('news-date').textContent = formatDate(news.published_at);
  
  // Si tiene PDF adjunto
  if (news.pdf) {
    document.getElementById('pdf-link').href = news.pdf.url;
    document.getElementById('pdf-name').textContent = news.pdf.filename;
  }
});
```

### Ejemplo 3: Últimas Noticias (Sidebar)

```javascript
/**
 * Obtiene las últimas 5 noticias para el sidebar
 */
async function getLatestNews(count = 5, lang = 'es') {
  try {
    const response = await fetch(
      `http://localhost:8000/api/news/latest/${count}?lang=${lang}`,
      {
        method: 'GET',
        headers: {
          'Accept': 'application/json'
        }
      }
    );

    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }

    const { data } = await response.json();
    
    return data;

  } catch (error) {
    console.error('Error al obtener últimas noticias:', error);
    return [];
  }
}

// Uso en el sidebar
getLatestNews(5, 'es').then(news => {
  const sidebar = document.getElementById('recent-news');
  
  news.forEach(item => {
    const html = `
      <a href="/noticias/${item.slug}" class="flex items-center gap-3 mb-4">
        <img src="${item.image.preview_url}" 
             alt="${item.title}" 
             class="w-16 h-16 object-cover rounded">
        <div>
          <h4 class="text-sm font-semibold">${item.title}</h4>
          <time class="text-xs text-gray-500">${formatDate(item.published_at)}</time>
        </div>
      </a>
    `;
    sidebar.innerHTML += html;
  });
});
```

### Ejemplo 4: Paginación (SPA)

```javascript
/**
 * Sistema de paginación para SPA
 */
class NewsPagination {
  constructor(containerId, paginationId, lang = 'es') {
    this.container = document.getElementById(containerId);
    this.pagination = document.getElementById(paginationId);
    this.lang = lang;
    this.currentPage = 1;
  }

  async loadPage(page) {
    try {
      // Mostrar loader
      this.showLoader();

      const data = await fetch(
        `http://localhost:8000/api/news?lang=${this.lang}&per_page=10&page=${page}`
      ).then(res => res.json());

      this.currentPage = data.meta.current_page;
      
      // Renderizar noticias
      this.renderNews(data.data);
      
      // Renderizar controles de paginación
      this.renderPagination(data.meta);

      // Scroll al inicio
      window.scrollTo({ top: 0, behavior: 'smooth' });

    } catch (error) {
      console.error('Error:', error);
      this.showError();
    }
  }

  renderNews(news) {
    this.container.innerHTML = '';
    
    news.forEach(item => {
      const card = `
        <article class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-xl transition-shadow">
          <img src="${item.image.url}" 
               alt="${item.title}"
               class="w-full h-48 object-cover">
          <div class="p-6">
            <h2 class="text-2xl font-bold mb-2">
              <a href="/noticias/${item.slug}" class="hover:text-blue-600">
                ${item.title}
              </a>
            </h2>
            <p class="text-gray-600 mb-4">${item.excerpt}</p>
            <div class="flex justify-between items-center text-sm text-gray-500">
              <span>Por ${item.author.name}</span>
              <time>${formatDate(item.published_at)}</time>
            </div>
          </div>
        </article>
      `;
      this.container.innerHTML += card;
    });
  }

  renderPagination(meta) {
    let html = '<div class="flex gap-2 justify-center mt-8">';
    
    // Botón anterior
    if (meta.current_page > 1) {
      html += `<button onclick="pagination.loadPage(${meta.current_page - 1})" 
                       class="px-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600">
                 Anterior
               </button>`;
    }

    // Números de página
    for (let i = 1; i <= meta.last_page; i++) {
      const active = i === meta.current_page ? 'bg-blue-600' : 'bg-gray-200';
      html += `<button onclick="pagination.loadPage(${i})" 
                       class="px-4 py-2 ${active} rounded">
                 ${i}
               </button>`;
    }

    // Botón siguiente
    if (meta.current_page < meta.last_page) {
      html += `<button onclick="pagination.loadPage(${meta.current_page + 1})" 
                       class="px-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600">
                 Siguiente
               </button>`;
    }

    html += '</div>';
    this.pagination.innerHTML = html;
  }

  showLoader() {
    this.container.innerHTML = '<div class="text-center py-12">Cargando...</div>';
  }

  showError() {
    this.container.innerHTML = '<div class="text-center py-12 text-red-500">Error al cargar las noticias</div>';
  }
}

// Inicializar
const pagination = new NewsPagination('news-container', 'pagination-controls', 'es');
pagination.loadPage(1);
```

### Ejemplo 5: Función Auxiliar de Formato de Fecha

```javascript
/**
 * Formatea una fecha ISO 8601 a formato legible
 */
function formatDate(isoString) {
  const date = new Date(isoString);
  
  const options = {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  };

  return date.toLocaleDateString('es-ES', options);
}

// Uso
formatDate('2026-01-30T20:00:00+00:00');
// Output: "30 de enero de 2026, 20:00"
```

---

## 📮 Pruebas con Postman

### Colección de Endpoints

#### 1. Listado de Noticias (Español)

```
GET http://localhost:8000/api/news?lang=es&per_page=10&page=1
```

**Headers:**
```
Accept: application/json
Content-Type: application/json
```

#### 2. Listado de Noticias (Inglés)

```
GET http://localhost:8000/api/news?lang=en&per_page=10&page=1
```

#### 3. Detalle de Noticia

```
GET http://localhost:8000/api/news/titulo-de-la-noticia?lang=es
```

#### 4. Últimas 5 Noticias

```
GET http://localhost:8000/api/news/latest/5?lang=es
```

### Importar Colección en Postman

Puedes crear una colección con estos ejemplos:

1. Abre Postman
2. Click en "Import"
3. Crea una nueva colección llamada "ACTEA News API"
4. Agrega cada request con los URLs de arriba
5. Configura el Environment con:
   - `base_url`: `http://localhost:8000`
   - Usa: `{{base_url}}/api/news`

---

## 📊 Códigos de Estado HTTP

| Código | Significado | Descripción |
|--------|-------------|-------------|
| `200` | OK | Solicitud exitosa |
| `404` | Not Found | Noticia no encontrada |
| `422` | Unprocessable Entity | Parámetros de validación incorrectos |
| `500` | Internal Server Error | Error del servidor |

---

## ⚠️ Manejo de Errores

### Error 404 - Noticia No Encontrada

```json
{
  "message": "Noticia no encontrada",
  "error": "NOT_FOUND"
}
```

### Error 422 - Validación Fallida

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "lang": [
      "El campo lang debe ser es o en."
    ],
    "per_page": [
      "El campo per_page no debe ser mayor que 50."
    ]
  }
}
```

### Error 500 - Error del Servidor

```json
{
  "message": "Error al obtener la noticia",
  "error": "INTERNAL_ERROR"
}
```

### Manejo en JavaScript

```javascript
async function fetchNews(slug) {
  try {
    const response = await fetch(`http://localhost:8000/api/news/${slug}`);
    
    if (response.status === 404) {
      showNotification('Noticia no encontrada', 'error');
      redirectTo('/noticias');
      return;
    }
    
    if (!response.ok) {
      throw new Error('Error al cargar la noticia');
    }
    
    const { data } = await response.json();
    return data;
    
  } catch (error) {
    console.error('Error:', error);
    showNotification('Error de conexión', 'error');
  }
}
```

---

## 🌍 Multiidioma

### Cambio Dinámico de Idioma

```javascript
/**
 * Cambia el idioma de la SPA
 */
class LanguageSwitcher {
  constructor() {
    this.currentLang = localStorage.getItem('lang') || 'es';
  }

  switch(lang) {
    if (lang !== 'es' && lang !== 'en') {
      console.error('Idioma no soportado:', lang);
      return;
    }

    this.currentLang = lang;
    localStorage.setItem('lang', lang);
    
    // Recargar contenido
    this.reloadContent();
  }

  async reloadContent() {
    // Detectar página actual
    const path = window.location.pathname;
    
    if (path === '/noticias' || path === '/news') {
      await pagination.loadPage(1);
    } else if (path.includes('/noticia/')) {
      const slug = path.split('/').pop();
      await loadNewsDetail(slug);
    }
  }
}

// Uso
const langSwitcher = new LanguageSwitcher();

document.getElementById('btn-es').addEventListener('click', () => {
  langSwitcher.switch('es');
});

document.getElementById('btn-en').addEventListener('click', () => {
  langSwitcher.switch('en');
});
```

---

## 🔍 Resumen de Diferencias entre Endpoints

| Característica | `/api/news` | `/api/news/{slug}` | `/api/news/latest/{count}` |
|----------------|-------------|-------------------|---------------------------|
| **Propósito** | Listado completo | Detalle individual | Resumen rápido |
| **Paginación** | ✅ Sí | ❌ No | ❌ No |
| **Contenido** | Extracto | Completo | Extracto |
| **PDF incluido** | ❌ No | ✅ Sí | ❌ No |
| **Metadatos** | ❌ No | ✅ Sí | ❌ No |
| **Límite** | 50/página | N/A | 20 noticias |

---

## 💡 Mejores Prácticas

### 1. Caché del Frontend

```javascript
/**
 * Sistema de caché simple para noticias
 */
class NewsCache {
  constructor(ttl = 300000) { // 5 minutos
    this.cache = new Map();
    this.ttl = ttl;
  }

  set(key, value) {
    this.cache.set(key, {
      value,
      timestamp: Date.now()
    });
  }

  get(key) {
    const item = this.cache.get(key);
    
    if (!item) return null;
    
    // Verificar si expiró
    if (Date.now() - item.timestamp > this.ttl) {
      this.cache.delete(key);
      return null;
    }
    
    return item.value;
  }

  clear() {
    this.cache.clear();
  }
}

const newsCache = new NewsCache();

async function getNewsWithCache(slug, lang) {
  const cacheKey = `${slug}-${lang}`;
  
  // Intentar obtener del caché
  const cached = newsCache.get(cacheKey);
  if (cached) {
    console.log('Usando caché');
    return cached;
  }
  
  // Si no está en caché, hacer fetch
  const data = await getNewsDetail(slug, lang);
  newsCache.set(cacheKey, data);
  
  return data;
}
```

### 2. Lazy Loading de Imágenes

```javascript
/**
 * Lazy loading de imágenes de noticias
 */
function initLazyLoading() {
  const images = document.querySelectorAll('img[data-src]');
  
  const imageObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        const img = entry.target;
        img.src = img.dataset.src;
        img.removeAttribute('data-src');
        imageObserver.unobserve(img);
      }
    });
  });

  images.forEach(img => imageObserver.observe(img));
}

// Al renderizar noticias
function renderNewsCard(news) {
  return `
    <article>
      <img data-src="${news.image.url}" 
           src="${news.image.preview_url}" 
           alt="${news.title}"
           class="lazy-load">
      <!-- resto del contenido -->
    </article>
  `;
}

// Después de renderizar
initLazyLoading();
```

### 3. Manejo de Estados de Carga

```javascript
/**
 * Estados de UI para operaciones asíncronas
 */
class UIState {
  static loading(element) {
    element.innerHTML = `
      <div class="flex justify-center items-center py-12">
        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
      </div>
    `;
  }

  static error(element, message = 'Error al cargar el contenido') {
    element.innerHTML = `
      <div class="bg-red-50 border border-red-200 rounded-lg p-4 my-4">
        <p class="text-red-800">${message}</p>
        <button onclick="location.reload()" 
                class="mt-2 bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700">
          Reintentar
        </button>
      </div>
    `;
  }

  static empty(element, message = 'No hay noticias disponibles') {
    element.innerHTML = `
      <div class="text-center py-12 text-gray-500">
        <p class="text-lg">${message}</p>
      </div>
    `;
  }
}

// Uso
async function loadNews() {
  const container = document.getElementById('news-container');
  
  try {
    UIState.loading(container);
    
    const data = await fetch('/api/news').then(r => r.json());
    
    if (data.data.length === 0) {
      UIState.empty(container);
      return;
    }
    
    renderNews(data.data);
    
  } catch (error) {
    UIState.error(container, 'No se pudieron cargar las noticias');
  }
}
```

---

## 🚀 Consideraciones de Producción

### 1. CORS

Si el frontend está en un dominio diferente, asegúrate de configurar CORS en Laravel:

```php
// config/cors.php
'paths' => ['api/*'],
'allowed_origins' => ['https://tudominio.com'],
'allowed_methods' => ['GET'],
```

### 2. Rate Limiting

Laravel aplica rate limiting por defecto. Para APIs públicas:

```php
// routes/api.php
Route::middleware('throttle:60,1')->group(function () {
    // 60 requests por minuto
});
```

### 3. URL Base Dinámica

```javascript
// config.js
const API_CONFIG = {
  baseUrl: process.env.NODE_ENV === 'production' 
    ? 'https://api.actea.com' 
    : 'http://localhost:8000',
  
  endpoints: {
    news: '/api/news',
    newsDetail: (slug) => `/api/news/${slug}`,
    latest: (count) => `/api/news/latest/${count}`
  }
};

// Uso
fetch(`${API_CONFIG.baseUrl}${API_CONFIG.endpoints.news}`);
```

---

## 📞 Soporte

Para dudas o problemas con la API:

- **Backend Developer:** [Tu nombre]
- **Repositorio:** GitHub del proyecto
- **Documentación:** Este archivo

---

**Última actualización:** 30 de Enero, 2026  
**Versión API:** 1.0.0
