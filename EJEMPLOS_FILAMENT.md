# Ejemplos Prácticos - Filament ACTEA

## 📝 Índice
1. [Crear un CRUD Básico](#1-crear-un-crud-básico)
2. [Personalizar Formularios](#2-personalizar-formularios)
3. [Personalizar Tablas](#3-personalizar-tablas)
4. [Crear Widgets](#4-crear-widgets)
5. [Relaciones entre Modelos](#5-relaciones-entre-modelos)
6. [Validaciones Personalizadas](#6-validaciones-personalizadas)
7. [Acciones Personalizadas](#7-acciones-personalizadas)

---

## 1. Crear un CRUD Básico

### Ejemplo: Sistema de Productos

```bash
# Crear recurso completo
php artisan make:filament-resource Product --generate
```

#### Personalizar el Modelo (app/Models/Product.php)

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'name',
        'description',
        'price',
        'stock',
        'category_id',
        'is_active',
        'image',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'price' => 'decimal:2',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
```

#### Migración (database/migrations/xxxx_create_products_table.php)

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->integer('stock')->default(0);
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->string('image')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
```

```bash
# Ejecutar migración
php artisan migrate
```

---

## 2. Personalizar Formularios

### Editar ProductResource.php (app/Filament/Resources/ProductResource.php)

```php
<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';
    
    protected static ?string $navigationGroup = 'Catálogo';
    
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Información del Producto')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, Forms\Set $set) => 
                                $set('slug', str()->slug($state))
                            ),

                        Forms\Components\Select::make('category_id')
                            ->label('Categoría')
                            ->relationship('category', 'name')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')
                                    ->required(),
                            ]),

                        Forms\Components\RichEditor::make('description')
                            ->label('Descripción')
                            ->columnSpanFull()
                            ->toolbarButtons([
                                'bold',
                                'italic',
                                'underline',
                                'bulletList',
                                'orderedList',
                            ]),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Precio e Inventario')
                    ->schema([
                        Forms\Components\TextInput::make('price')
                            ->label('Precio')
                            ->required()
                            ->numeric()
                            ->prefix('$')
                            ->minValue(0)
                            ->step(0.01),

                        Forms\Components\TextInput::make('stock')
                            ->label('Stock')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->default(0),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Activo')
                            ->default(true)
                            ->inline(false),
                    ])
                    ->columns(3),

                Forms\Components\Section::make('Imagen')
                    ->schema([
                        Forms\Components\FileUpload::make('image')
                            ->label('Imagen del producto')
                            ->image()
                            ->directory('products')
                            ->imageEditor()
                            ->maxSize(2048)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->label('Imagen')
                    ->circular(),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('category.name')
                    ->label('Categoría')
                    ->sortable()
                    ->badge()
                    ->color('success'),

                Tables\Columns\TextColumn::make('price')
                    ->label('Precio')
                    ->money('usd')
                    ->sortable(),

                Tables\Columns\TextColumn::make('stock')
                    ->label('Stock')
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state === 0 => 'danger',
                        $state < 10 => 'warning',
                        default => 'success',
                    }),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Estado')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->relationship('category', 'name')
                    ->label('Categoría')
                    ->multiple()
                    ->preload(),

                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Estado')
                    ->placeholder('Todos')
                    ->trueLabel('Activos')
                    ->falseLabel('Inactivos'),

                Tables\Filters\Filter::make('low_stock')
                    ->label('Stock Bajo')
                    ->query(fn ($query) => $query->where('stock', '<', 10)),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    
                    Tables\Actions\BulkAction::make('activate')
                        ->label('Activar')
                        ->icon('heroicon-o-check')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['is_active' => true]))
                        ->deselectRecordsAfterCompletion(),

                    Tables\Actions\BulkAction::make('deactivate')
                        ->label('Desactivar')
                        ->icon('heroicon-o-x-mark')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['is_active' => false]))
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
```

---

## 3. Personalizar Tablas

### Búsqueda Global

```php
->searchable(['name', 'description', 'category.name'])
```

### Columnas con Badges

```php
Tables\Columns\TextColumn::make('status')
    ->badge()
    ->color(fn (string $state): string => match ($state) {
        'pending' => 'warning',
        'processing' => 'info',
        'completed' => 'success',
        'cancelled' => 'danger',
    })
```

### Columnas con Iconos

```php
Tables\Columns\IconColumn::make('verified')
    ->boolean()
    ->trueIcon('heroicon-o-shield-check')
    ->falseIcon('heroicon-o-shield-exclamation')
```

---

## 4. Crear Widgets

### Widget de Estadísticas

```bash
php artisan make:filament-widget StatsOverview --stats
```

#### Editar el Widget (app/Filament/Widgets/StatsOverview.php)

```php
<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 0;

    protected function getStats(): array
    {
        return [
            Stat::make('Total Productos', Product::count())
                ->description('Productos en catálogo')
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->color('success')
                ->chart([7, 12, 15, 18, 22, 25, 28]),

            Stat::make('Productos Activos', Product::where('is_active', true)->count())
                ->description('Disponibles para venta')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('info'),

            Stat::make('Stock Bajo', Product::where('stock', '<', 10)->count())
                ->description('Productos con poco inventario')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color('warning'),

            Stat::make('Sin Stock', Product::where('stock', 0)->count())
                ->description('Productos agotados')
                ->descriptionIcon('heroicon-m-x-circle')
                ->color('danger'),
        ];
    }
}
```

### Widget de Gráfico

```bash
php artisan make:filament-widget ProductsChart --chart
```

#### Editar el Widget (app/Filament/Widgets/ProductsChart.php)

```php
<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use Filament\Widgets\ChartWidget;

class ProductsChart extends ChartWidget
{
    protected static ?string $heading = 'Productos por Categoría';

    protected static ?int $sort = 1;

    protected function getData(): array
    {
        $data = Product::query()
            ->selectRaw('categories.name, COUNT(*) as count')
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->groupBy('categories.name')
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Productos',
                    'data' => $data->pluck('count')->toArray(),
                    'backgroundColor' => [
                        'rgb(255, 99, 132)',
                        'rgb(54, 162, 235)',
                        'rgb(255, 205, 86)',
                        'rgb(75, 192, 192)',
                        'rgb(153, 102, 255)',
                    ],
                ],
            ],
            'labels' => $data->pluck('name')->toArray(),
        ];
    }

    protected function getType(): string
    {
        return 'bar'; // 'bar', 'line', 'pie', 'doughnut', 'polarArea', 'radar'
    }
}
```

### Registrar Widgets en el Dashboard

Editar [app/Filament/Pages/Dashboard.php](app/Filament/Pages/Dashboard.php) (crear si no existe):

```php
<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\ProductsChart;

class Dashboard extends \Filament\Pages\Dashboard
{
    protected function getHeaderWidgets(): array
    {
        return [
            StatsOverview::class,
            ProductsChart::class,
        ];
    }
}
```

---

## 5. Relaciones entre Modelos

### RelationManager para Productos → Categorías

```bash
php artisan make:filament-relation-manager CategoryResource products name
```

#### Editar CategoryResource.php

```php
public static function getRelations(): array
{
    return [
        RelationManagers\ProductsRelationManager::class,
    ];
}
```

#### Personalizar RelationManager

```php
<?php

namespace App\Filament\Resources\CategoryResource\RelationManagers;

use Filament\Forms;
use Filament\Tables;
use Filament\Resources\RelationManagers\RelationManager;

class ProductsRelationManager extends RelationManager
{
    protected static string $relationship = 'products';

    public function form(Forms\Form $form): Forms\Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('price')
                    ->numeric()
                    ->prefix('$')
                    ->required(),
            ]);
    }

    public function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name'),
                Tables\Columns\TextColumn::make('price')->money('usd'),
                Tables\Columns\TextColumn::make('stock'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }
}
```

---

## 6. Validaciones Personalizadas

### Validaciones en el Formulario

```php
Forms\Components\TextInput::make('email')
    ->email()
    ->required()
    ->unique(ignoreRecord: true)
    ->validationMessages([
        'unique' => 'Este email ya está registrado.',
        'required' => 'El email es obligatorio.',
        'email' => 'Debe ser un email válido.',
    ]),

Forms\Components\TextInput::make('phone')
    ->tel()
    ->required()
    ->regex('/^[0-9]{10}$/')
    ->validationMessages([
        'regex' => 'El teléfono debe tener 10 dígitos.',
    ]),

Forms\Components\TextInput::make('age')
    ->numeric()
    ->minValue(18)
    ->maxValue(100)
    ->validationMessages([
        'min' => 'Debe ser mayor de 18 años.',
        'max' => 'La edad máxima es 100 años.',
    ]),
```

### Validaciones con Reglas Personalizadas

```php
Forms\Components\TextInput::make('username')
    ->required()
    ->rules([
        'alpha_dash',
        'min:3',
        'max:20',
        function ($attribute, $value, $fail) {
            if (str_contains(strtolower($value), 'admin')) {
                $fail('No puede usar la palabra "admin" en el username.');
            }
        },
    ]),
```

---

## 7. Acciones Personalizadas

### Acciones en Tablas

```php
Tables\Actions\Action::make('duplicate')
    ->label('Duplicar')
    ->icon('heroicon-o-document-duplicate')
    ->requiresConfirmation()
    ->action(function (Product $record) {
        $newProduct = $record->replicate();
        $newProduct->name = $record->name . ' (Copia)';
        $newProduct->save();
        
        Notification::make()
            ->title('Producto duplicado')
            ->success()
            ->send();
    }),

Tables\Actions\Action::make('toggleStatus')
    ->label(fn (Product $record) => $record->is_active ? 'Desactivar' : 'Activar')
    ->icon(fn (Product $record) => $record->is_active ? 'heroicon-o-x-circle' : 'heroicon-o-check-circle')
    ->color(fn (Product $record) => $record->is_active ? 'danger' : 'success')
    ->action(function (Product $record) {
        $record->update(['is_active' => !$record->is_active]);
        
        Notification::make()
            ->title('Estado actualizado')
            ->success()
            ->send();
    }),
```

### Bulk Actions Personalizadas

```php
Tables\Actions\BulkAction::make('updatePrice')
    ->label('Actualizar Precio')
    ->icon('heroicon-o-currency-dollar')
    ->form([
        Forms\Components\Select::make('action')
            ->label('Acción')
            ->options([
                'increase' => 'Aumentar',
                'decrease' => 'Disminuir',
                'set' => 'Establecer',
            ])
            ->required(),
        Forms\Components\TextInput::make('value')
            ->label('Valor')
            ->numeric()
            ->required()
            ->suffix('%'),
    ])
    ->action(function ($records, array $data) {
        foreach ($records as $record) {
            $price = $record->price;
            
            $newPrice = match ($data['action']) {
                'increase' => $price * (1 + $data['value'] / 100),
                'decrease' => $price * (1 - $data['value'] / 100),
                'set' => $data['value'],
            };
            
            $record->update(['price' => $newPrice]);
        }
        
        Notification::make()
            ->title('Precios actualizados')
            ->success()
            ->send();
    })
    ->deselectRecordsAfterCompletion(),
```

---

## 🎯 Comandos de Ejecución

Después de crear cualquiera de estos recursos:

```bash
# Ejecutar migraciones
php artisan migrate

# Limpiar caché
php artisan optimize:clear

# Iniciar servidor
php artisan serve
```

Acceder al panel: **http://localhost:8000/admin**

---

**Última actualización:** 27 de Enero, 2026
