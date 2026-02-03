# Implementación de Funcionalidad de Rutas - ACTEA CMS

## Resumen

Se ha implementado completamente la funcionalidad de gestión de rutas en el panel de administración Filament del proyecto ACTEA. Esta funcionalidad permite crear, editar y gestionar rutas de senderismo/turismo rural con capacidades avanzadas de carga de archivos y traducción automática.

## Funcionalidades Implementadas

### 1. **Modelo Route** (`app/Models/Route.php`)
- Gestión completa de rutas con campos técnicos (distancia, duración, elevación, etc.)
- Generación automática de slugs únicos
- Relaciones con recursos multimedia (imágenes, PDFs, GPX)
- Métodos auxiliares para formateo de datos
- Soporte para estados de publicación (borrador, pendiente, publicado)

### 2. **Servicio GPX** (`app/Services/GpxService.php`)
- Procesamiento automático de archivos GPX (máximo 2MB)
- Extracción de metadatos de ruta:
  - Distancia en kilómetros
  - Duración estimada (regla de Naismith)
  - Elevación positiva y negativa
  - Altitud máxima y mínima
  - Coordenadas del punto de inicio
- Validación de archivos GPX usando la librería `sibyx/phpgpx`

### 3. **Interface Filament** (`app/Filament/Resources/RouteResource.php`)
- Formulario completo con secciones organizadas:
  - **Información Básica**: Nombre, slug automático, descripción rica
  - **Archivos Adjuntos**: Imagen principal, PDF, archivo GPX
  - **Datos de la Ruta**: Campos técnicos con autocompletado desde GPX
  - **Traducción al Inglés**: Sistema de traducción automática usando LibreTranslate

### 4. **Carga de Archivos**
- **Imagen Principal**: Hasta 5MB, formatos comunes, procesamiento automático a 1080px + preview 500px
- **PDF**: Hasta 10MB, para versión offline de la ruta
- **GPX**: Hasta 2MB, con extracción automática de metadatos
- Almacenamiento organizado en MinIO: `routes/images/`, `routes/pdfs/`, `routes/gpx/`

### 5. **Páginas Personalizadas de Filament**
- **CreateRoute**: Formulario de creación con botones de estado (borrador, proponer, publicar)
- **EditRoute**: Edición con gestión de archivos existentes y nuevos
- Procesamiento automático de archivos temporales desde MinIO-temp

### 6. **Sistema de Estados y Permisos**
- **Borrador**: Accesible para todos los usuarios
- **Pendiente**: Para revisión por administradores
- **Publicado**: Solo administradores pueden publicar/despublicar
- Integración con sistema de roles del proyecto

## Archivos Creados/Modificados

### Nuevos Archivos
```
app/Models/Route.php
app/Services/GpxService.php
app/Filament/Resources/RouteResource.php
app/Filament/Resources/RouteResource/Pages/CreateRoute.php
app/Filament/Resources/RouteResource/Pages/EditRoute.php
app/Filament/Resources/RouteResource/Pages/ListRoutes.php
database/migrations/2026_02_03_195810_add_description_en_to_routes_table.php
```

### Archivos Modificados
```
app/Models/User.php (añadido método hasRole)
database/migrations/2026_01_30_111243_add_start_coordinates_to_routes_table.php (verificaciones condicionales)
composer.json (librería sibyx/phpgpx)
```

### Dependencias Añadidas
- `sibyx/phpgpx`: Librería para procesamiento de archivos GPX

## Estructura de Base de Datos

### Tabla `routes`
- Campos existentes: `id`, `name`, `slug`, `description`, `distance_km`, `duration_hours`, `difficulty`, etc.
- **Nuevos campos**:
  - `description_en`: Descripción en inglés (traducción automática)
  - `start_latitude`, `start_longitude`: Coordenadas del punto de inicio

### Tabla `resource_route` (pivot)
- Vincula recursos multimedia con rutas
- Tipos: `hero` (imagen principal), `gallery` (PDFs), `gpx` (archivos GPX)

## Flujo de Trabajo

### Creación de Rutas
1. Usuario completa información básica (nombre, descripción)
2. Carga archivos: imagen principal, PDF opcional, GPX
3. **Extracción automática** de metadatos desde GPX
4. Traducción automática de descripción al inglés (si LibreTranslate está disponible)
5. Usuario puede guardar como borrador, proponer para revisión, o publicar (admin)

### Procesamiento de Archivos
1. Archivos se almacenan temporalmente en MinIO-temp
2. Al guardar la ruta:
   - Imagen procesada (optimización + preview)
   - PDF almacenado directamente
   - GPX almacenado + metadatos extraídos
3. Archivos movidos a estructura definitiva en MinIO
4. Registros creados en tabla `resources`

### Estados y Publicación
- **Borrador**: Cualquier usuario puede crear/editar
- **Pendiente**: Enviado para revisión del administrador
- **Publicado**: Solo administradores, visible públicamente

## Características Técnicas

### Validaciones
- Archivos GPX: Extensión `.gpx`, máximo 2MB
- Imágenes: JPG, PNG, WebP, HEIC, máximo 5MB
- PDFs: Formato PDF válido, máximo 10MB

### Optimizaciones
- Procesamiento de imágenes con Intervention Image (GD driver)
- Cálculo eficiente de metadatos GPX usando fórmula de Haversine
- Gestión de memoria durante procesamiento de archivos
- Logs detallados para debugging

### Integración con Servicios Existentes
- **ImageService**: Reutilizado para procesamiento de imágenes
- **TranslationService**: Integrado para traducción automática
- **MinioService**: Almacenamiento en la nube
- **PdfService**: Gestión de documentos PDF

## Configuración Requerida

### Variables de Entorno
```env
# LibreTranslate para traducción automática
LIBRETRANSLATE_URL=http://localhost:5000

# MinIO para almacenamiento de archivos
MINIO_ENDPOINT=http://localhost:9000
MINIO_ACCESS_KEY=your-access-key
MINIO_SECRET_KEY=your-secret-key
MINIO_BUCKET=actea
```

### Permisos MinIO
El bucket `actea` debe tener las carpetas:
- `routes/images/`
- `routes/pdfs/`
- `routes/gpx/`

## Próximos Pasos

1. **Testing**: Crear tests unitarios y de integración
2. **API**: Exponer rutas via API para frontend público
3. **Mapas**: Integración con mapas para mostrar rutas GPX
4. **Búsqueda**: Implementar búsqueda por ubicación, dificultad, etc.
5. **Estadísticas**: Panel de estadísticas de rutas más populares

## Notas para Desarrollo

- Todos los archivos siguen las convenciones de estilo del proyecto
- Código documentado en español
- Variables y métodos en inglés
- Manejo de errores robusto con logs detallados
- Integración completa con sistema de permisos existente

La implementación está lista para usar y se integra perfectamente con la arquitectura existente del proyecto ACTEA.