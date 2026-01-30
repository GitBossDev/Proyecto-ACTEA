# 🎯 Guía Rápida - API de Noticias ACTEA

## Para el Developer de Frontend

### 📍 Base URL
```
http://localhost:8000/api
```

### 🔗 3 Endpoints Principales

#### 1️⃣ Listado de Noticias (Página de Noticias)
```javascript
GET /api/news?lang=es&per_page=10&page=1
```

**Respuesta:**
```json
{
  "data": [
    {
      "id": 1,
      "title": "Título",
      "slug": "titulo",
      "excerpt": "Extracto...",
      "image": {
        "url": "...",
        "preview_url": "..."
      },
      "published_at": "2026-01-30T20:00:00+00:00",
      "author": { "id": 1, "name": "Admin" }
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 3,
    "total": 25
  }
}
```

#### 2️⃣ Detalle de Noticia (Página Individual)
```javascript
GET /api/news/{slug}?lang=es
```

**Respuesta:**
```json
{
  "data": {
    "id": 1,
    "title": "Título",
    "slug": "titulo",
    "content": "<p>Contenido HTML completo...</p>",
    "image": { "url": "...", "preview_url": "...", "description": "..." },
    "pdf": { "url": "...", "filename": "...", "size": "2.5 MB" },
    "published_at": "...",
    "author": { ... },
    "meta": {
      "available_languages": ["es", "en"]
    }
  }
}
```

#### 3️⃣ Últimas Noticias (Sidebar/Widget)
```javascript
GET /api/news/latest/5?lang=es
```

### 💻 Código Básico Fetch

```javascript
// Listado
async function getNews(page = 1, lang = 'es') {
  const res = await fetch(`http://localhost:8000/api/news?lang=${lang}&per_page=10&page=${page}`);
  const data = await res.json();
  return data;
}

// Detalle
async function getNewsDetail(slug, lang = 'es') {
  const res = await fetch(`http://localhost:8000/api/news/${slug}?lang=${lang}`);
  const { data } = await res.json();
  return data;
}

// Uso
const noticias = await getNews(1, 'es');
const noticia = await getNewsDetail('mi-noticia', 'en');
```

### 🌍 Multiidioma

Solo agrega `?lang=en` o `?lang=es` a cualquier endpoint.

```javascript
// Español
/api/news?lang=es

// Inglés
/api/news?lang=en
```

### 📄 Ver Demo Completa

Abre en tu navegador:
```
http://localhost:8000/api-demo.html
```

### 📚 Documentación Completa

Lee el archivo completo: **API_DOCUMENTATION.md**

---

## Para Testing con Postman

### Importar Colección

1. Crear nueva colección: "ACTEA News API"
2. Agregar estos 3 requests:

**Request 1: Listado**
```
GET http://localhost:8000/api/news?lang=es&per_page=10&page=1
Headers: Accept: application/json
```

**Request 2: Detalle**
```
GET http://localhost:8000/api/news/tu-slug-aqui?lang=es
Headers: Accept: application/json
```

**Request 3: Últimas**
```
GET http://localhost:8000/api/news/latest/5?lang=es
Headers: Accept: application/json
```

### Variables de Entorno

Crear environment con:
- `base_url`: `http://localhost:8000`
- Usar: `{{base_url}}/api/news`

---

## ✅ Checklist

- [ ] Backend: Crear noticias desde `/admin/news`
- [ ] Backend: Probar API con Postman
- [ ] Frontend: Abrir `api-demo.html` y ver demo
- [ ] Frontend: Implementar fetch en tu SPA
- [ ] Frontend: Manejar estados de carga
- [ ] Frontend: Implementar paginación
- [ ] Frontend: Agregar switch de idioma

---

**¿Dudas?** Revisa **API_DOCUMENTATION.md** para ejemplos completos.
