# Convenciones de Desarrollo para Agentes de IA

Este documento define los estándares técnicos y de estilo para el proyecto ACTEA. El agente de IA debe seguir estas reglas estrictamente al generar o refactorizar código.

---

## 1. Idioma y Nomenclatura

### Código
**Todas las variables, funciones, métodos, clases y nombres de archivos deben escribirse en Inglés.**

### Formato de Nombres

- **Variables y Funciones:** `camelCase`
  ```php
  $userName = 'John';
  function getUserData() { }
  ```

- **Clases, Modelos y Controladores:** `PascalCase`
  ```php
  class UserProfile { }
  class ProductController { }
  ```

- **Tablas y Columnas de Base de Datos:** `snake_case`
  ```php
  // Tabla: user_profiles
  // Columna: created_at, user_id
  ```

### Comentarios
- **Deben escribirse en Español.**
- **No comentar línea por línea.**
- **Usar bloques de comentarios descriptivos** por cada función o bloque de lógica compleja para explicar el "qué" y el "por qué".

**Ejemplo:**
```php
/**
 * Obtiene los productos activos con sus categorías relacionadas
 * 
 * Filtra solo productos activos y carga las relaciones de manera eficiente
 * para evitar consultas N+1
 * 
 * @return Collection
 */
public function getActiveProducts()
{
    return Product::where('is_active', true)
        ->with('category')
        ->get();
}
```

---

## 2. PHP y Laravel (Backend)

### Arquitectura
- Seguir la estructura estándar de Laravel (Models, Views, Controllers).
- Utilizar Service Providers, Middleware, y Policies según sea necesario.

### Tipado
- Utilizar `declare(strict_types=1);` al inicio de cada archivo PHP.
- Declarar tipos en los argumentos y retornos de las funciones siempre que sea posible.

**Ejemplo:**
```php
<?php

declare(strict_types=1);

namespace App\Services;

class ProductService
{
    public function calculateDiscount(float $price, int $percentage): float
    {
        return $price * (1 - $percentage / 100);
    }
}
```

### Manejo de Errores
- **Implementar bloques `try-catch` en operaciones críticas:**
  - Consultas a base de datos complejas
  - APIs externas
  - Manipulación de archivos
  - Procesamiento de pagos

**Ejemplo:**
```php
public function createOrder(array $data): Order
{
    try {
        DB::beginTransaction();
        
        // Lógica de creación del pedido
        $order = Order::create($data);
        
        DB::commit();
        return $order;
        
    } catch (\Exception $e) {
        DB::rollBack();
        
        // Registrar error en logs
        Log::error('Error al crear pedido: ' . $e->getMessage(), [
            'data' => $data,
            'trace' => $e->getTraceAsString()
        ]);
        
        // Lanzar excepción personalizada
        throw new OrderCreationException('No se pudo crear el pedido');
    }
}
```

- **Usar logs de Laravel** para registrar errores significativos.
- **Retornar respuestas claras** al usuario o excepciones personalizadas.

### Validación
- Usar Form Requests para validaciones complejas.
- Validar todos los inputs del usuario.
- Mensajes de error en español.

**Ejemplo:**
```php
// app/Http/Requests/StoreProductRequest.php
class StoreProductRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'category_id' => 'required|exists:categories,id',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'El nombre del producto es obligatorio',
            'price.min' => 'El precio debe ser mayor a 0',
        ];
    }
}
```

---

## 3. Base de Datos (Eloquent)

### Convenciones de BD

- **Nombres de tablas:** plural y `snake_case` (ej. `user_profiles`, `order_items`)
- **Llaves primarias:** usar `id` como nombre estándar
- **Llaves foráneas:** seguir el estándar `singular_table_id` (ej. `user_id`, `category_id`)
- **Timestamps:** usar `created_at` y `updated_at` (automático con `$table->timestamps()`)
- **Soft Deletes:** usar `deleted_at` cuando sea necesario

### Migraciones
- **Utilizar siempre Migraciones y Seeders**
- **Evitar cambios manuales en la base de datos**
- Nombrar migraciones descriptivamente

**Ejemplo:**
```php
// database/migrations/2026_01_28_create_products_table.php
Schema::create('products', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->text('description')->nullable();
    $table->decimal('price', 10, 2);
    $table->integer('stock')->default(0);
    $table->foreignId('category_id')->constrained()->cascadeOnDelete();
    $table->boolean('is_active')->default(true);
    $table->timestamps();
    $table->softDeletes();
    
    // Índices
    $table->index('category_id');
    $table->index('is_active');
});
```

### Eloquent
- Definir relaciones claramente en los modelos.
- Usar Eager Loading para evitar consultas N+1.
- Definir `$fillable` o `$guarded` en todos los modelos.
- Usar casting para tipos de datos especiales.

**Ejemplo:**
```php
class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'price',
        'stock',
        'category_id',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
        'created_at' => 'datetime',
    ];

    // Relación con categoría
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    // Scope para productos activos
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
```

---

## 4. Frontend (Blade, JS y Tailwind)

### Vistas
- **Uso de Laravel Blade** como motor de plantillas principal.
- Organizar vistas en carpetas lógicas.
- Usar layouts y componentes reutilizables.
- Aplicar principio DRY (Don't Repeat Yourself).

**Ejemplo:**
```blade
{{-- resources/views/products/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Productos')

@section('content')
    <div class="container mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold mb-6">Productos</h1>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach($products as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>
    </div>
@endsection
```

### CSS
- **Uso exclusivo de clases de Tailwind CSS** directamente en el HTML/Blade.
- Evitar CSS inline o archivos CSS personalizados a menos que sea absolutamente necesario.
- Usar clases responsivas de Tailwind (`sm:`, `md:`, `lg:`, `xl:`).
- Mantener consistencia en colores, espaciados y tipografía.

**Ejemplo:**
```blade
<div class="bg-white rounded-lg shadow-md p-6 hover:shadow-xl transition-shadow duration-300">
    <img src="{{ $product->image }}" alt="{{ $product->name }}" 
         class="w-full h-48 object-cover rounded-md mb-4">
    
    <h3 class="text-xl font-semibold text-gray-800 mb-2">
        {{ $product->name }}
    </h3>
    
    <p class="text-gray-600 mb-4 line-clamp-2">
        {{ $product->description }}
    </p>
    
    <div class="flex justify-between items-center">
        <span class="text-2xl font-bold text-blue-600">
            ${{ number_format($product->price, 2) }}
        </span>
        
        <button class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-md transition-colors">
            Agregar
        </button>
    </div>
</div>
```

### JavaScript
- **Escribir JS Vanilla (ES6+).**
- **Evitar el uso de librerías pesadas** si la tarea se puede resolver con JS nativo.
- Usar `async/await` para operaciones asíncronas.
- Manejar errores apropiadamente.
- Código modular y funciones pequeñas.

**Ejemplo:**
```javascript
// resources/js/products.js

/**
 * Agrega un producto al carrito
 */
async function addToCart(productId) {
    try {
        const response = await fetch('/api/cart/add', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({ product_id: productId })
        });

        if (!response.ok) {
            throw new Error('Error al agregar al carrito');
        }

        const data = await response.json();
        
        // Actualizar UI
        updateCartCount(data.cart_count);
        showNotification('Producto agregado al carrito', 'success');
        
    } catch (error) {
        console.error('Error:', error);
        showNotification('No se pudo agregar el producto', 'error');
    }
}

/**
 * Actualiza el contador del carrito
 */
function updateCartCount(count) {
    const cartBadge = document.getElementById('cart-count');
    if (cartBadge) {
        cartBadge.textContent = count;
        cartBadge.classList.add('animate-bounce');
        setTimeout(() => cartBadge.classList.remove('animate-bounce'), 1000);
    }
}
```

### Integración
- El flujo de trabajo utiliza **Node.js** para la compilación de activos (Vite/Laravel Mix).
- Ejecutar `npm run dev` para desarrollo.
- Ejecutar `npm run build` para producción.

---

## 5. Filament (Panel de Administración)

### Recursos
- Usar nombres descriptivos en inglés para recursos.
- Agrupar recursos relacionados con `$navigationGroup`.
- Definir iconos apropiados con `$navigationIcon`.

### Formularios
- Usar componentes de Filament apropiados para cada tipo de dato.
- Implementar validación en los formularios.
- Usar secciones para organizar campos relacionados.

### Tablas
- Hacer columnas searchables cuando sea apropiado.
- Implementar filtros útiles.
- Usar badges y colores para estados visuales.

---

## 6. Seguridad

### Validación de Entrada
- **Nunca confiar en datos del usuario.**
- Validar todos los inputs.
- Usar Form Requests de Laravel.
- Sanitizar datos cuando sea necesario.

### Autenticación y Autorización
- Usar el sistema de autenticación de Laravel.
- Implementar Policies para autorización.
- Usar middleware para proteger rutas.

### Protección contra Ataques
- Usar tokens CSRF en formularios.
- Prevenir SQL Injection usando Eloquent y consultas parametrizadas.
- Prevenir XSS escapando salidas con Blade (`{{ }}` vs `{!! !!}`).

**Ejemplo:**
```blade
{{-- Escapa HTML automáticamente (seguro) --}}
<p>{{ $user->name }}</p>

{{-- NO escapar solo si estás 100% seguro del contenido --}}
<div>{!! $trustedHtmlContent !!}</div>
```

---

## 7. Testing

### Tipos de Tests
- **Unit Tests:** Para lógica de negocio aislada.
- **Feature Tests:** Para flujos completos de la aplicación.
- **Browser Tests:** Para interacciones complejas del frontend (opcional).

**Ejemplo:**
```php
// tests/Feature/ProductTest.php
class ProductTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_create_a_product()
    {
        $category = Category::factory()->create();
        
        $data = [
            'name' => 'Producto Test',
            'price' => 99.99,
            'category_id' => $category->id,
        ];

        $response = $this->post('/api/products', $data);

        $response->assertStatus(201);
        $this->assertDatabaseHas('products', ['name' => 'Producto Test']);
    }
}
```

---

## 8. Control de Versiones (Git)

### Commits
- Mensajes claros y descriptivos en español.
- Usar prefijos: `feat:`, `fix:`, `docs:`, `refactor:`, `test:`, `style:`

**Ejemplos:**
```bash
git commit -m "feat: agregar sistema de categorías de productos"
git commit -m "fix: corregir error en cálculo de descuentos"
git commit -m "docs: actualizar documentación de API"
git commit -m "refactor: simplificar lógica de carrito de compras"
```

### Branches
- `main` o `master`: Rama de producción
- `develop`: Rama de desarrollo
- `feature/nombre-funcionalidad`: Para nuevas funcionalidades
- `fix/nombre-bug`: Para corrección de bugs

---

## Notas para el Agente de IA

1. **Al generar código para este proyecto, prioriza la legibilidad y la seguridad.**

2. **Si una instrucción del usuario entra en conflicto con estas convenciones, notifícalo antes de proceder.**

3. **Siempre incluir comentarios descriptivos en español para funciones y lógica compleja.**

4. **Mantener consistencia con el código existente del proyecto.**

5. **Sugerir mejoras cuando veas oportunidades de optimización.**

6. **Documentar cambios significativos en los archivos de documentación correspondientes.**

---

## Checklist de Revisión de Código

Antes de considerar completado un cambio, verificar:

- [ ] Código escrito en inglés
- [ ] Comentarios en español
- [ ] Nomenclatura correcta (camelCase, PascalCase, snake_case según corresponda)
- [ ] Tipado declarado en funciones
- [ ] Manejo de errores implementado
- [ ] Validación de inputs
- [ ] Uso de Eloquent (no queries crudos sin motivo)
- [ ] Tailwind CSS en lugar de CSS personalizado
- [ ] JavaScript moderno (ES6+)
- [ ] Sin console.log() en código de producción
- [ ] Migraciones y seeders actualizados
- [ ] Tests escritos (cuando aplique)
- [ ] Documentación actualizada

---

**Última actualización:** 28 de Enero, 2026
