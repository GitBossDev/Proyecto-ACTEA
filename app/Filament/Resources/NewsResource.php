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
                                    '<div class="space-y-2">
                                        <a href="' . $imageUrl . '" target="_blank" class="block">
                                            <img src="' . $previewUrl . '" 
                                                 alt="Imagen actual" 
                                                 class="rounded-lg shadow-md max-w-xs hover:opacity-90 transition"
                                                 onerror="this.onerror=null; this.src=\'/images/placeholder.jpg\'; this.alt=\'Error al cargar imagen\';">
                                        </a>
                                        <p class="text-xs text-gray-500">
                                            <a href="' . $imageUrl . '" target="_blank" class="text-primary-600 hover:underline">
                                                Ver imagen completa
                                            </a>
                                        </p>
                                    </div>'
                                );
                            })
                            ->visible(fn (string $operation, $record) => $operation === 'edit' && $record?->mainImage())
                            ->columnSpanFull(),
                        
                        // Campo oculto para guardar el ID del recurso de imagen
                        Forms\Components\Hidden::make('main_image_resource_id')
                            ->default(fn ($record) => $record?->mainImage()?->id),
                        
                        // Placeholder personalizado para upload directo de imagen
                        Forms\Components\Placeholder::make('direct_image_upload')
                            ->label(fn (string $operation) => $operation === 'edit' ? 'Cambiar Imagen Principal' : 'Imagen Principal')
                            ->content(fn (string $operation) => new \Illuminate\Support\HtmlString('
                                <div class="direct-upload-container" data-upload-type="image">
                                    <input type="file" 
                                           id="direct-image-input" 
                                           accept="image/jpeg,image/png,image/webp,image/heic" 
                                           class="hidden">
                                    <div class="upload-area border-2 border-dashed border-gray-300 rounded-lg p-6 text-center cursor-pointer hover:border-primary-500 transition"
                                         onclick="document.getElementById(\'direct-image-input\').click()">
                                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <p class="mt-2 text-sm text-gray-600">Click para seleccionar imagen</p>
                                        <p class="text-xs text-gray-500 mt-1">JPG, PNG, WebP, HEIC. Máximo 5MB</p>
                                    </div>
                                    <div class="upload-progress hidden mt-2">
                                        <div class="bg-gray-200 rounded-full h-2">
                                            <div class="bg-primary-600 h-2 rounded-full transition-all duration-300" style="width: 0%"></div>
                                        </div>
                                        <p class="text-sm text-gray-600 mt-1">Subiendo...</p>
                                    </div>
                                    <div class="upload-preview hidden mt-4">
                                        <img src="" alt="Preview" class="rounded-lg max-w-xs mx-auto">
                                        <button type="button" class="mt-2 text-sm text-red-600 hover:text-red-800">Eliminar</button>
                                    </div>
                                </div>
                            '))
                            ->columnSpan(1),

                        Forms\Components\TextInput::make('main_image_description')
                            ->label('Descripción de la Imagen')
                            ->maxLength(500)
                            ->helperText('Texto alternativo o descripción de la imagen para SEO y accesibilidad')
                            ->columnSpan(1),
                        
                        // Campo oculto para guardar el ID del recurso de PDF
                        Forms\Components\Hidden::make('pdf_resource_id')
                            ->default(fn ($record) => $record?->pdfs()->first()?->id),
                        
                        // Placeholder personalizado para upload directo de PDF
                        Forms\Components\Placeholder::make('direct_pdf_upload')
                            ->label('Documento PDF (Opcional)')
                            ->content(fn () => new \Illuminate\Support\HtmlString('
                                <div class="direct-upload-container" data-upload-type="pdf">
                                    <input type="file" 
                                           id="direct-pdf-input" 
                                           accept="application/pdf" 
                                           class="hidden">
                                    <div class="upload-area border-2 border-dashed border-gray-300 rounded-lg p-6 text-center cursor-pointer hover:border-primary-500 transition"
                                         onclick="document.getElementById(\'direct-pdf-input\').click()">
                                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                        </svg>
                                        <p class="mt-2 text-sm text-gray-600">Click para seleccionar PDF</p>
                                        <p class="text-xs text-gray-500 mt-1">Máximo 10MB</p>
                                    </div>
                                    <div class="upload-progress hidden mt-2">
                                        <div class="bg-gray-200 rounded-full h-2">
                                            <div class="bg-primary-600 h-2 rounded-full transition-all duration-300" style="width: 0%"></div>
                                        </div>
                                        <p class="text-sm text-gray-600 mt-1">Subiendo...</p>
                                    </div>
                                    <div class="upload-preview hidden mt-4">
                                        <div class="flex items-center justify-between bg-gray-100 rounded p-3">
                                            <span class="text-sm text-gray-700"></span>
                                            <button type="button" class="text-sm text-red-600 hover:text-red-800">Eliminar</button>
                                        </div>
                                    </div>
                                </div>
                            '))
                            ->columnSpan(1),

                        Forms\Components\TextInput::make('pdf_filename')
                            ->label('Nombre del Documento')
                            ->maxLength(255)
                            ->helperText('Nombre descriptivo para el PDF (ej: "Reglamento 2026")')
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
