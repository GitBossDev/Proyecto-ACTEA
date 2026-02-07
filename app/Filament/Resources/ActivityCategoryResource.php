<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\ActivityCategoryResource\Pages;
use App\Models\ActivityCategory;
use App\Services\ImageService;
use App\Services\TranslationService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Filament\Notifications\Notification;

class ActivityCategoryResource extends Resource
{
    protected static ?string $model = ActivityCategory::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationGroup = 'Contenido';

    protected static ?string $navigationLabel = 'Categorías de Actividades';

    protected static ?string $modelLabel = 'Categoría de Actividad';

    protected static ?string $pluralModelLabel = 'Categorías de Actividades';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // Sección principal
                Forms\Components\Section::make('Información de la Categoría')
                    ->description('Nombre y descripción de la categoría')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Forms\Set $set, ?string $state) {
                                $set('slug', \Illuminate\Support\Str::slug($state));
                            })
                            ->placeholder('Ej: Restaurantes, Alojamiento, Guías de Montaña')
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('slug')
                            ->label('Slug (URL amigable)')
                            ->required()
                            ->maxLength(255)
                            ->disabled()
                            ->dehydrated()
                            ->helperText('Se genera automáticamente desde el nombre')
                            ->columnSpanFull(),

                        Forms\Components\RichEditor::make('description')
                            ->label('Descripción')
                            ->required()
                            ->toolbarButtons([
                                'bold',
                                'italic',
                                'underline',
                                'link',
                                'bulletList',
                                'orderedList',
                                'blockquote',
                            ])
                            ->helperText('Descripción de esta categoría de actividades')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                // Sección de imagen
                Forms\Components\Section::make('Imagen Principal')
                    ->description('Imagen representativa de la categoría (máximo 10MB)')
                    ->schema([
                        Forms\Components\TextInput::make('image_name')
                            ->label('Nombre de la imagen')
                            ->placeholder('Ej: categoria-restaurantes-portada')
                            ->helperText('Nombre descriptivo para identificar la imagen')
                            ->maxLength(255)
                            ->dehydrated(false)
                            ->columnSpanFull(),
                        
                        // Mostrar imagen actual en edición
                        Forms\Components\Placeholder::make('current_image_preview')
                            ->label('Imagen Actual')
                            ->content(function ($record) {
                                if (!$record) {
                                    return null;
                                }
                                
                                $mainImage = $record->mainImage();
                                if (!$mainImage) {
                                    return new \Illuminate\Support\HtmlString('<p class="text-sm text-gray-500">Sin imagen</p>');
                                }
                                
                                $previewUrl = $mainImage->preview_url;
                                $imageUrl = $mainImage->url;
                                
                                return new \Illuminate\Support\HtmlString(
                                    '<div class="space-y-3 p-4 bg-gray-50 dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
                                        <a href="' . $imageUrl . '" target="_blank" class="block">
                                            <img src="' . $previewUrl . '" 
                                                 alt="Imagen actual" 
                                                 class="rounded-lg shadow-md w-full hover:opacity-90 transition"
                                                 onerror="this.onerror=null; this.src=\'/images/placeholder.jpg\'; this.alt=\'Error al cargar imagen\';">
                                        </a>
                                        <a href="' . $imageUrl . '" 
                                           target="_blank" 
                                           class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-white bg-primary-600 hover:bg-primary-700 rounded-lg transition">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                            Ver Imagen Completa
                                        </a>
                                    </div>'
                                );
                            })
                            ->visible(fn (string $operation, $record) => $operation === 'edit' && $record?->mainImage())
                            ->columnSpanFull(),
                        
                        Forms\Components\FileUpload::make('main_image_temp')
                            ->label(fn (string $operation) => $operation === 'edit' ? 'Cambiar Imagen Principal' : 'Imagen Principal')
                            ->image()
                            ->imageEditor()
                            ->imageEditorAspectRatios([
                                '16:9',
                                '4:3',
                                '1:1',
                            ])
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->maxSize(10240) // 10MB
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/heic'])
                            ->disk('minio-temp')
                            ->directory('images')
                            ->visibility('public')
                            ->preserveFilenames(false)
                            ->helperText('Formatos: JPG, PNG, WebP, HEIC. Máximo 10MB.')
                            ->dehydrated(false)
                            ->live()
                            ->columnSpanFull(),
                    ])
                    ->columns(1),

                // Sección de traducción al inglés
                Forms\Components\Section::make('Traducción al Inglés')
                    ->description('Traducción automática del contenido (editable)')
                    ->schema([
                        Forms\Components\Placeholder::make('translation_notice')
                            ->label('')
                            ->content('Haz clic en "Generar Traducción" para obtener una propuesta automática.')
                            ->columnSpanFull(),

                        Forms\Components\Actions::make([
                            Forms\Components\Actions\Action::make('generate_translation')
                                ->label('Generar Traducción')
                                ->icon('heroicon-o-language')
                                ->action(function (Forms\Set $set, Forms\Get $get) {
                                    $translationService = app(TranslationService::class);
                                    
                                    if (!$translationService->isAvailable()) {
                                        Notification::make()
                                            ->warning()
                                            ->title('Servicio de traducción no disponible')
                                            ->body('LibreTranslate no está accesible. Verifica la configuración en .env')
                                            ->send();
                                        return;
                                    }

                                    $description = $get('description');
                                    $name = $get('name');

                                    if (!$description || !$name) {
                                        Notification::make()
                                            ->warning()
                                            ->title('Campos incompletos')
                                            ->body('Debes completar el nombre y descripción antes de traducir')
                                            ->send();
                                        return;
                                    }

                                    $translations = $translationService->translateMultiple(
                                        [
                                            'description' => $description,
                                            'name' => $name,
                                        ],
                                        [
                                            'description' => 'html',
                                            'name' => 'text',
                                        ]
                                    );

                                    if ($translations['description'] && $translations['name']) {
                                        $set('description_en', $translations['description']);
                                        $set('name_en', $translations['name']);

                                        Notification::make()
                                            ->success()
                                            ->title('Traducción completada')
                                            ->body('El contenido ha sido traducido al inglés correctamente.')
                                            ->send();
                                    } else {
                                        Notification::make()
                                            ->danger()
                                            ->title('Error en traducción')
                                            ->body('No se pudo completar la traducción. Intenta nuevamente.')
                                            ->send();
                                    }
                                })
                                ->visible(fn (Forms\Get $get): bool => filled($get('description')) && filled($get('name'))),
                        ]),
                        
                        Forms\Components\TextInput::make('name_en')
                            ->label('Nombre en Inglés')
                            ->maxLength(255)
                            ->helperText('Traducción del nombre de la categoría')
                            ->columnSpanFull(),

                        Forms\Components\RichEditor::make('description_en')
                            ->label('Descripción en Inglés')
                            ->toolbarButtons([
                                'bold',
                                'italic',
                                'underline',
                                'link',
                                'bulletList',
                                'orderedList',
                                'blockquote',
                            ])
                            ->helperText('Revisa y corrige la traducción automática si es necesario')
                            ->columnSpanFull(),
                    ])
                    ->columns(1)
                    ->collapsed(),

                // Información de publicación
                Forms\Components\Section::make('Información de Publicación')
                    ->description('Estado y metadatos del registro')
                    ->schema([
                        Forms\Components\Placeholder::make('activities_count')
                            ->label('Actividades en esta categoría')
                            ->content(fn (?ActivityCategory $record): string => $record ? $record->activities()->count() . ' actividades' : '0 actividades'),

                        Forms\Components\Placeholder::make('user_name')
                            ->label('Creado por')
                            ->content(fn (?ActivityCategory $record): string => $record?->user?->name ?? Auth::user()->name),

                        Forms\Components\Select::make('status')
                            ->label('Estado')
                            ->options([
                                'borrador' => 'Borrador',
                                'pendiente' => 'Pendiente de Aprobación',
                                'publicado' => 'Publicado',
                            ])
                            ->default('borrador')
                            ->disabled()
                            ->dehydrated()
                            ->helperText('Usa los botones de acción para cambiar el estado'),
                    ])
                    ->columns(3)
                    ->collapsed(),
                    
                // Campos ocultos
                Forms\Components\Hidden::make('user_id')
                    ->default(Auth::id()),

                Forms\Components\Hidden::make('order')
                    ->default(0),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('main_image_preview')
                    ->label('Imagen')
                    ->getStateUsing(fn (ActivityCategory $record) => $record->mainImage()?->preview_url)
                    ->circular()
                    ->size(60),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable()
                    ->limit(40)
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('activities_count')
                    ->label('Actividades')
                    ->counts('activities')
                    ->badge()
                    ->color('info')
                    ->sortable(),

                Tables\Columns\TextColumn::make('order')
                    ->label('Orden')
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('Estado')
                    ->colors([
                        'secondary' => 'borrador',
                        'warning' => 'pendiente',
                        'success' => 'publicado',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'borrador' => 'Borrador',
                        'pendiente' => 'Pendiente',
                        'publicado' => 'Publicado',
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Autor')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'borrador' => 'Borrador',
                        'pendiente' => 'Pendiente',
                        'publicado' => 'Publicado',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('order', 'asc');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListActivityCategories::route('/'),
            'create' => Pages\CreateActivityCategory::route('/create'),
            'edit' => Pages\EditActivityCategory::route('/{record}/edit'),
        ];
    }
}
