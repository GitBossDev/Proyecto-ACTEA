<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\OtherActivityResource\Pages;
use App\Models\OtherActivity;
use App\Models\Resource as ResourceModel;
use App\Services\ImageService;
use App\Services\TranslationService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Filament\Notifications\Notification;

class OtherActivityResource extends Resource
{
    protected static ?string $model = OtherActivity::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?string $navigationGroup = 'Contenido';

    protected static ?string $navigationLabel = 'Otras Actividades';

    protected static ?string $modelLabel = 'Otra Actividad';

    protected static ?string $pluralModelLabel = 'Otras Actividades';

    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // Sección principal en español
                Forms\Components\Section::make('Información Principal')
                    ->description('Datos del negocio o actividad local')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Forms\Set $set, ?string $state) {
                                // Generar slug automático
                                $set('slug', \Illuminate\Support\Str::slug($state));
                            })
                            ->placeholder('Ej: Restaurante Casa Rural, Guía de Montaña')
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
                            ->helperText('Descripción detallada de la actividad o negocio')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                // Sección de imagen
                Forms\Components\Section::make('Imagen Principal')
                    ->description('Imagen representativa de la actividad (máximo 10MB)')
                    ->schema([
                        Forms\Components\TextInput::make('image_name')
                            ->label('Nombre de la imagen')
                            ->placeholder('Ej: restaurante-casa-rural-exterior')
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

                // Sección de categorización
                Forms\Components\Section::make('Categorización')
                    ->description('Clasifica la actividad por categoría')
                    ->schema([
                        Forms\Components\Select::make('activity_category_id')
                            ->label('Categoría')
                            ->relationship('category', 'name')
                            ->preload()
                            ->searchable()
                            ->required()
                            ->placeholder('Seleccione una categoría')
                            ->helperText('Solo se muestran categorías publicadas')
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)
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
                                    
                                    // Verificar disponibilidad del servicio
                                    if (!$translationService->isAvailable()) {
                                        Notification::make()
                                            ->warning()
                                            ->title('Servicio de traducción no disponible')
                                            ->body('LibreTranslate no está accesible. Verifica la configuración en .env')
                                            ->send();
                                        return;
                                    }

                                    $description = $get('description');

                                    if (!$description) {
                                        Notification::make()
                                            ->warning()
                                            ->title('Campos incompletos')
                                            ->body('Debes completar la descripción antes de traducir')
                                            ->send();
                                        return;
                                    }

                                    // Traducir descripción (HTML)
                                    $translatedDescription = $translationService->translateToEnglish($description, 'html');

                                    if ($translatedDescription) {
                                        $set('description_en', $translatedDescription);

                                        Notification::make()
                                            ->success()
                                            ->title('Traducción completada')
                                            ->body('La descripción ha sido traducida al inglés correctamente.')
                                            ->send();
                                    } else {
                                        Notification::make()
                                            ->danger()
                                            ->title('Error en traducción')
                                            ->body('No se pudo completar la traducción. Intenta nuevamente.')
                                            ->send();
                                    }
                                })
                                ->visible(fn (Forms\Get $get): bool => filled($get('description'))),
                        ]),
                        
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
                        Forms\Components\Placeholder::make('user_name')
                            ->label('Creado por')
                            ->content(fn (?OtherActivity $record): string => $record?->user?->name ?? Auth::user()->name),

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
                    ->columns(2)
                    ->collapsed(),
                    
                // Campo oculto para el user_id
                Forms\Components\Hidden::make('user_id')
                    ->default(Auth::id()),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('main_image_preview')
                    ->label('Imagen')
                    ->getStateUsing(fn (OtherActivity $record) => $record->mainImage()?->preview_url)
                    ->circular()
                    ->size(60),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable()
                    ->limit(40)
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('category.name')
                    ->label('Categoría')
                    ->badge()
                    ->color('info')
                    ->searchable()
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
                Tables\Filters\SelectFilter::make('activity_category_id')
                    ->label('Categoría')
                    ->relationship('category', 'name')
                    ->preload()
                    ->searchable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('name', 'asc');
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
            'index' => Pages\ListOtherActivities::route('/'),
            'create' => Pages\CreateOtherActivity::route('/create'),
            'edit' => Pages\EditOtherActivity::route('/{record}/edit'),
            'order' => Pages\OrderOtherActivities::route('/order'),
        ];
    }
}
