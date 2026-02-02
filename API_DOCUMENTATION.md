# Documentación de API REST - Proyecto ACTEA

Esta documentación describe los endpoints disponibles en la API REST del proyecto ACTEA.

**Base URL:** `http://localhost:8000/api` (desarrollo) | `https://proyectoactea.com/api` (producción)

---

## 📰 Noticias (News)

### 1. Listado de Noticias (Paginado)

Obtiene un listado paginado de noticias publicadas, ordenadas de más reciente a más antigua.

**Endpoint:** `GET /api/news`

**Query Parameters:**

| Parámetro | Tipo | Requerido | Default | Descripción |
|-----------|------|-----------|---------|-------------|
| `lang` | string | No | `es` | Idioma de respuesta: `es` (español) o `en` (inglés) |
| `per_page` | integer | No | `10` | Noticias por página (min: 1, max: 50) |
| `page` | integer | No | `1` | Número de página actual |

**Ejemplo de Petición:**

```bash
# Español (default)
GET /api/news

# Inglés, 15 noticias por página
GET /api/news?lang=en&per_page=15

# Página 2
GET /api/news?page=2
```

**Respuesta Exitosa (200 OK):**

```json
{
  "data": [
    {
      "id": 1,
      "title": "Nueva Ruta de Senderismo en Sierra Nevada",
      "slug": "nueva-ruta-senderismo-sierra-nevada",
      "excerpt": "Descubre la nueva ruta circular de 12 km que conecta los pueblos de Capileira y Bubión. Esta ruta ofrece vistas espectaculares...",
      "image_preview": "http://localhost:8000/minio-proxy/images/2026/02/ruta-sierra-nevada_preview.jpg",
      "published_at": "2026-02-01",
      "published_at_formatted": "01/02/2026"
    },
    {
      "id": 2,
      "title": "Taller de Escalada para Principiantes",
      "slug": "taller-escalada-principiantes",
      "excerpt": "Este sábado 15 de febrero se realizará un taller gratuito de introducción a la escalada en el rocódromo municipal...",
      "image_preview": "http://localhost:8000/minio-proxy/images/2026/01/escalada_preview.jpg",
      "published_at": "2026-01-28",
      "published_at_formatted": "28/01/2026"
    }
  ],
  "meta": {
    "total": 45,
    "per_page": 10,
    "current_page": 1,
    "last_page": 5,
    "from": 1,
    "to": 10,
    "locale": "es"
  },
  "links": {
    "first": "http://localhost:8000/api/news?page=1",
    "last": "http://localhost:8000/api/news?page=5",
    "prev": null,
    "next": "http://localhost:8000/api/news?page=2"
  }
}
```

**Campos de Respuesta:**

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | integer | ID de la noticia |
| `title` | string | Título de la noticia (según idioma seleccionado) |
| `slug` | string | Slug único para la URL de la noticia |
| `excerpt` | string | Extracto del contenido sin HTML (max 150 caracteres) |
| `image_preview` | string\|null | URL de la imagen preview (500px) |
| `published_at` | string | Fecha de publicación (formato: YYYY-MM-DD) |
| `published_at_formatted` | string | Fecha formateada (formato: DD/MM/YYYY) |

**Metadata de Paginación:**

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `total` | integer | Total de noticias disponibles |
| `per_page` | integer | Noticias por página |
| `current_page` | integer | Página actual |
| `last_page` | integer | Última página disponible |
| `from` | integer | Índice del primer elemento de la página |
| `to` | integer | Índice del último elemento de la página |

**Errores Posibles:**

| Código | Mensaje | Descripción |
|--------|---------|-------------|
| 422 | Validation Error | Parámetros inválidos (ej: `lang` no es `es` o `en`) |
| 500 | Internal Server Error | Error del servidor |

---

### 2. Detalle de Noticia

Obtiene el contenido completo de una noticia específica.

**Endpoint:** `GET /api/news/{slug}`

**Path Parameters:**

| Parámetro | Tipo | Descripción |
|-----------|------|-------------|
| `slug` | string | Slug único de la noticia |

**Query Parameters:**

| Parámetro | Tipo | Requerido | Default | Descripción |
|-----------|------|-----------|---------|-------------|
| `lang` | string | No | `es` | Idioma de respuesta: `es` o `en` |

**Ejemplo de Petición:**

```bash
# Español
GET /api/news/nueva-ruta-senderismo-sierra-nevada

# Inglés
GET /api/news/nueva-ruta-senderismo-sierra-nevada?lang=en
```

**Respuesta Exitosa (200 OK):**

```json
{
  "data": {
    "id": 1,
    "title": "Nueva Ruta de Senderismo en Sierra Nevada",
    "slug": "nueva-ruta-senderismo-sierra-nevada",
    "content": "<p>Descubre la nueva ruta circular de 12 km que conecta los pueblos de Capileira y Bubión.</p><p>Esta ruta ofrece vistas espectaculares del valle y permite conocer la arquitectura tradicional alpujarreña.</p><h3>Datos técnicos:</h3><ul><li>Distancia: 12 km</li><li>Desnivel: +450m / -450m</li><li>Tiempo estimado: 4 horas</li><li>Dificultad: Media</li></ul>",
    "image": {
      "url": "http://localhost:8000/minio-proxy/images/2026/02/ruta-sierra-nevada.jpg",
      "preview_url": "http://localhost:8000/minio-proxy/images/2026/02/ruta-sierra-nevada_preview.jpg",
      "description": "Vista panorámica de la ruta entre Capileira y Bubión"
    },
    "pdf": {
      "url": "http://localhost:8000/minio-proxy/pdfs/2026/02/ruta-sierra-nevada-guia.pdf",
      "filename": "Guía Completa - Ruta Sierra Nevada.pdf",
      "size_formatted": "2.45 MB",
      "size_bytes": 2568192
    },
    "published_at": "2026-02-01",
    "published_at_formatted": "01/02/2026",
    "meta": {
      "locale": "es",
      "available_languages": ["es", "en"],
      "has_english": true
    }
  }
}
```

**Campos de Respuesta:**

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | integer | ID de la noticia |
| `title` | string | Título completo (según idioma) |
| `slug` | string | Slug único de la noticia |
| `content` | string | Contenido completo con HTML |
| `image` | object\|null | Objeto con datos de la imagen principal |
| `image.url` | string | URL de la imagen completa (1920x1080) |
| `image.preview_url` | string | URL de la imagen preview (500px) |
| `image.description` | string\|null | Descripción de la imagen (alt text) |
| `pdf` | object\|null | Objeto con datos del PDF adjunto (si existe) |
| `pdf.url` | string | URL del archivo PDF |
| `pdf.filename` | string | Nombre original del archivo |
| `pdf.size_formatted` | string | Tamaño formateado (ej: "2.45 MB") |
| `pdf.size_bytes` | integer | Tamaño en bytes |
| `published_at` | string | Fecha de publicación (YYYY-MM-DD) |
| `published_at_formatted` | string | Fecha formateada (DD/MM/YYYY) |
| `meta.locale` | string | Idioma actual de la respuesta |
| `meta.available_languages` | array | Idiomas disponibles para esta noticia |
| `meta.has_english` | boolean | Indica si tiene traducción al inglés |

**Errores Posibles:**

| Código | Mensaje | Descripción |
|--------|---------|-------------|
| 404 | Noticia no encontrada | El slug no existe o la noticia no está publicada |
| 422 | Validation Error | Parámetros inválidos |
| 500 | Internal Server Error | Error del servidor |

**Respuesta de Error (404):**

```json
{
  "message": "Noticia no encontrada",
  "error": "NOT_FOUND"
}
```

---

## 🔒 Reglas de Negocio

### Noticias Visibles

Solo se devuelven noticias que cumplan **todas** estas condiciones:

1. **Status:** `publicado` (no se muestran borradores ni pendientes)
2. **Fecha de publicación:** Menor o igual a la fecha actual
3. **No eliminadas:** `deleted_at IS NULL`
4. **Idioma disponible:**
   - **Español (`lang=es`):** Siempre muestra todas las noticias publicadas (español es obligatorio)
   - **Inglés (`lang=en`):** Solo muestra noticias que tienen `title_en` Y `content_en` no nulos y no vacíos

### Filtrado por Idioma

**Importante:** El parámetro `lang` no solo cambia el contenido mostrado, también **filtra las noticias disponibles**.

#### Ejemplo de comportamiento:

Base de datos con 4 noticias publicadas:
- Noticia 1: Solo español (✅ ES, ❌ EN)
- Noticia 2: Solo español (✅ ES, ❌ EN)
- Noticia 3: Solo español (✅ ES, ❌ EN)
- Noticia 4: Español + Inglés (✅ ES, ✅ EN)

Resultados de la API:
```bash
GET /api/news?lang=es  → Retorna 4 noticias
GET /api/news?lang=en  → Retorna 1 noticia (solo la #4)
```

**En detalle de noticia:**

Si intentas acceder a una noticia sin traducción:
```bash
GET /api/news/noticia-1?lang=en  → 404 Not Found
GET /api/news/noticia-4?lang=en  → 200 OK (tiene traducción)
```

### Idiomas

- **Español (es):** Siempre disponible. Retorna `title` y `content`
- **Inglés (en):** Solo disponible si existen `title_en` y `content_en`
- Si se solicita inglés pero no está disponible, retorna español automáticamente
- El campo `meta.available_languages` indica los idiomas disponibles

### Orden

Las noticias siempre se ordenan por `published_at DESC` (más reciente primero).

### Imágenes

- **URL completa:** Imagen optimizada 1920x1080px
- **Preview URL:** Versión reducida 500px (para listados)
- Si no hay imagen principal, retorna `null`

### PDF

- Solo se incluye si existe un documento PDF adjunto
- Si no hay PDF, el campo `pdf` es `null`

---

## 📋 Ejemplos de Uso Frontend

### JavaScript (Fetch API)

```javascript
// Obtener listado de noticias en español
async function getNews(page = 1, perPage = 10) {
  try {
    const response = await fetch(
      `/api/news?lang=es&page=${page}&per_page=${perPage}`
    );
    
    if (!response.ok) {
      throw new Error('Error al obtener noticias');
    }
    
    const data = await response.json();
    
    console.log('Noticias:', data.data);
    console.log('Total:', data.meta.total);
    console.log('Páginas:', data.meta.last_page);
    
    return data;
  } catch (error) {
    console.error('Error:', error);
  }
}

// Obtener detalle de noticia
async function getNewsDetail(slug, lang = 'es') {
  try {
    const response = await fetch(`/api/news/${slug}?lang=${lang}`);
    
    if (!response.ok) {
      if (response.status === 404) {
        throw new Error('Noticia no encontrada');
      }
      throw new Error('Error al obtener noticia');
    }
    
    const data = await response.json();
    
    console.log('Título:', data.data.title);
    console.log('Contenido:', data.data.content);
    console.log('Tiene PDF:', data.data.pdf !== null);
    
    return data.data;
  } catch (error) {
    console.error('Error:', error);
  }
}

// Ejemplo de uso
getNews(1, 10);
getNewsDetail('nueva-ruta-senderismo-sierra-nevada', 'es');
```

### Axios

```javascript
import axios from 'axios';

const api = axios.create({
  baseURL: 'http://localhost:8000/api',
  timeout: 10000,
});

// Obtener noticias con paginación
async function fetchNews(page = 1, lang = 'es') {
  try {
    const { data } = await api.get('/news', {
      params: {
        lang,
        page,
        per_page: 10,
      },
    });
    
    return {
      news: data.data,
      pagination: data.meta,
    };
  } catch (error) {
    console.error('Error fetching news:', error);
    throw error;
  }
}

// Obtener detalle de noticia
async function fetchNewsDetail(slug, lang = 'es') {
  try {
    const { data } = await api.get(`/news/${slug}`, {
      params: { lang },
    });
    
    return data.data;
  } catch (error) {
    if (error.response?.status === 404) {
      console.error('Noticia no encontrada');
    }
    throw error;
  }
}
```

---

## 🧪 Testing con cURL

```bash
# Listado de noticias en español
curl -X GET "http://localhost:8000/api/news?lang=es&per_page=10&page=1"

# Listado en inglés
curl -X GET "http://localhost:8000/api/news?lang=en"

# Detalle de noticia en español
curl -X GET "http://localhost:8000/api/news/nueva-ruta-senderismo-sierra-nevada?lang=es"

# Detalle en inglés
curl -X GET "http://localhost:8000/api/news/nueva-ruta-senderismo-sierra-nevada?lang=en"

# Con formato bonito (jq)
curl -X GET "http://localhost:8000/api/news?lang=es" | jq
```

---

## 🚀 Optimizaciones Implementadas

1. **Lazy Loading:** Las relaciones de base de datos se cargan solo cuando son necesarias
2. **Paginación:** Evita cargar todas las noticias de una vez
3. **Caching de imágenes:** Las URLs de preview se generan bajo demanda
4. **Validación estricta:** Todos los parámetros se validan antes de procesarse
5. **Manejo de errores:** Try-catch en todos los endpoints con logging
6. **Sin datos sensibles:** No se exponen datos internos o de usuarios

---

## 📝 Notas Adicionales

### Contenido HTML

El campo `content` en el detalle de noticia contiene HTML. Asegúrate de:
- Sanitizar el HTML en el frontend si usas `innerHTML`
- O usar una librería como DOMPurify
- O confiar en el contenido (recomendado si proviene del panel de admin)

### Extracto en Listado

El campo `excerpt` ya viene:
- Sin etiquetas HTML
- Limitado a 150 caracteres
- Con `...` al final si se trunca

No necesitas procesarlo adicionalmente en el frontend.

### Imágenes Rotas

Si una imagen no carga, considera implementar:
```javascript
<img 
  src={news.image_preview} 
  alt={news.title}
  onError={(e) => e.target.src = '/images/placeholder.jpg'}
/>
```

### Formato de Fechas

Las fechas vienen en dos formatos:
- `published_at`: YYYY-MM-DD (para ordenar/filtrar)
- `published_at_formatted`: DD/MM/YYYY (para mostrar al usuario)

---

## ❓ Preguntas Frecuentes (FAQs)

### 1. Listado de FAQs Agrupadas por Categoría

Obtiene todas las FAQs publicadas organizadas por categorías en el orden configurado.

**Endpoint:** `GET /api/faqs`

**Query Parameters:**

| Parámetro | Tipo | Requerido | Default | Descripción |
|-----------|------|-----------|---------|-------------|
| `lang` | string | No | `es` | Idioma de respuesta: `es` (español) o `en` (inglés) |

**Ejemplo de Petición:**

```bash
# Español (default)
GET /api/faqs

# Inglés
GET /api/faqs?lang=en
```

**Respuesta Exitosa (200 OK):**

```json
{
  "data": [
    {
      "category": "Registro",
      "category_order": 1,
      "questions": [
        {
          "id": 1,
          "question": "¿Cómo puedo registrarme en la plataforma ACTEA?",
          "answer": "<p>Para registrarte en ACTEA, sigue estos pasos:</p><ol><li>Haz clic en el botón \"Registrarse\" en la página principal</li><li>Completa el formulario con tus datos personales</li><li>Verifica tu correo electrónico</li><li>¡Listo! Ya puedes acceder a todos los servicios</li></ol>",
          "category": "Registro",
          "order": 1,
          "meta": {
            "locale": "es",
            "has_english": true,
            "available_languages": ["es", "en"]
          }
        },
        {
          "id": 2,
          "question": "¿Qué requisitos necesito para crear una cuenta?",
          "answer": "<p>Para crear una cuenta en ACTEA necesitas:</p><ul><li>Tener al menos 18 años de edad</li><li>Un correo electrónico válido</li><li>Aceptar nuestros términos y condiciones</li><li>Completar el proceso de verificación de identidad</li></ul>",
          "category": "Registro",
          "order": 2,
          "meta": {
            "locale": "es",
            "has_english": true,
            "available_languages": ["es", "en"]
          }
        }
      ]
    },
    {
      "category": "Servicios",
      "category_order": 2,
      "questions": [
        {
          "id": 3,
          "question": "¿Qué servicios ofrece ACTEA?",
          "answer": "<p>ACTEA ofrece una amplia gama de servicios para empresas y profesionales:</p><ul><li><strong>Asesoría empresarial</strong>: Consultoría estratégica y operativa</li><li><strong>Capacitación</strong>: Programas de formación especializados</li><li><strong>Networking</strong>: Eventos y conexiones profesionales</li><li><strong>Recursos digitales</strong>: Herramientas y materiales descargables</li></ul>",
          "category": "Servicios",
          "order": 1,
          "meta": {
            "locale": "es",
            "has_english": true,
            "available_languages": ["es", "en"]
          }
        }
      ]
    }
  ],
  "meta": {
    "total_categories": 2,
    "total_faqs": 3,
    "locale": "es"
  }
}
```

**Estructura de Respuesta:**

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `data` | array | Array de categorías con sus preguntas |
| `data[].category` | string | Nombre de la categoría (según idioma) |
| `data[].category_order` | integer | Orden de la categoría |
| `data[].questions` | array | Array de preguntas de esta categoría |
| `data[].questions[].id` | integer | ID de la FAQ |
| `data[].questions[].question` | string | Pregunta (según idioma) |
| `data[].questions[].answer` | string | Respuesta en formato HTML (según idioma) |
| `data[].questions[].category` | string | Categoría de la pregunta |
| `data[].questions[].order` | integer | Orden de la pregunta dentro de su categoría |
| `data[].questions[].meta` | object | Metadatos de la FAQ |
| `meta.total_categories` | integer | Total de categorías |
| `meta.total_faqs` | integer | Total de FAQs |
| `meta.locale` | string | Idioma de la respuesta |

---

### 2. Lista de Categorías con Conteo

Obtiene la lista de categorías disponibles con el número de FAQs en cada una.

**Endpoint:** `GET /api/faqs/categories`

**Query Parameters:**

| Parámetro | Tipo | Requerido | Default | Descripción |
|-----------|------|-----------|---------|-------------|
| `lang` | string | No | `es` | Idioma de respuesta: `es` (español) o `en` (inglés) |

**Ejemplo de Petición:**

```bash
# Español (default)
GET /api/faqs/categories

# Inglés
GET /api/faqs/categories?lang=en
```

**Respuesta Exitosa (200 OK):**

```json
{
  "data": [
    {
      "name": "Registro",
      "count": 2,
      "order": 1
    },
    {
      "name": "Servicios",
      "count": 2,
      "order": 2
    },
    {
      "name": "Soporte",
      "count": 2,
      "order": 3
    },
    {
      "name": "Pagos",
      "count": 1,
      "order": 4
    }
  ],
  "meta": {
    "total_categories": 4,
    "locale": "es"
  }
}
```

**Campos de Respuesta:**

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `name` | string | Nombre de la categoría (según idioma) |
| `count` | integer | Número de FAQs en esta categoría |
| `order` | integer | Orden de la categoría |

---

## 🌐 Reglas de Filtrado por Idioma

### Noticias
- **Español (`lang=es`)**: Muestra todas las noticias publicadas
- **Inglés (`lang=en`)**: Solo muestra noticias que tienen `title_en` Y `content_en` completos

### FAQs
- **Español (`lang=es`)**: Muestra todas las FAQs publicadas
- **Inglés (`lang=en`)**: Solo muestra FAQs que tienen `question_en`, `answer_en` Y `category_en` completos

---

## 📝 Ejemplos de Uso

### Ejemplo con Fetch API (JavaScript)

```javascript
// Obtener FAQs en español
async function getFaqs(lang = 'es') {
  try {
    const response = await fetch(`/api/faqs?lang=${lang}`);
    const data = await response.json();
    
    // Iterar por categorías
    data.data.forEach(category => {
      console.log(`Categoría: ${category.category}`);
      
      // Iterar por preguntas
      category.questions.forEach(faq => {
        console.log(`  - ${faq.question}`);
      });
    });
    
    return data;
  } catch (error) {
    console.error('Error al obtener FAQs:', error);
  }
}

// Obtener categorías
async function getCategories() {
  try {
    const response = await fetch('/api/faqs/categories');
    const data = await response.json();
    
    console.log(`Total de categorías: ${data.meta.total_categories}`);
    
    return data;
  } catch (error) {
    console.error('Error al obtener categorías:', error);
  }
}
```

### Ejemplo con React

```jsx
import { useState, useEffect } from 'react';

function FaqList({ lang = 'es' }) {
  const [faqs, setFaqs] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    fetch(`/api/faqs?lang=${lang}`)
      .then(res => res.json())
      .then(data => {
        setFaqs(data.data);
        setLoading(false);
      })
      .catch(error => {
        console.error('Error:', error);
        setLoading(false);
      });
  }, [lang]);

  if (loading) return <div>Cargando...</div>;

  return (
    <div className="faq-container">
      {faqs.map(category => (
        <div key={category.category} className="faq-category">
          <h2>{category.category}</h2>
          
          {category.questions.map(faq => (
            <div key={faq.id} className="faq-item">
              <h3>{faq.question}</h3>
              <div 
                dangerouslySetInnerHTML={{ __html: faq.answer }}
              />
            </div>
          ))}
        </div>
      ))}
    </div>
  );
}
```

### Ejemplo con Axios

```javascript
import axios from 'axios';

// Configurar base URL
const api = axios.create({
  baseURL: 'http://localhost:8000/api'
});

// Obtener FAQs en inglés
async function getFaqsInEnglish() {
  try {
    const response = await api.get('/faqs', {
      params: { lang: 'en' }
    });
    
    console.log(`Total FAQs: ${response.data.meta.total_faqs}`);
    
    return response.data;
  } catch (error) {
    if (error.response) {
      console.error('Error del servidor:', error.response.data);
    } else {
      console.error('Error de red:', error.message);
    }
  }
}

// Obtener categorías
async function getFaqCategories() {
  try {
    const response = await api.get('/faqs/categories');
    
    return response.data.data;
  } catch (error) {
    console.error('Error:', error);
  }
}
```

### Ejemplo con cURL

```bash
# FAQs en español
curl -X GET "http://localhost:8000/api/faqs" \
  -H "Accept: application/json"

# FAQs en inglés
curl -X GET "http://localhost:8000/api/faqs?lang=en" \
  -H "Accept: application/json"

# Categorías
curl -X GET "http://localhost:8000/api/faqs/categories" \
  -H "Accept: application/json"

# Categorías en inglés
curl -X GET "http://localhost:8000/api/faqs/categories?lang=en" \
  -H "Accept: application/json"
```

---

## 🔒 Notas de Seguridad

### HTML en Respuestas
- El campo `answer` contiene HTML sin escapar
- **IMPORTANTE**: El backend NO sanitiza el HTML antes de enviarlo
- Se asume que el contenido HTML es seguro porque proviene del panel administrativo
- Si muestras el HTML en el frontend, usa `dangerouslySetInnerHTML` con precaución
- Considera implementar sanitización del lado del cliente si es necesario

### Errores Comunes

| Código | Situación | Solución |
|--------|-----------|----------|
| `404` | Endpoint no encontrado | Verifica la URL del endpoint |
| `422` | Parámetros inválidos | Revisa que `lang` sea 'es' o 'en' |
| `500` | Error del servidor | Revisa logs en `storage/logs/laravel.log` |

---

**Última actualización:** 2 de Febrero, 2026
