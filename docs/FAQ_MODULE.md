# Módulo de Preguntas Frecuentes (FAQ)

## 📋 Descripción General

Sistema completo de gestión de preguntas frecuentes con las siguientes características:
- CRUD completo de preguntas y respuestas
- Categorización reutilizable con opción de crear nuevas categorías
- Sistema de estados (borrador, pendiente, publicado)
- Permisos de aprobación (solo administradores pueden publicar)
- Ordenamiento visual drag-and-drop de categorías y preguntas
- Interfaz completamente en español

---

## 🗂️ Estructura de la Base de Datos

### Tabla: `faqs`

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | bigint | ID único autoincremental |
| `question` | string(255) | Pregunta sin formato |
| `answer` | text | Respuesta con formato HTML |
| `category` | string(100) | Categoría de la pregunta |
| `category_order` | unsignedInteger | Orden de la categoría |
| `question_order` | unsignedInteger | Orden de la pregunta dentro de su categoría |
| `status` | enum | Estados: 'borrador', 'pendiente', 'publicado' |
| `user_id` | foreignId | Usuario creador (relación con `users`) |
| `created_at` | timestamp | Fecha de creación |
| `updated_at` | timestamp | Fecha de última actualización |
| `deleted_at` | timestamp | Fecha de eliminación lógica (soft delete) |

**Índices:**
- `category` (para filtrado rápido)
- `[category_order, question_order]` (para ordenamiento)
- `status` (para filtrado por estado)

---

## 🎯 Funcionalidades Implementadas

### 1. CRUD de Preguntas Frecuentes

**Ubicación en el panel:** `/admin/faqs`

#### Formulario de Creación/Edición
- **Pregunta**: Campo de texto sin formato (máx. 255 caracteres)
- **Respuesta**: Editor de texto rico (RichEditor) con las siguientes opciones:
  - Negrita, cursiva, subrayado
  - Enlaces
  - Listas con viñetas y numeradas
  - Encabezados H2 y H3
- **Categoría**: Selector con:
  - Lista de categorías existentes (se obtienen dinámicamente de la BD)
  - Opción "Crear nueva categoría" con modal inline
  - Búsqueda de categorías
- **Estado**: Radio buttons con 3 opciones:
  - **Borrador**: Solo visible para el autor (por defecto)
  - **Pendiente**: Esperando aprobación del administrador
  - **Publicado**: Visible públicamente
  - ⚠️ **Restricción**: Solo administradores pueden cambiar el estado a "Publicado"

#### Tabla de Listado
- **Columnas visibles:**
  - Pregunta (limitada a 50 caracteres con tooltip completo)
  - Categoría (badge azul)
  - Estado (badge con colores e iconos)
  - Autor (toggleable)
  - Fechas de creación/actualización (toggleables, ocultas por defecto)

- **Filtros disponibles:**
  - Por categoría (dropdown con todas las categorías)
  - Por estado (borrador/pendiente/publicado)
  - Eliminadas (soft deletes)

- **Acciones:**
  - Ver detalles
  - Editar
  - Eliminar (soft delete)
  - Restaurar (para eliminadas)
  - Eliminar permanentemente

- **Ordenamiento por defecto:** Por `category_order` ascendente

### 2. Ordenamiento Visual con Drag-and-Drop

**Ubicación:** `/admin/faqs/order`

**Acceso:** Botón "Ordenar FAQs" en la página de listado

#### Características:
- **Vista agrupada por categorías**: Cada categoría se muestra en una tarjeta expandible
- **Drag-and-drop de categorías**: Arrastra el header de la categoría para cambiar el orden entre categorías
- **Drag-and-drop de preguntas**: Arrastra preguntas dentro de su categoría para reordenarlas
- **Actualización en tiempo real**: Los números de orden se actualizan visualmente al arrastrar
- **Solo FAQs publicadas**: Únicamente muestra preguntas con estado "Publicado"
- **Botón "Guardar Orden"**: En el header, guarda todos los cambios en la base de datos con transacción
- **Notificaciones**: 
  - Éxito al guardar
  - Error con mensaje descriptivo si algo falla

#### Instrucciones mostradas en la interfaz:
1. Arrastra las **categorías** para cambiar su orden de aparición
2. Arrastra las **preguntas** dentro de cada categoría para reordenarlas
3. Solo se muestran las preguntas con estado **"Publicado"**
4. Haz clic en **"Guardar Orden"** al terminar para aplicar los cambios

#### Tecnología:
- **SortableJS 1.15.0**: Librería de drag-and-drop
- **Livewire 3**: Sincronización en tiempo real con el backend
- **Transacciones de BD**: Garantiza consistencia al guardar

---

## 🔐 Sistema de Permisos

### Roles de Usuario

#### Cualquier usuario autenticado:
- ✅ Ver listado de FAQs
- ✅ Crear nuevas FAQs
- ✅ Editar sus propias FAQs
- ✅ Eliminar sus propias FAQs
- ✅ Cambiar estado a "Borrador" o "Pendiente"
- ✅ Acceder a la página de ordenamiento
- ✅ Guardar cambios de orden

#### Solo Administradores:
- ✅ Cambiar estado de cualquier FAQ a "Publicado"
- ✅ Editar FAQs de otros usuarios
- ✅ Eliminar FAQs de otros usuarios

### Validaciones de Seguridad

```php
// En el formulario
Forms\Components\Radio::make('status')
    ->disabled(fn () => !Auth::user()?->isAdmin())
    ->dehydrated(fn ($state) => Auth::user()?->isAdmin() || $state !== 'publicado')
    ->helperText(fn () => !Auth::user()?->isAdmin() 
        ? '⚠️ Solo los administradores pueden cambiar el estado a "Publicado"' 
        : null
    )
```

- **disabled**: No administradores no pueden interactuar con el campo status si intenta cambiar a "publicado"
- **dehydrated**: Solo envía el valor al servidor si es admin o si el estado no es "publicado"
- **helperText**: Muestra advertencia a usuarios no administradores

---

## 📦 Archivos del Módulo

### Modelos
- `app/Models/Faq.php` (108 líneas)
  - Fillable: question, answer, category, category_order, question_order, status, user_id
  - Relaciones: `user()` (belongsTo)
  - Scopes: `published()`, `pending()`, `draft()`, `ordered()`, `byCategory()`
  - Métodos: `isPublished()`, `isPending()`, `isDraft()`, `getCategories()`

### Migraciones
- `database/migrations/2026_01_28_000011_create_faqs_table.php`

### Seeders
- `database/seeders/FaqSeeder.php` (148 líneas)
  - Crea 8 FAQs de prueba en 4 categorías
  - 6 publicadas, 1 pendiente, 1 borrador

### Recursos de Filament
- `app/Filament/Resources/FaqResource.php` (189 líneas)
  - Formulario completo con RichEditor
  - Tabla con filtros
  - Configuración de permisos

### Páginas de Filament
- `app/Filament/Resources/FaqResource/Pages/ListFaqs.php` (24 líneas)
  - Listado con botón de ordenamiento
- `app/Filament/Resources/FaqResource/Pages/CreateFaq.php` (generado)
- `app/Filament/Resources/FaqResource/Pages/EditFaq.php` (generado)
- `app/Filament/Resources/FaqResource/Pages/ManageFaqOrder.php` (117 líneas)
  - Lógica de ordenamiento
  - Transacciones de BD

### Vistas
- `resources/views/filament/resources/faq-resource/pages/manage-faq-order.blade.php` (158 líneas)
  - Interfaz drag-and-drop con SortableJS
  - Sincronización con Livewire

---

## 🚀 Uso del Módulo

### Desde el Panel de Administración

#### 1. Crear una Nueva FAQ

```
1. Ir a /admin/faqs
2. Clic en "Nueva FAQ"
3. Completar:
   - Pregunta: "¿Cómo puedo...?"
   - Respuesta: Usar el editor rico para dar formato
   - Categoría: Seleccionar o crear nueva
   - Estado: Dejar en "Borrador" o cambiar a "Pendiente"
4. Guardar
```

#### 2. Aprobar una FAQ (Solo Admin)

```
1. Ir a /admin/faqs
2. Filtrar por estado "Pendiente"
3. Editar la FAQ
4. Cambiar estado a "Publicado"
5. Guardar
```

#### 3. Ordenar FAQs Publicadas

```
1. Ir a /admin/faqs
2. Clic en "Ordenar FAQs" (botón amarillo)
3. Arrastrar categorías para cambiar su orden
4. Arrastrar preguntas dentro de cada categoría
5. Clic en "Guardar Orden"
6. Confirmar notificación de éxito
```

### Desde el Código (Ejemplos)

#### Obtener FAQs Publicadas Ordenadas

```php
use App\Models\Faq;

// Todas las FAQs publicadas ordenadas
$faqs = Faq::published()->ordered()->get();

// FAQs de una categoría específica
$registroFaqs = Faq::byCategory('Registro')
    ->published()
    ->ordered()
    ->get();

// Obtener lista de categorías únicas
$categories = Faq::getCategories();
// Retorna: ['Registro', 'Servicios', 'Soporte', 'Pagos']

// Agrupar por categoría
$faqsGrouped = Faq::published()
    ->ordered()
    ->get()
    ->groupBy('category');

foreach ($faqsGrouped as $category => $questions) {
    echo "<h2>{$category}</h2>";
    foreach ($questions as $faq) {
        echo "<h3>{$faq->question}</h3>";
        echo "<div>{$faq->answer}</div>";
    }
}
```

#### Verificar Estado de una FAQ

```php
$faq = Faq::find(1);

if ($faq->isPublished()) {
    // Mostrar en el sitio público
}

if ($faq->isPending()) {
    // Notificar a administradores
}

if ($faq->isDraft()) {
    // Solo visible para el autor
}
```

#### Crear FAQ Programáticamente

```php
use App\Models\Faq;
use Illuminate\Support\Facades\Auth;

Faq::create([
    'question' => '¿Pregunta de ejemplo?',
    'answer' => '<p>Respuesta con <strong>formato HTML</strong></p>',
    'category' => 'General',
    'category_order' => 1,
    'question_order' => 1,
    'status' => 'borrador',
    'user_id' => Auth::id(),
]);
```

---

## 🎨 Estilos y Badges

### Estados
- **Borrador**: Badge gris secundario con icono de lápiz
- **Pendiente**: Badge amarillo warning con icono de reloj
- **Publicado**: Badge verde success con icono de check

### Categorías
- Badge azul info en la tabla

### Drag-and-Drop
- **Ghost class**: `bg-blue-100` (fondo azul claro al arrastrar)
- **Animación**: 150ms de transición suave
- **Cursor**: `cursor-move` en elementos arrastrables
- **Hover**: Fondo gris más oscuro en preguntas

---

## 🧪 Datos de Prueba

Para poblar la base de datos con FAQs de ejemplo:

```bash
php artisan db:seed --class=FaqSeeder
```

**Resultado:**
- ✅ 8 preguntas frecuentes creadas
- ✅ 4 categorías: Registro, Servicios, Soporte, Pagos
- ✅ 6 publicadas (para probar ordenamiento)
- ✅ 1 pendiente (para probar aprobación)
- ✅ 1 borrador (para probar visibilidad)

---

## 🔧 Próximas Mejoras Sugeridas

### API REST para Frontend
```bash
php artisan make:controller Api/FaqController
php artisan make:resource FaqResource
```

**Endpoints propuestos:**
- `GET /api/faqs?lang=es|en` - Listado agrupado por categorías
- `GET /api/faqs/categories` - Lista de categorías con conteo
- `GET /api/faqs/{id}` - Detalle de una FAQ

### Multiidioma
- Agregar campos `question_en`, `answer_en` para inglés
- Modificar formulario con tabs ES/EN
- API con filtrado por idioma similar a News

### Búsqueda Full-Text
- Agregar buscador en la vista pública
- Implementar Scout de Laravel para búsqueda avanzada

### Estadísticas
- Contador de vistas por FAQ
- FAQs más consultadas
- Dashboard de métricas

### Versionado
- Historial de cambios de cada FAQ
- Comparación de versiones
- Restauración de versiones anteriores

---

## 📝 Convenciones de Código

- ✅ `declare(strict_types=1)` en todos los archivos PHP
- ✅ Tipado estricto en funciones y métodos
- ✅ Comentarios en español
- ✅ Código (variables, funciones) en inglés
- ✅ Documentación completa en español
- ✅ Try-catch en operaciones críticas (saveOrder)
- ✅ Transacciones de BD para integridad
- ✅ Notificaciones de éxito/error al usuario

---

## 🐛 Troubleshooting

### El campo "Estado" está deshabilitado y no puedo publicar
**Causa:** No tienes rol de administrador.  
**Solución:** Solo usuarios con `role = 'admin'` pueden publicar FAQs. Solicita a un admin que apruebe tu pregunta.

### No veo ninguna FAQ en la página de ordenamiento
**Causa:** No hay FAQs con estado "Publicado".  
**Solución:** Ve a `/admin/faqs`, edita alguna FAQ y cámbiala a estado "Publicado".

### Al guardar el orden no se aplican los cambios
**Causa:** Puede haber un error en la transacción de BD.  
**Solución:** Revisa los logs en `storage/logs/laravel.log` para más detalles del error.

### No puedo crear una nueva categoría
**Causa:** El selector de categorías no tiene la opción "Crear nueva".  
**Solución:** Verifica que el campo tenga la propiedad `->createOptionForm()` configurada.

---

## 📚 Referencias

- [Filament Forms Documentation](https://filamentphp.com/docs/3.x/forms/getting-started)
- [Filament Tables Documentation](https://filamentphp.com/docs/3.x/tables/getting-started)
- [SortableJS Documentation](https://sortablejs.github.io/Sortable/)
- [Livewire Documentation](https://livewire.laravel.com/)

---

**Módulo creado el:** 2026-02-02  
**Última actualización:** 2026-02-02  
**Versión:** 1.0.0
