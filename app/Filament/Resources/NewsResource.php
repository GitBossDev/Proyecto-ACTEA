<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\NewsResource\Pages;
use App\Models\News;
use App\Models\Resource as ResourceModel;
use App\Services\ImageService;
use App\Services\PdfService;
use App\Services\TranslationService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Filament\Notifications\Notification;

class NewsResource extends Resource
{
    protected static ?string $model = News::class;

    protected static ?string $navigationIcon = 'heroicon-o-newspaper';

    protected static ?string $navigationGroup = 'Contenido';

    protected static ?string $navigationLabel = 'Noticias';

    protected static ?string $modelLabel = 'Noticia';

    protected static ?string $pluralModelLabel = 'Noticias';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // Sección principal en español
                Forms\Components\Section::make('Contenido en Español')
                    ->description('Información principal de la noticia')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label('Título')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Forms\Set $set, ?string $state) {
                                // Generar slug automático
                                $set('slug', \Illuminate\Support\Str::slug($state));
                            })
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('slug')
                            ->label('Slug (URL amigable)')
                            ->required()
                            ->maxLength(255)
                            ->disabled()
                            ->dehydrated()
                            ->helperText('Se genera automáticamente desde el título')
                            ->columnSpanFull(),

                        Forms\Components\RichEditor::make('content')
                            ->label('Contenido')
                            ->required()
                            ->toolbarButtons([
                                'bold',
                                'italic',
                                'link',
                                'bulletList',
                                'orderedList',
                                'blockquote',
                            ])
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                // Sección de archivos
                Forms\Components\Section::make('Archivos Adjuntos')
                    ->description('Imagen principal y documento PDF opcional')
                    ->schema([
                        Forms\Components\FileUpload::make('main_image_temp')
                            ->label('Imagen Principal')
                            ->image()
                            ->imageEditor()
                            ->imageEditorAspectRatios([
                                '16:9',
                                '4:3',
                                '1:1',
                            ])
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->maxSize(5120) // 5MB
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/heic'])
                            ->helperText('Formatos: JPG, PNG, WebP, HEIC. Máximo 5MB. Se generará versión optimizada (1920x1080) y preview (500px).')
                            ->afterStateUpdated(function ($state, Forms\Set $set, ?News $record) {
                                if (!$state) return;
                                
                                try {
                                    Log::info('FileUpload: Iniciando procesamiento de imagen', [
                                        'state' => $state,
                                        'record_exists' => $record?->exists ?? false,
                                    ]);
                                    
                                    $imageService = app(ImageService::class);
                                    $resource = $imageService->processAndStore($state, 'news/images');
                                    
                                    Log::info('FileUpload: Imagen procesada', [
                                        'resource_id' => $resource->id,
                                        'path' => $resource->path,
                                    ]);
                                    
                                    // Si el registro existe, vincular inmediatamente
                                    if ($record && $record->exists) {
                                        // Eliminar imagen principal anterior
                                        $oldMainImage = $record->mainImage();
                                        if ($oldMainImage) {
                                            $imageService->delete($oldMainImage->path, $oldMainImage);
                                            $record->resources()->detach($oldMainImage->id);
                                        }
                                        
                                        // Vincular nueva imagen
                                        $record->resources()->attach($resource->id, ['type' => 'main']);
                                    }
                                    
                                    // Guardar resource_id temporalmente para el hook de creación
                                    $set('_main_image_resource_id', $resource->id);
                                    
                                    Log::info('FileUpload: Procesamiento completado exitosamente');
                                    
                                } catch (\Exception $e) {
                                    Log::error('FileUpload: Error procesando imagen', [
                                        'error' => $e->getMessage(),
                                        'trace' => $e->getTraceAsString(),
                                    ]);
                                    
                                    // Re-lanzar la excepción para que Livewire muestre el error
                                    throw $e;
                                }
                            })
                            ->dehydrated(false)
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('main_image_description')
                            ->label('Descripción de la Imagen')
                            ->maxLength(500)
                            ->helperText('Texto alternativo o descripción de la imagen para SEO y accesibilidad')
                            ->afterStateUpdated(function ($state, Forms\Get $get) {
                                $resourceId = $get('_main_image_resource_id');
                                if ($resourceId && $state) {
                                    ResourceModel::find($resourceId)?->update(['description' => $state]);
                                }
                            })
                            ->live(onBlur: true)
                            ->visible(fn (Forms\Get $get): bool => filled($get('_main_image_resource_id')))
                            ->columnSpanFull(),

                        Forms\Components\FileUpload::make('pdf_file')
                            ->label('Documento PDF (Opcional)')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(10240) // 10MB
                            ->helperText('Formato: PDF. Máximo 10MB. Almacenado en MinIO.')
                            ->live()
                            ->columnSpan(1),

                        Forms\Components\TextInput::make('pdf_filename')
                            ->label('Nombre del Documento')
                            ->maxLength(255)
                            ->helperText('Nombre descriptivo para el PDF (ej: "Reglamento 2026")')
                            ->visible(fn (Forms\Get $get): bool => filled($get('pdf_file')))
                            ->columnSpan(1),
                    ])
                    ->columns(2),

                // Sección de traducción al inglés
                Forms\Components\Section::make('Traducción al Inglés')
                    ->description('Traducción automática con LibreTranslate (puede editarse)')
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

                                    $title = $get('title');
                                    $content = $get('content');

                                    if (!$title || !$content) {
                                        Notification::make()
                                            ->warning()
                                            ->title('Campos incompletos')
                                            ->body('Debes completar el título y contenido antes de traducir')
                                            ->send();
                                        return;
                                    }

                                    // Traducir título y contenido (manteniendo HTML)
                                    $translations = $translationService->translateMultiple(
                                        [
                                            'title' => $title,
                                            'content' => $content, // Mantener HTML para preservar estilos
                                        ],
                                        [
                                            'title' => 'text',
                                            'content' => 'html', // Formato HTML para mantener estilos
                                        ]
                                    );

                                    if ($translations['title'] && $translations['content']) {
                                        $set('title_en', $translations['title']);
                                        $set('content_en', $translations['content']);

                                        Notification::make()
                                            ->success()
                                            ->title('Traducción completada')
                                            ->body('El contenido ha sido traducido al inglés correctamente.')
                                            ->send();
                                    } else {
                                        Notification::make()
                                            ->danger()
                                            ->title('Error en la traducción')
                                            ->body('No se pudo traducir el contenido. Intenta nuevamente.')
                                            ->send();
                                    }
                                }),
                        ])
                        ->columnSpanFull(),

                        Forms\Components\TextInput::make('title_en')
                            ->label('Título en Inglés')
                            ->maxLength(255)
                            ->helperText('Revisa y corrige la traducción automática si es necesario')
                            ->columnSpanFull(),

                        Forms\Components\RichEditor::make('content_en')
                            ->label('Contenido en Inglés')
                            ->toolbarButtons([
                                'bold',
                                'italic',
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

                // Información de publicación (solo lectura)
                Forms\Components\Section::make('Información de Publicación')
                    ->description('Datos automáticos del sistema')
                    ->schema([
                        Forms\Components\Placeholder::make('published_at')
                            ->label('Fecha de Publicación')
                            ->content(fn (?News $record): string => $record?->published_at 
                                ? $record->published_at->format('d/m/Y H:i') 
                                : 'Se asignará al publicar'),

                        Forms\Components\Placeholder::make('user_name')
                            ->label('Creado por')
                            ->content(fn (?News $record): string => $record?->user?->name ?? Auth::user()->name),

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
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('main_image_preview')
                    ->label('Imagen')
                    ->getStateUsing(fn (News $record) => $record->mainImage()?->preview_url)
                    ->circular()
                    ->size(60),
                    

                Tables\Columns\TextColumn::make('title')
                    ->label('Título')
                    ->searchable()
                    ->sortable()
                    ->limit(50),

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
                    ->sortable(),

                Tables\Columns\TextColumn::make('published_at')
                    ->label('Fecha de Publicación')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
            ->defaultSort('created_at', 'desc');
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
            'index' => Pages\ListNews::route('/'),
            'create' => Pages\CreateNews::route('/create'),
            'edit' => Pages\EditNews::route('/{record}/edit'),
        ];
    }
}
