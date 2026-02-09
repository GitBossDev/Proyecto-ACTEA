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

**Última actualización:** 4 de Febrero, 2026

---

## 🚶 Rutas de Senderismo (Routes)

### 1. Listado de Rutas para Mapa Inicial

Obtiene todas las rutas publicadas con información básica para poblar el mapa con marcadores de inicio de ruta.

**Endpoint:** `GET /api/routes`

**Query Parameters:**

| Parámetro | Tipo | Requerido | Default | Descripción |
|-----------|------|-----------|---------|-------------|
| `lang` | string | No | `es` | Idioma de respuesta: `es` (español) o `en` (inglés) |
| `difficulty` | string | No | - | Filtrar por dificultad: `facil`, `moderada`, `dificil` |
| `max_duration` | integer | No | - | Filtrar rutas con duración <= X minutos |

**Ejemplo de Petición:**

```bash
# Todas las rutas en español
GET /api/routes

# Rutas en inglés
GET /api/routes?lang=en

# Rutas fáciles con máximo 120 minutos
GET /api/routes?difficulty=facil&max_duration=120
```

**Respuesta Exitosa (200 OK):**

```json
{
  "data": [
    {
      "id": 1,
      "name": "Ruta Circular Alto Campoo",
      "slug": "ruta-circular-alto-campoo",
      "start_latitude": 43.037018,
      "start_longitude": -4.37415,
      "difficulty": "moderada",
      "duration_minutes": 232
    },
    {
      "id": 2,
      "name": "Ascenso al Pico Tres Mares",
      "slug": "ascenso-pico-tres-mares",
      "start_latitude": 43.041203,
      "start_longitude": -4.368952,
      "difficulty": "dificil",
      "duration_minutes": 315
    }
  ],
  "meta": {
    "total": 2,
    "locale": "es"
  }
}
```

**Campos de Respuesta:**

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | integer | ID de la ruta |
| `name` | string | Nombre de la ruta |
| `slug` | string | Slug único para la URL |
| `start_latitude` | float | Latitud del punto inicial (para marcador en mapa) |
| `start_longitude` | float | Longitud del punto inicial (para marcador en mapa) |
| `difficulty` | string | Dificultad: `facil`, `moderada`, `dificil` |
| `duration_minutes` | integer | Duración estimada en minutos |

---

### 2. Detalle de Ruta para Modal (por ID)

Obtiene información de una ruta para mostrar en un modal al hacer click en un marcador del mapa. Incluye la URL del archivo GPX para dibujar la ruta completa y los puntos de interés asociados.

**Endpoint:** `GET /api/routes/{id}/modal`

**Path Parameters:**

| Parámetro | Tipo | Descripción |
|-----------|------|-------------|
| `id` | integer | ID de la ruta |

**Query Parameters:**

| Parámetro | Tipo | Requerido | Default | Descripción |
|-----------|------|-----------|---------|-------------|
| `lang` | string | No | `es` | Idioma de respuesta: `es` o `en` |

**Ejemplo de Petición:**

```bash
# Modal en español
GET /api/routes/1/modal

# Modal en inglés
GET /api/routes/1/modal?lang=en
```

**Respuesta Exitosa (200 OK):**

```json
{
  "data": {
    "id": 1,
    "name": "Ruta Circular Alto Campoo",
    "slug": "ruta-circular-alto-campoo",
    "image_preview": "http://localhost:8000/minio-proxy/routes/images/01KGMA238ZKD4QAE44VC36WHFR_preview.jpg",
    "distance_km": 11.25,
    "duration_minutes": 232,
    "difficulty": "moderada",
    "gpx_url": "http://localhost:8000/minio-proxy/routes/gpxs/01KGMA243DE8ZCV3TVP6RD5JPF.gpx",
    "points_of_interest": [
      {
        "id": 1,
        "name": "Mirador del Valle",
        "slug": "mirador-del-valle",
        "image_preview": "http://localhost:8000/minio-proxy/points/images/01KGMFJY68SHMHC43EFENRGFH1_preview.jpg",
        "latitude": 43.03668176,
        "longitude": -4.38637964,
        "order": 1
      },
      {
        "id": 2,
        "name": "Refugio de Montaña",
        "slug": "refugio-montana",
        "image_preview": "http://localhost:8000/minio-proxy/points/images/01KGMS018PH0WKQ7AZZWK7H9EY_preview.jpg",
        "latitude": 43.03671312,
        "longitude": -4.36320109,
        "order": 2
      }
    ],
    "meta": {
      "locale": "es"
    }
  }
}
```

**Campos de Respuesta:**

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | integer | ID de la ruta |
| `name` | string | Nombre de la ruta |
| `slug` | string | Slug para acceder a la página de detalle |
| `image_preview` | string\|null | URL de la imagen preview (500px) |
| `distance_km` | float | Distancia en kilómetros |
| `duration_minutes` | integer | Duración en minutos |
| `difficulty` | string | Dificultad de la ruta |
| `gpx_url` | string\|null | URL del archivo GPX para dibujar en mapa |
| `points_of_interest` | array | Puntos de interés relacionados (ordenados) |
| `points_of_interest[].id` | integer | ID del punto de interés |
| `points_of_interest[].name` | string | Nombre del punto de interés |
| `points_of_interest[].slug` | string | Slug del punto de interés |
| `points_of_interest[].image_preview` | string\|null | URL imagen preview del punto |
| `points_of_interest[].latitude` | float | Latitud del punto (para marcador) |
| `points_of_interest[].longitude` | float | Longitud del punto (para marcador) |
| `points_of_interest[].order` | integer | Orden del punto en la ruta |

---

### 3. Detalle Completo de Ruta (por slug)

Obtiene toda la información de una ruta específica para mostrar en su página individual, incluyendo estadísticas completas, archivos descargables y puntos de interés.

**Endpoint:** `GET /api/routes/{slug}`

**Path Parameters:**

| Parámetro | Tipo | Descripción |
|-----------|------|-------------|
| `slug` | string | Slug único de la ruta |

**Query Parameters:**

| Parámetro | Tipo | Requerido | Default | Descripción |
|-----------|------|-----------|---------|-------------|
| `lang` | string | No | `es` | Idioma de respuesta: `es` o `en` |

**Ejemplo de Petición:**

```bash
# Español
GET /api/routes/ruta-circular-alto-campoo

# Inglés
GET /api/routes/ruta-circular-alto-campoo?lang=en
```

**Respuesta Exitosa (200 OK):**

```json
{
  "data": {
    "id": 1,
    "name": "Ruta Circular Alto Campoo",
    "slug": "ruta-circular-alto-campoo",
    "description": "<p>Ruta circular que recorre los principales picos de la estación de esquí de Alto Campoo. Ideal para disfrutar de vistas panorámicas del valle.</p><p>El recorrido incluye:</p><ul><li>Ascenso gradual por pista forestal</li><li>Paso por tres miradores naturales</li><li>Descenso técnico por sendero de montaña</li></ul>",
    "image": {
      "url": "http://localhost:8000/minio-proxy/routes/images/01KGMA238ZKD4QAE44VC36WHFR.jpg",
      "preview_url": "http://localhost:8000/minio-proxy/routes/images/01KGMA238ZKD4QAE44VC36WHFR_preview.jpg"
    },
    "distance_km": 11.25,
    "duration_minutes": 232,
    "difficulty": "moderada",
    "elevation_positive": 967,
    "elevation_negative": 962,
    "max_altitude": 2174,
    "min_altitude": 1648,
    "pdf_url": "http://localhost:8000/minio-proxy/routes/pdfs/01KGMA23Z99SZDDFVJ41GV36C3.pdf",
    "gpx_url": "http://localhost:8000/minio-proxy/routes/gpxs/01KGMA243DE8ZCV3TVP6RD5JPF.gpx",
    "google_maps_url": "https://maps.google.com/maps?q=43.0366,-4.3864",
    "views_count": 127,
    "points_of_interest": [
      {
        "id": 1,
        "name": "Mirador del Valle",
        "slug": "mirador-del-valle",
        "image_preview": "http://localhost:8000/minio-proxy/points/images/01KGMFJY68SHMHC43EFENRGFH1_preview.jpg",
        "latitude": 43.03668176,
        "longitude": -4.38637964,
        "order": 1
      },
      {
        "id": 2,
        "name": "Refugio de Montaña",
        "slug": "refugio-montana",
        "image_preview": "http://localhost:8000/minio-proxy/points/images/01KGMS018PH0WKQ7AZZWK7H9EY_preview.jpg",
        "latitude": 43.03671312,
        "longitude": -4.36320109,
        "order": 2
      }
    ],
    "meta": {
      "locale": "es",
      "has_english": true,
      "available_languages": ["es", "en"]
    }
  }
}
```

**Campos de Respuesta:**

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | integer | ID de la ruta |
| `name` | string | Nombre de la ruta |
| `slug` | string | Slug único |
| `description` | string | Descripción completa con HTML (según idioma) |
| `image` | object\|null | Objeto con datos de imagen principal |
| `image.url` | string | URL imagen completa (1920px) |
| `image.preview_url` | string | URL imagen preview (500px) |
| `distance_km` | float | Distancia en kilómetros |
| `duration_minutes` | integer | Duración estimada en minutos |
| `difficulty` | string | Dificultad: `facil`, `moderada`, `dificil` |
| `elevation_positive` | integer\|null | Elevación positiva acumulada (metros) |
| `elevation_negative` | integer\|null | Elevación negativa acumulada (metros) |
| `max_altitude` | integer\|null | Altitud máxima (metros sobre el nivel del mar) |
| `min_altitude` | integer\|null | Altitud mínima (metros sobre el nivel del mar) |
| `pdf_url` | string\|null | URL del archivo PDF descargable |
| `gpx_url` | string\|null | URL del archivo GPX descargable |
| `google_maps_url` | string\|null | Enlace a Google Maps para "Cómo Llegar" |
| `views_count` | integer | Número total de visitas a esta ruta |
| `points_of_interest` | array | Puntos de interés ordenados por su posición en la ruta |
| `meta.locale` | string | Idioma actual de la respuesta |
| `meta.has_english` | boolean | Indica si tiene traducción al inglés |
| `meta.available_languages` | array | Idiomas disponibles |

---

## 📍 Puntos de Interés (Points of Interest)

### 1. Listado de Puntos de Interés (Paginado)

Obtiene un listado paginado de puntos de interés ordenados por número de visitas (descendente) y alfabéticamente (ascendente) como criterio de desempate.

**Endpoint:** `GET /api/points-of-interest`

**Query Parameters:**

| Parámetro | Tipo | Requerido | Default | Descripción |
|-----------|------|-----------|---------|-------------|
| `lang` | string | No | `es` | Idioma de respuesta: `es` (español) o `en` (inglés) |
| `per_page` | integer | No | `10` | Puntos por página (min: 1, max: 50) |
| `page` | integer | No | `1` | Número de página actual |

**Ejemplo de Petición:**

```bash
# Español (default), 10 puntos por página
GET /api/points-of-interest

# Inglés, 15 puntos por página
GET /api/points-of-interest?lang=en&per_page=15

# Página 2
GET /api/points-of-interest?page=2
```

**Respuesta Exitosa (200 OK):**

```json
{
  "data": [
    {
      "id": 1,
      "name": "Mirador del Águila Real",
      "slug": "mirador-del-aguila-real",
      "image_preview": "http://localhost:8000/minio-proxy/points-of-interest/images/mirador_aguila_preview.jpg",
      "description": "Espectacular mirador situado a 1.850m de altitud con vistas panorámicas de 360 grados sobre el valle de Campoo y los Picos de Europa. En días despejados se puede observar hasta 80 km de distancia. Incluye: - Panel informativo de fauna y flora - Bancos para descanso - Zona de observación de aves rapaces Mejor época: Primavera y otoño",
      "views_count": 245
    },
    {
      "id": 2,
      "name": "Cascada del Tobazo",
      "slug": "cascada-del-tobazo",
      "image_preview": "http://localhost:8000/minio-proxy/points-of-interest/images/cascada_tobazo_preview.jpg",
      "description": "Impresionante salto de agua de 15 metros de altura rodeado de vegetación exuberante. Acceso sencillo mediante sendero señalizado de 800 metros desde el aparcamiento. El entorno crea un microclima húmedo ideal para especies endémicas de helechos y musgos.",
      "views_count": 189
    }
  ],
  "links": {
    "first": "http://localhost:8000/api/points-of-interest?page=1",
    "last": "http://localhost:8000/api/points-of-interest?page=3",
    "prev": null,
    "next": "http://localhost:8000/api/points-of-interest?page=2"
  },
  "meta": {
    "locale": "es",
    "total": 25,
    "per_page": 10,
    "current_page": 1,
    "last_page": 3
  }
}
```

**Campos de Respuesta:**

- `id` (integer): ID único del punto de interés
- `name` (string): Nombre (traducido según lang)
- `slug` (string): Slug único para URL amigable
- `image_preview` (string|null): URL de la imagen preview
- `description` (string): Descripción limitada a 500 caracteres (sin HTML)
- `views_count` (integer): Número total de visitas registradas

**Criterios de Ordenamiento:**

1. **Número de visitas** (descendente): Los puntos más visitados aparecen primero
2. **Orden alfabético** (ascendente): En caso de empate en visitas, se ordena alfabéticamente

**Notas Importantes:**

- Solo muestra puntos publicados (`status = 'publicado'`)
- En inglés (`lang=en`), solo muestra puntos con `description_en` disponible
- Las descripciones están limitadas a 500 caracteres
- El HTML es eliminado automáticamente de las descripciones
- La paginación incluye enlaces para primera, última, anterior y siguiente página

### 2. Detalle Completo de Punto de Interés

Obtiene toda la información de un punto de interés específico para mostrar en su página individual.

**Endpoint:** `GET /api/points-of-interest/{slug}`

**Path Parameters:**

| Parámetro | Tipo | Descripción |
|-----------|------|-------------|
| `slug` | string | Slug único del punto de interés |

**Query Parameters:**

| Parámetro | Tipo | Requerido | Default | Descripción |
|-----------|------|-----------|---------|-------------|
| `lang` | string | No | `es` | Idioma de respuesta: `es` o `en` |

**Ejemplo de Petición:**

```bash
# Español
GET /api/points-of-interest/mirador-del-valle

# Inglés
GET /api/points-of-interest/mirador-del-valle?lang=en
```

**Respuesta Exitosa (200 OK):**

```json
{
  "data": {
    "id": 1,
    "name": "Mirador del Valle",
    "slug": "mirador-del-valle",
    "description": "<p>Espectacular mirador natural con vistas panorámicas a 360° del valle de Campoo y los picos circundantes.</p><p>Desde aquí se pueden observar:</p><ul><li>Valle de Campoo en su totalidad</li><li>Embalse del Ebro</li><li>Picos de Europa en días despejados</li><li>Flora y fauna autóctona</li></ul>",
    "image": {
      "url": "http://localhost:8000/minio-proxy/points/images/01KGMFJY68SHMHC43EFENRGFH1.jpg",
      "preview_url": "http://localhost:8000/minio-proxy/points/images/01KGMFJY68SHMHC43EFENRGFH1_preview.jpg"
    },
    "latitude": 43.03668176,
    "longitude": -4.38637964,
    "youtube_url": "https://www.youtube.com/watch?v=dQw4w9WgXcQ",
    "audio_url": "http://localhost:8000/minio-proxy/points/audio/01KGMFJY68SHMHC43EFENRGFH1.mp3",
    "views_count": 89,
    "related_routes": [
      {
        "id": 5,
        "name": "Ruta Circular Pico Tres Mares",
        "slug": "ruta-circular-pico-tres-mares",
        "preview_image": "http://localhost:8000/minio-proxy/routes/images/01KGMFJY68SHMHC43EFENRGFH1_preview.jpg"
      },
      {
        "id": 7,
        "name": "Ascensión al Cuchillón",
        "slug": "ascension-al-cuchillon",
        "preview_image": "http://localhost:8000/minio-proxy/routes/images/01KGMFJY68SHMHC43EFENRGFH2_preview.jpg"
      }
    ],
    "meta": {
      "locale": "es",
      "has_english": true,
      "available_languages": ["es", "en"],
      "has_youtube": true,
      "has_audio": true
    }
  }
}
```

**Campos de Respuesta:**

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | integer | ID del punto de interés |
| `name` | string | Nombre del punto de interés |
| `slug` | string | Slug único |
| `description` | string | Descripción completa con HTML (según idioma) |
| `image` | object\|null | Objeto con datos de imagen principal |
| `image.url` | string | URL imagen completa (1920px) |
| `image.preview_url` | string | URL imagen preview (500px) |
| `latitude` | float | Latitud de ubicación |
| `longitude` | float | Longitud de ubicación |
| `youtube_url` | string\|null | URL del video de YouTube (si está disponible) |
| `audio_url` | string\|null | URL del archivo de audio descriptivo (si está disponible) |
| `views_count` | integer | Número total de visitas a este punto de interés |
| `related_routes` | array | Rutas que incluyen este punto de interés |
| `related_routes[].id` | integer | ID de la ruta relacionada |
| `related_routes[].name` | string | Nombre de la ruta relacionada |
| `related_routes[].slug` | string | Slug de la ruta relacionada |
| `related_routes[].preview_image` | string\|null | URL de imagen preview de la ruta (500px) |
| `meta.locale` | string | Idioma actual de la respuesta |
| `meta.has_english` | boolean | Indica si tiene traducción al inglés |
| `meta.available_languages` | array | Idiomas disponibles |
| `meta.has_youtube` | boolean | Indica si tiene video de YouTube |
| `meta.has_audio` | boolean | Indica si tiene archivo de audio |

---

## 🔒 Reglas de Negocio - Rutas y Puntos de Interés

### Contenido Visible

Solo se devuelven registros que cumplan **todas** estas condiciones:

1. **Status:** `publicado` (no se muestran borradores ni pendientes)
2. **Idioma disponible:**
   - **Español (`lang=es`):** Muestra todos los registros publicados
   - **Inglés (`lang=en`):** Solo muestra registros que tienen `description_en` completa

### Filtrado por Idioma

#### Rutas
- **Español (`lang=es`)**: Muestra todas las rutas publicadas
- **Inglés (`lang=en`)**: Solo muestra rutas con `description_en` no vacía

#### Puntos de Interés
- **Español (`lang=es`)**: Muestra todos los puntos publicados
- **Inglés (`lang=en`)**: Solo muestra puntos con `description_en` no vacía

### Archivos Multimedia

#### Rutas
- **Imagen Hero:** Imagen principal optimizada (1920x1080) con versión preview (500px)
- **PDF:** Guía descargable de la ruta (si está disponible)
- **GPX:** Archivo de track GPS para navegación (si está disponible)

#### Puntos de Interés
- **Imagen:** Imagen principal optimizada con versión preview
- **Audio:** Archivo de audio descriptivo en formatos MP3, WAV, OGG, AAC, M4A (opcional)
- **YouTube:** Video explicativo embebido desde YouTube (opcional)

### Ordenamiento

- **Rutas en listado:** Ordenadas alfabéticamente por nombre
- **Puntos de Interés en rutas:** Ordenados por el campo `order` en la relación (orden lógico del recorrido)

---

## 📝 Ejemplos de Uso Frontend - Rutas

### JavaScript (Fetch API)

```javascript
// Obtener listado de rutas para mapa
async function getRoutes(difficulty = null) {
  try {
    const url = new URL('/api/routes', window.location.origin);
    if (difficulty) {
      url.searchParams.append('difficulty', difficulty);
    }
    
    const response = await fetch(url);
    const data = await response.json();
    
    // Crear marcadores en el mapa
    data.data.forEach(route => {
      addMarker(
        route.start_latitude,
        route.start_longitude,
        route.name,
        route.difficulty // Para colorear el marcador
      );
    });
    
    return data;
  } catch (error) {
    console.error('Error al obtener rutas:', error);
  }
}

// Obtener detalle para modal
async function getRouteModal(routeId) {
  try {
    const response = await fetch(`/api/routes/${routeId}/modal`);
    const data = await response.json();
    
    // Dibujar ruta GPX en el mapa
    if (data.data.gpx_url) {
      drawGPXRoute(data.data.gpx_url);
    }
    
    // Añadir puntos de interés al mapa
    data.data.points_of_interest.forEach(poi => {
      addPOIMarker(poi.latitude, poi.longitude, poi.name);
    });
    
    return data.data;
  } catch (error) {
    console.error('Error:', error);
  }
}

// Obtener detalle completo
async function getRouteDetail(slug, lang = 'es') {
  try {
    const response = await fetch(`/api/routes/${slug}?lang=${lang}`);
    const data = await response.json();
    
    console.log('Ruta:', data.data.name);
    console.log('Distancia:', data.data.distance_km, 'km');
    console.log('Duración:', data.data.duration_minutes, 'min');
    
    return data.data;
  } catch (error) {
    console.error('Error:', error);
  }
}
```

### React Example

```jsx
import { useState, useEffect } from 'react';

function RouteMap() {
  const [routes, setRoutes] = useState([]);
  const [selectedRoute, setSelectedRoute] = useState(null);

  useEffect(() => {
    // Cargar rutas para el mapa
    fetch('/api/routes')
      .then(res => res.json())
      .then(data => setRoutes(data.data));
  }, []);

  const handleMarkerClick = async (routeId) => {
    // Cargar detalle para modal
    const response = await fetch(`/api/routes/${routeId}/modal`);
    const data = await response.json();
    setSelectedRoute(data.data);
  };

  return (
    <div className="relative w-full h-screen">
      <Map>
        {routes.map(route => (
          <Marker
            key={route.id}
            lat={route.start_latitude}
            lng={route.start_longitude}
            color={getDifficultyColor(route.difficulty)}
            onClick={() => handleMarkerClick(route.id)}
          />
        ))}
      </Map>

      {selectedRoute && (
        <Modal>
          <h2>{selectedRoute.name}</h2>
          <img src={selectedRoute.image_preview} alt={selectedRoute.name} />
          <p>Distancia: {selectedRoute.distance_km} km</p>
          <p>Duración: {selectedRoute.duration_minutes} min</p>
          <a href={`/rutas/${selectedRoute.slug}`}>Ver más</a>
        </Modal>
      )}
    </div>
  );
}
```

---

## 🧪 Testing con cURL - Rutas y Puntos de Interés

```bash
# Listado de rutas
curl -X GET "http://localhost:8000/api/routes"

# Filtrar rutas fáciles
curl -X GET "http://localhost:8000/api/routes?difficulty=facil"

# Modal de ruta
curl -X GET "http://localhost:8000/api/routes/1/modal"

# Detalle completo de ruta (español)
curl -X GET "http://localhost:8000/api/routes/ruta-circular-alto-campoo"

# Detalle de ruta en inglés
curl -X GET "http://localhost:8000/api/routes/ruta-circular-alto-campoo?lang=en"

# Detalle de punto de interés
curl -X GET "http://localhost:8000/api/points-of-interest/mirador-del-valle"

# Con formato bonito (jq)
curl -X GET "http://localhost:8000/api/routes" | jq
```

---

## 📊 Contador de Visitas

### 1. Incrementar Visitas de Ruta

Registra una visualización de una ruta incrementando su contador interno. Útil para estadísticas de contenido más visitado.

**Endpoint:** `POST /api/routes/{slug}/view`

**Path Parameters:**

| Parámetro | Tipo | Descripción |
|-----------|------|-------------|
| `slug` | string | Slug único de la ruta |

**Características:**
- No requiere autenticación
- No distingue entre idiomas (incrementa el mismo contador para ES/EN)
- Retorna el contador actualizado
- Es idempotente y seguro (múltiples llamadas solo incrementan)

**Ejemplo de Petición:**

```bash
POST /api/routes/ruta-circular-alto-campoo/view
```

**Respuesta Exitosa (200 OK):**

```json
{
  "message": "Visita registrada exitosamente",
  "data": {
    "slug": "ruta-circular-alto-campoo",
    "views_count": 127
  }
}
```

**Respuesta de Error (404 Not Found):**

```json
{
  "message": "Ruta no encontrada",
  "error": "NOT_FOUND"
}
```

---

### 2. Incrementar Visitas de Punto de Interés

Registra una visualización de un punto de interés incrementando su contador interno.

**Endpoint:** `POST /api/points-of-interest/{slug}/view`

**Path Parameters:**

| Parámetro | Tipo | Descripción |
|-----------|------|-------------|
| `slug` | string | Slug único del punto de interés |

**Características:**
- No requiere autenticación
- No distingue entre idiomas (incrementa el mismo contador para ES/EN)
- Retorna el contador actualizado
- Es idempotente y seguro (múltiples llamadas solo incrementan)

**Ejemplo de Petición:**

```bash
POST /api/points-of-interest/mirador-del-valle/view
```

**Respuesta Exitosa (200 OK):**

```json
{
  "message": "Visita registrada exitosamente",
  "data": {
    "slug": "mirador-del-valle",
    "views_count": 89
  }
}
```

**Respuesta de Error (404 Not Found):**

```json
{
  "message": "Punto de interés no encontrado",
  "error": "NOT_FOUND"
}
```

---

### Ejemplo de Uso con JavaScript (Fetch API)

```javascript
/**
 * Registrar visita a una ruta
 */
async function trackRouteView(slug) {
  try {
    const response = await fetch(`/api/routes/${slug}/view`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        // No se requiere token de autenticación
      }
    });

    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }

    const data = await response.json();
    console.log(`Visita registrada. Total visitas: ${data.data.views_count}`);
    
    return data;
  } catch (error) {
    console.error('Error al registrar visita:', error);
  }
}

/**
 * Registrar visita a un punto de interés
 */
async function trackPoiView(slug) {
  try {
    const response = await fetch(`/api/points-of-interest/${slug}/view`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
      }
    });

    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`);
    }

    const data = await response.json();
    console.log(`Visita registrada. Total visitas: ${data.data.views_count}`);
    
    return data;
  } catch (error) {
    console.error('Error al registrar visita:', error);
  }
}

// Uso: Registrar vista cuando el usuario accede a la página
// Ejecutar UNA VEZ cuando se carga la página de detalle
document.addEventListener('DOMContentLoaded', () => {
  const routeSlug = 'ruta-circular-alto-campoo'; // Obtener del DOM o URL
  trackRouteView(routeSlug);
});
```

### Ejemplo con React Hook

```jsx
import { useEffect } from 'react';

function RouteDetailPage({ routeSlug }) {
  useEffect(() => {
    // Registrar vista cuando se monta el componente
    const trackView = async () => {
      try {
        const response = await fetch(`/api/routes/${routeSlug}/view`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' }
        });
        
        if (response.ok) {
          const data = await response.json();
          console.log('Visita registrada:', data.data.views_count);
        }
      } catch (error) {
        console.error('Error al registrar visita:', error);
      }
    };

    trackView();
  }, [routeSlug]); // Solo ejecutar cuando cambia el slug

  return (
    <div>
      {/* Contenido de la ruta */}
    </div>
  );
}
```

### Buenas Prácticas

1. **Registrar solo una vez por sesión:** Considera usar localStorage para evitar múltiples registros del mismo usuario
2. **No bloquear renderizado:** Ejecutar en segundo plano sin esperar respuesta
3. **Manejo de errores silencioso:** Si falla el registro, no afectar la experiencia del usuario
4. **Respetar privacidad:** Este endpoint no registra información del usuario, solo incrementa un contador

### Testing con cURL

```bash
# Registrar visita a una ruta
curl -X POST "http://localhost:8000/api/routes/ruta-circular-alto-campoo/view" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json"

# Registrar visita a un punto de interés
curl -X POST "http://localhost:8000/api/points-of-interest/mirador-del-valle/view" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json"

# Con respuesta formateada
curl -X POST "http://localhost:8000/api/routes/ruta-circular-alto-campoo/view" | jq
```

---

## 🏃‍♂️ Otras Actividades (Other Activities)

### 1. Rutas Destacadas para Carrusel

Obtiene las 5 rutas más visitadas para mostrar en el carrusel de la página principal. Las rutas se ordenan primero por número de visitas (descendente) y luego alfabéticamente como criterio de desempate.

**Endpoint:** `GET /api/routes/featured`

**Query Parameters:**

| Parámetro | Tipo | Requerido | Default | Descripción |
|-----------|------|-----------|---------|-------------|
| `lang` | string | No | `es` | Idioma de respuesta: `es` (español) o `en` (inglés) |

**Ejemplo de Petición:**

```bash
# Español (default)
GET /api/routes/featured

# Inglés
GET /api/routes/featured?lang=en
```

**Respuesta Exitosa (200 OK):**

```json
{
  "data": [
    {
      "id": 1,
      "name": "Ruta Circular Pico Tres Mares",
      "slug": "ruta-circular-pico-tres-mares",
      "duration_minutes": "280",
      "distance_km": "11.20",
      "difficulty": "dificil",
      "description": "Ascenso al emblemático Pico Tres Mares (2.175m), desde donde nacen tres vertientes fluviales. Características: Desnivel: +850m Vistas panorámicas espectaculares Observación de fauna de alta montaña Paso por el refugio de Cebolleda",
      "image_preview": "http://localhost:8000/minio-proxy/routes/images/route_01_tres_mares_preview.jpg"
    },
    {
      "id": 2,
      "name": "Sendero del Río Híjar",
      "slug": "sendero-del-rio-hijar",
      "duration_minutes": "150",
      "distance_km": "8.50",
      "difficulty": "facil",
      "description": "Ruta tranquila siguiendo el curso del río Híjar a través de bosques de hayas y robledales. Perfecta para familias con niños. Área de picnic en el km 3.",
      "image_preview": "http://localhost:8000/minio-proxy/routes/images/route_02_rio_hijar_preview.jpg"
    }
  ],
  "meta": {
    "total": 5,
    "locale": "es"
  }
}
```

**Campos de Respuesta:**

- `id` (integer): ID único de la ruta
- `name` (string): Nombre de la ruta (traducido según lang)
- `slug` (string): Slug único para URL amigable
- `duration_minutes` (string): Duración estimada en minutos
- `distance_km` (string): Distancia total en kilómetros
- `difficulty` (string): Nivel de dificultad: `facil`, `moderada`, `dificil`
- `description` (string): Descripción limitada a 500 caracteres (sin HTML)
- `image_preview` (string|null): URL de la imagen preview

**Notas Importantes:**

- Siempre retorna exactamente 5 rutas (las más visitadas)
- Si hay empate en número de visitas, se ordenan alfabéticamente
- Las descripciones están limitadas a 500 caracteres
- En inglés (`lang=en`), solo muestra rutas con `description_en` disponible

### 2. Listado de Categorías de Actividades

Obtiene todas las categorías de actividades publicadas, ordenadas según el orden configurado en el CMS.

**Endpoint:** `GET /api/activity-categories`

**Query Parameters:**

| Parámetro | Tipo | Requerido | Default | Descripción |
|-----------|------|-----------|---------|-------------|
| `lang` | string | No | `es` | Idioma de respuesta: `es` (español) o `en` (inglés) |

**Ejemplo de Petición:**

```bash
# Español (default)
GET /api/activity-categories

# Inglés
GET /api/activity-categories?lang=en
```

**Respuesta Exitosa (200 OK):**

```json
{
  "data": [
    {
      "id": 1,
      "name": "Alquiler de equipo",
      "slug": "alquiler-de-equipo",
      "image_preview": "http://localhost:8000/minio-proxy/activity-categories/images/alquiler_preview.jpg"
    },
    {
      "id": 2,
      "name": "Actividades acuáticas",
      "slug": "actividades-acuaticas",
      "image_preview": "http://localhost:8000/minio-proxy/activity-categories/images/acuaticas_preview.jpg"
    },
    {
      "id": 3,
      "name": "Deportes de aventura",
      "slug": "deportes-de-aventura",
      "image_preview": "http://localhost:8000/minio-proxy/activity-categories/images/aventura_preview.jpg"
    }
  ],
  "meta": {
    "total": 3,
    "locale": "es"
  }
}
```

**Campos de Respuesta:**

- `id` (integer): ID único de la categoría
- `name` (string): Nombre de la categoría (traducido según lang)
- `slug` (string): Slug único para URL amigable
- `image_preview` (string|null): URL de la imagen preview de la categoría

**Notas Importantes:**

- Las categorías se ordenan según el campo `order` configurado en el CMS
- Solo muestra categorías publicadas (`status = 'publicado'`)
- En inglés (`lang=en`), solo muestra categorías con `description_en` disponible

### 3. Detalle de Categoría con Actividades

Obtiene información completa de una categoría específica, incluyendo todas las actividades relacionadas ordenadas.

**Endpoint:** `GET /api/activity-categories/{slug}`

**Path Parameters:**

| Parámetro | Tipo | Requerido | Descripción |
|-----------|------|-----------|-------------|
| `slug` | string | Sí | Slug único de la categoría |

**Query Parameters:**

| Parámetro | Tipo | Requerido | Default | Descripción |
|-----------|------|-----------|---------|-------------|
| `lang` | string | No | `es` | Idioma de respuesta: `es` (español) o `en` (inglés) |

**Ejemplo de Petición:**

```bash
# Español (default)
GET /api/activity-categories/alquiler-de-equipo

# Inglés
GET /api/activity-categories/alquiler-de-equipo?lang=en
```

**Respuesta Exitosa (200 OK):**

```json
{
  "data": {
    "id": 1,
    "name": "Alquiler de equipo",
    "slug": "alquiler-de-equipo",
    "description": "Servicio completo de alquiler de equipamiento deportivo para todas las actividades de montaña. Disponemos de material de última generación, revisado y homologado según normativas europeas. Incluye:  - Esquís, botas y bastones - Raquetas de nieve - Material de escalada y vía ferrata - Bicicletas de montaña - Cascos y protecciones",
    "image": "http://localhost:8000/minio-proxy/activity-categories/images/alquiler.jpg",
    "image_preview": "http://localhost:8000/minio-proxy/activity-categories/images/alquiler_preview.jpg",
    "activities": [
      {
        "id": 10,
        "name": "Alquiler de equipo JSON",
        "slug": "alquiler-de-equipo-json",
        "description": "Servicio de alquiler de equipo deportivo de montaña con tecnología de gestión JSON. Equipamiento de última generación con sistema de reserva online automático. Incluye: - Material de escalada certificado - Equipo de alta montaña - Dispositivos GPS - Sistema de trazabilidad digital Todo el equipo **cuenta con revisión trimestral** y certificación CE.",
        "image_preview": "http://localhost:8000/minio-proxy/other-activities/images/activity_json_preview.jpg",
        "published_at": "2026-02-09 12:30:45"
      },
      {
        "id": 11,
        "name": "Alquiler de equipo especial invierno",
        "slug": "alquiler-de-equipo-especial-invierno",
        "description": "Equipamiento especializado para condiciones invernales extremas. Material técnico de alta montaña adaptado a temperaturas bajo cero y condiciones de nieve. Incluye: - Crampones profesionales - Piolets técnicos - Esquís de travesía - Ropa térmica de alta montaña - Sacos de dormir -30°C Perfecto para ascensiones invernales y expediciones en alta mont...",
        "image_preview": "http://localhost:8000/minio-proxy/other-activities/images/invierno_preview.jpg",
        "published_at": "2026-02-08 08:15:22"
      }
    ]
  }
}
```

**Campos de Respuesta:**

**Categoría:**
- `id` (integer): ID único de la categoría
- `name` (string): Nombre de la categoría (traducido según lang)
- `slug` (string): Slug único para URL amigable
- `description` (string): Descripción completa de la categoría (sin HTML)
- `image` (string|null): URL de la imagen principal
- `image_preview` (string|null): URL de la imagen preview
- `activities` (array): Lista de actividades relacionadas

**Actividades (dentro del array):**
- `id` (integer): ID único de la actividad
- `name` (string): Nombre de la actividad (traducido según lang)
- `slug` (string): Slug único para URL amigable
- `description` (string): Descripción limitada a 500 caracteres (sin HTML)
- `image_preview` (string|null): URL de la imagen preview
- `published_at` (string): Fecha y hora de publicación (formato: YYYY-MM-DD HH:MM:SS)

**Respuesta Error (404 NOT FOUND):**

```json
{
  "message": "Categoría no encontrada",
  "error": "NOT_FOUND"
}
```

**Notas Importantes:**

- Las actividades dentro de cada categoría están ordenadas por **fecha de publicación descendente** (más recientes primero)
- Solo muestra actividades publicadas (`status = 'publicado'`)
- Las descripciones de las actividades están limitadas a 500 caracteres
- En inglés (`lang=en`), solo muestra actividades con `description_en` disponible
- El HTML es eliminado automáticamente de las descripciones

### 4. Detalle de Actividad

Obtiene información completa de una actividad específica.

**Endpoint:** `GET /api/other-activities/{slug}`

**Path Parameters:**

| Parámetro | Tipo | Requerido | Descripción |
|-----------|------|-----------|-------------|
| `slug` | string | Sí | Slug único de la actividad |

**Query Parameters:**

| Parámetro | Tipo | Requerido | Default | Descripción |
|-----------|------|-----------|---------|-------------|
| `lang` | string | No | `es` | Idioma de respuesta: `es` (español) o `en` (inglés) |

**Ejemplo de Petición:**

```bash
# Español (default)
GET /api/other-activities/alquiler-de-equipo-json

# Inglés
GET /api/other-activities/alquiler-de-equipo-json?lang=en
```

**Respuesta Exitosa (200 OK):**

```json
{
  "data": {
    "id": 10,
    "name": "Alquiler de equipo JSON",
    "slug": "alquiler-de-equipo-json",
    "description": "Servicio de alquiler de equipo deportivo de montaña con tecnología de gestión JSON. Equipamiento de última generación con sistema de reserva online automático.\n\nIncluye:\n- Material de escalada certificado\n- Equipo de alta montaña\n- Dispositivos GPS\n- Sistema de trazabilidad digital\n\nTodo el equipo **cuenta con revisión trimestral** y certificación CE.",
    "image": "http://localhost:8000/minio-proxy/other-activities/images/activity_json.jpg",
    "image_preview": "http://localhost:8000/minio-proxy/other-activities/images/activity_json_preview.jpg",
    "category": {
      "id": 1,
      "name": "Alquiler de equipo",
      "slug": "alquiler-de-equipo"
    }
  }
}
```

**Campos de Respuesta:**

- `id` (integer): ID único de la actividad
- `name` (string): Nombre de la actividad (traducido según lang)
- `slug` (string): Slug único para URL amigable
- `description` (string): Descripción completa de la actividad (sin HTML)
- `image` (string|null): URL de la imagen principal
- `image_preview` (string|null): URL de la imagen preview
- `category` (object): Información básica de la categoría relacionada
  - `id` (integer): ID de la categoría
  - `name` (string): Nombre de la categoría
  - `slug` (string): Slug de la categoría

**Respuesta Error (404 NOT FOUND):**

```json
{
  "message": "Actividad no encontrada",
  "error": "NOT_FOUND"
}
```

**Notas Importantes:**

- Solo muestra actividades publicadas (`status = 'publicado'`)
- El HTML es eliminado automáticamente de la descripción
- En inglés (`lang=en`), solo muestra actividades con `description_en` disponible
- La categoría relacionada siempre se incluye en la respuesta

### Ejemplos de Uso con JavaScript

#### Carrusel de Rutas Destacadas

```javascript
// Obtener las 5 rutas más visitadas para el carrusel
async function loadFeaturedRoutes() {
  try {
    const response = await fetch('/api/routes/featured?lang=es');
    const data = await response.json();
    
    // data.data contiene las 5 rutas
    const routes = data.data;
    
    // Renderizar carrusel
    routes.forEach(route => {
      console.log(`${route.name} - ${route.difficulty}`);
      console.log(`Duración: ${route.duration_minutes} min`);
      console.log(`Distancia: ${route.distance_km} km`);
    });
  } catch (error) {
    console.error('Error loading featured routes:', error);
  }
}
```

#### Listado de Categorías

```javascript
// Obtener todas las categorías de actividades
async function loadActivityCategories() {
  try {
    const response = await fetch('/api/activity-categories?lang=es');
    const data = await response.json();
    
    console.log(`Total categorías: ${data.meta.total}`);
    
    data.data.forEach(category => {
      console.log(`${category.name} - ${category.slug}`);
    });
  } catch (error) {
    console.error('Error loading categories:', error);
  }
}
```

#### Detalle de Categoría con Actividades

```javascript
// Obtener una categoría específica con sus actividades
async function loadCategoryDetail(slug) {
  try {
    const response = await fetch(`/api/activity-categories/${slug}?lang=es`);
    
    if (!response.ok) {
      if (response.status === 404) {
        console.error('Categoría no encontrada');
        return;
      }
      throw new Error('Error al cargar categoría');
    }
    
    const data = await response.json();
    const category = data.data;
    
    console.log(`Categoría: ${category.name}`);
    console.log(`Descripción: ${category.description}`);
    console.log(`Actividades (${category.activities.length}):`);
    
    category.activities.forEach(activity => {
      console.log(`  - ${activity.name}`);
      console.log(`    ${activity.description.substring(0, 100)}...`);
    });
  } catch (error) {
    console.error('Error loading category:', error);
  }
}

// Ejemplo de uso
loadCategoryDetail('alquiler-de-equipo');
```

#### Detalle de Actividad

```javascript
// Obtener detalle completo de una actividad
async function loadActivityDetail(slug) {
  try {
    const response = await fetch(`/api/other-activities/${slug}?lang=es`);
    
    if (!response.ok) {
      if (response.status === 404) {
        console.error('Actividad no encontrada');
        return;
      }
      throw new Error('Error al cargar actividad');
    }
    
    const data = await response.json();
    const activity = data.data;
    
    console.log(`Actividad: ${activity.name}`);
    console.log(`Categoría: ${activity.category.name}`);
    console.log(`Descripción: ${activity.description}`);
    console.log(`Imagen: ${activity.image}`);
  } catch (error) {
    console.error('Error loading activity:', error);
  }
}

// Ejemplo de uso
loadActivityDetail('alquiler-de-equipo-json');
```

### Testing con cURL

```bash
# Obtener rutas destacadas
curl "http://localhost:8000/api/routes/featured"

# Obtener categorías de actividades
curl "http://localhost:8000/api/activity-categories"

# Obtener categorías en inglés
curl "http://localhost:8000/api/activity-categories?lang=en"

# Obtener detalle de categoría con actividades
curl "http://localhost:8000/api/activity-categories/alquiler-de-equipo"

# Obtener detalle de actividad
curl "http://localhost:8000/api/other-activities/alquiler-de-equipo-json"

# Con respuesta formateada (requiere jq)
curl "http://localhost:8000/api/routes/featured" | jq
curl "http://localhost:8000/api/activity-categories" | jq
curl "http://localhost:8000/api/activity-categories/alquiler-de-equipo" | jq
curl "http://localhost:8000/api/other-activities/alquiler-de-equipo-json" | jq
```

---

**Última actualización:** 8 de Febrero, 2026
