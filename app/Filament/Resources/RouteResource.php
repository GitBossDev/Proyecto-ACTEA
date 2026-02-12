<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\RouteResource\Pages;
use App\Models\Route;
use App\Models\Resource as ResourceModel;
use App\Services\ImageService;
use App\Services\PdfService;
use App\Services\GpxService;
use App\Services\TranslationService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class RouteResource extends Resource
{
    protected static ?string $model = Route::class;

    protected static ?string $navigationIcon = 'heroicon-o-map';

    protected static ?string $navigationGroup = 'Contenido';

    protected static ?string $navigationLabel = 'Rutas';

    protected static ?string $modelLabel = 'Ruta';

    protected static ?string $pluralModelLabel = 'Rutas';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // Sección principal en español
                Forms\Components\Section::make('Información Básica')
                    ->description('Datos principales de la ruta')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre de la Ruta')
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
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                // Sección de archivos
                Forms\Components\Section::make('Archivos Adjuntos')
                    ->description('Imagen principal, PDF y archivo GPX de la ruta')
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
                                    return new \Illuminate\Support\HtmlString('<p class="text-sm text-gray-500">Sin imagen principal</p>');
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
                            ->columnSpan(1),

                        Forms\Components\TextInput::make('main_image_description')
                            ->label('Descripción de la Imagen')
                            ->maxLength(500)
                            ->helperText('Texto alternativo o descripción de la imagen para SEO y accesibilidad')
                            ->visible(fn (Forms\Get $get): bool => filled($get('main_image_temp')))
                            ->columnSpan(1),

                        // Mostrar PDF actual en edición
                        Forms\Components\Placeholder::make('current_pdf_preview')
                            ->label('Documento PDF Actual')
                            ->content(function ($record) {
                                if (!$record) {
                                    return null;
                                }
                                
                                $pdfResource = $record->pdfFile();
                                if (!$pdfResource) {
                                    return new \Illuminate\Support\HtmlString('<p class="text-sm text-gray-500">Sin documento PDF adjunto</p>');
                                }
                                
                                $pdfUrl = $pdfResource->url;
                                $filename = $pdfResource->filename ?? 'Documento.pdf';
                                $filesize = $pdfResource->size 
                                    ? number_format($pdfResource->size / 1024, 0) . ' KB' 
                                    : 'Tamaño desconocido';
                                
                                return new \Illuminate\Support\HtmlString(
                                    '<div class="space-y-2 p-4 bg-gray-50 dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
                                        <div class="flex items-center gap-3">
                                            <svg class="w-10 h-10 text-red-600" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z"/>
                                                <path d="M8 10h4M8 14h4"/>
                                            </svg>
                                            <div class="flex-1">
                                                <p class="font-medium text-gray-900 dark:text-gray-100">' . htmlspecialchars($filename) . '</p>
                                                <p class="text-xs text-gray-500">' . $filesize . '</p>
                                            </div>
                                        </div>
                                        <a href="' . $pdfUrl . '" 
                                           target="_blank" 
                                           class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-white bg-primary-600 hover:bg-primary-700 rounded-lg transition">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                            Ver PDF
                                        </a>
                                    </div>'
                                );
                            })
                            ->visible(fn (string $operation, $record) => $operation === 'edit' && $record?->pdfFile())
                            ->columnSpanFull(),

                        Forms\Components\FileUpload::make('pdf_file')
                            ->label(fn (string $operation) => $operation === 'edit' ? 'Cambiar Documento PDF' : 'Documento PDF (Opcional)')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(10240) // 10MB
                            ->disk('minio-temp')
                            ->directory('pdfs')
                            ->visibility('public')
                            ->preserveFilenames(false)
                            ->helperText('Formato: PDF. Máximo 10MB. Ruta en formato PDF para lugares con poca conexión.')
                            ->dehydrated(false)
                            ->live()
                            ->columnSpan(1),

                        Forms\Components\TextInput::make('pdf_filename')
                            ->label('Nombre del PDF')
                            ->maxLength(500)
                            ->helperText('Descripción del documento PDF (ej: "Ruta Senderismo Sierra")')
                            ->visible(fn (Forms\Get $get): bool => filled($get('pdf_file')))
                            ->columnSpan(1),

                        // Mostrar GPX actual en edición
                        Forms\Components\Placeholder::make('current_gpx_preview')
                            ->label('Archivo GPX Actual')
                            ->content(function ($record) {
                                if (!$record) {
                                    return null;
                                }
                                
                                $gpxResource = $record->gpxFile();
                                if (!$gpxResource) {
                                    return new \Illuminate\Support\HtmlString('<p class="text-sm text-gray-500">Sin archivo GPX adjunto</p>');
                                }
                                
                                $gpxUrl = $gpxResource->url;
                                $filename = $gpxResource->filename ?? 'Ruta.gpx';
                                $filesize = $gpxResource->size 
                                    ? number_format($gpxResource->size / 1024, 0) . ' KB' 
                                    : 'Tamaño desconocido';
                                
                                return new \Illuminate\Support\HtmlString(
                                    '<div class="space-y-2 p-4 bg-gray-50 dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
                                        <div class="flex items-center gap-3">
                                            <svg class="w-10 h-10 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z"/>
                                                <path d="M8 10h4M8 14h4"/>
                                            </svg>
                                            <div class="flex-1">
                                                <p class="font-medium text-gray-900 dark:text-gray-100">' . htmlspecialchars($filename) . '</p>
                                                <p class="text-xs text-gray-500">' . $filesize . '</p>
                                            </div>
                                        </div>
                                        <a href="' . $gpxUrl . '" 
                                           download
                                           class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-white bg-primary-600 hover:bg-primary-700 rounded-lg transition">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                            </svg>
                                            Descargar GPX
                                        </a>
                                    </div>'
                                );
                            })
                            ->visible(fn (string $operation, $record) => $operation === 'edit' && $record?->gpxFile())
                            ->columnSpanFull(),

                        Forms\Components\FileUpload::make('gpx_file')
                            ->label(fn (string $operation) => $operation === 'edit' ? 'Cambiar Archivo GPX' : 'Archivo GPX')
                            ->acceptedFileTypes([
                                'application/gpx+xml',
                                'application/xml',
                                'text/xml',
                                'application/octet-stream'
                            ])
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->maxSize(2048) // 2MB
                            ->disk('minio-temp')
                            ->directory('gpxs')
                            ->visibility('public')
                            ->preserveFilenames(false)
                            ->helperText('Formato: GPX. Máximo 2MB.')
                            ->dehydrated(false)
                            ->live()
                            ->afterStateUpdated(function (Forms\Set $set, $state, Forms\Get $get) {
                                // Cuando se sube un GPX, extraer metadatos automáticamente
                                if ($state) {
                                    try {
                                        // Verificar que sea un UploadedFile válido
                                        if (is_object($state) && method_exists($state, 'getClientOriginalExtension')) {
                                            $extension = strtolower($state->getClientOriginalExtension());
                                            
                                            if ($extension !== 'gpx') {
                                                Notification::make()
                                                    ->title('Archivo inválido')
                                                    ->danger()
                                                    ->body('Solo se permiten archivos GPX')
                                                    ->send();
                                                return;
                                            }
                                            
                                            $gpxService = app(GpxService::class);
                                            $metadata = $gpxService->extractMetadata($state);
                                            
                                            // Llenar campos automáticamente
                                            $set('distance_km', $metadata['distance_km']);
                                            $set('duration_minutes', $metadata['duration_minutes']);
                                            $set('elevation_positive', $metadata['elevation_positive']);
                                            $set('elevation_negative', $metadata['elevation_negative']);
                                            $set('max_altitude', $metadata['max_altitude']);
                                            $set('min_altitude', $metadata['min_altitude']);
                                            $set('start_latitude', $metadata['start_latitude']);
                                            $set('start_longitude', $metadata['start_longitude']);
                                            
                                            Notification::make()
                                                ->title('Metadatos GPX extraídos')
                                                ->success()
                                                ->body('Los datos de la ruta se han completado automáticamente desde el archivo GPX.')
                                                ->send();
                                        }
                                            
                                    } catch (\Exception $e) {
                                        Notification::make()
                                            ->title('Error al procesar GPX')
                                            ->danger()
                                            ->body('No se pudieron extraer los metadatos: ' . $e->getMessage())
                                            ->send();
                                    }
                                }
                            })
                            ->columnSpan(1),

                        Forms\Components\TextInput::make('gpx_filename')
                            ->label('Nombre del Archivo GPX')
                            ->maxLength(500)
                            ->helperText('Nombre descriptivo para el archivo GPX')
                            ->visible(fn (Forms\Get $get): bool => filled($get('gpx_file')))
                            ->columnSpan(1),
                    ])
                    ->columns(2),

                // Sección de datos de la ruta (algunos serán completados por GPX)
                Forms\Components\Section::make('Datos de la Ruta')
                    ->description('Información técnica de la ruta (algunos campos se completan automáticamente desde el GPX)')
                    ->schema([
                        Forms\Components\TextInput::make('distance_km')
                            ->label('Distancia (km)')
                            ->numeric()
                            ->inputMode('decimal')
                            ->suffix('km')
                            ->helperText('Se calcula automáticamente desde el GPX, pero puede editarse'),

                        Forms\Components\TextInput::make('duration_minutes')
                            ->label('Duración Estimada (minutos)')
                            ->numeric()
                            ->inputMode('decimal')
                            ->suffix('min')
                            ->helperText('Se calcula automáticamente usando la regla de Naismith, pero puede ajustarse'),

                        Forms\Components\Select::make('difficulty')
                            ->label('Dificultad')
                            ->options([
                                'facil' => 'Fácil',
                                'moderada' => 'Moderada',
                                'dificil' => 'Difícil',
                            ])
                            ->default('moderada')
                            ->required(),

                        Forms\Components\TextInput::make('elevation_positive')
                            ->label('Desnivel Positivo (m)')
                            ->numeric()
                            ->inputMode('decimal')
                            ->suffix('m')
                            ->helperText('Se calcula desde el GPX'),

                        Forms\Components\TextInput::make('elevation_negative')
                            ->label('Desnivel Negativo (m)')
                            ->numeric()
                            ->inputMode('decimal')
                            ->suffix('m')
                            ->helperText('Se calcula desde el GPX'),

                        Forms\Components\TextInput::make('max_altitude')
                            ->label('Altitud Máxima (m)')
                            ->numeric()
                            ->inputMode('decimal')
                            ->suffix('m')
                            ->helperText('Se obtiene desde el GPX'),

                        Forms\Components\TextInput::make('min_altitude')
                            ->label('Altitud Mínima (m)')
                            ->numeric()
                            ->inputMode('decimal')
                            ->suffix('m')
                            ->helperText('Se obtiene desde el GPX'),

                        Forms\Components\TextInput::make('start_latitude')
                            ->label('Latitud Inicial')
                            ->numeric()
                            ->inputMode('decimal')
                            ->helperText('Punto de inicio de la ruta (desde GPX)'),

                        Forms\Components\TextInput::make('start_longitude')
                            ->label('Longitud Inicial')
                            ->numeric()
                            ->inputMode('decimal')
                            ->helperText('Punto de inicio de la ruta (desde GPX)'),
                    ])
                    ->columns(3),

                // Sección de enlace a Google Maps
                Forms\Components\Section::make('Información Adicional')
                    ->description('Enlace para "Cómo Llegar" usando Google Maps')
                    ->schema([
                        Forms\Components\TextInput::make('google_maps_url')
                            ->label('Enlace de Google Maps')
                            ->url()
                            ->required()
                            ->maxLength(1000)
                            ->placeholder('https://maps.google.com/maps?q=...')
                            ->helperText('Copiar vínculo de Google Maps para la ubicación de inicio de la ruta.')
                            ->suffixAction(
                                Forms\Components\Actions\Action::make('test_maps_link')
                                    ->icon('heroicon-m-arrow-top-right-on-square')
                                    ->url(fn (Forms\Get $get): ?string => $get('google_maps_url'), shouldOpenInNewTab: true)
                                    ->visible(fn (Forms\Get $get): bool => filled($get('google_maps_url')))
                            )
                            ->live()
                            ->columnSpanFull(),
                        
                        // Vista previa del enlace de Google Maps
                        Forms\Components\Placeholder::make('maps_preview')
                            ->label('Vista Previa')
                            ->content(function (Forms\Get $get) {
                                $url = $get('google_maps_url');
                                
                                if (empty($url)) {
                                    return new \Illuminate\Support\HtmlString(
                                        '<p class="text-sm text-gray-500">Ingresa un enlace de Google Maps para ver la vista previa</p>'
                                    );
                                }
                                
                                // Validar que sea un enlace válido de Google Maps
                                // Acepta formatos: maps.google.com, google.com/maps, goo.gl, maps.app.goo.gl
                                if (!preg_match('/^https?:\/\/(www\.)?(google\.(com|es|[a-z]{2,3})\/maps|maps\.google\.(com|es|[a-z]{2,3})|goo\.gl|maps\.app\.goo\.gl)/i', $url)) {
                                    return new \Illuminate\Support\HtmlString(
                                        '<div class="p-3 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg">
                                            <p class="text-sm text-yellow-800 dark:text-yellow-200">
                                                <strong>⚠️ Advertencia:</strong> El enlace no parece ser de Google Maps
                                            </p>
                                        </div>'
                                    );
                                }
                                
                                return new \Illuminate\Support\HtmlString(
                                    '<div class="p-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg">
                                        <div class="flex items-start gap-3">
                                            <svg class="w-8 h-8 text-green-600 dark:text-green-400 flex-shrink-0 mt-1" fill="currentColor" viewBox="0 0 24 24">
                                                <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/>
                                            </svg>
                                            <div class="flex-1">
                                                <p class="text-sm font-medium text-green-800 dark:text-green-200 mb-2">
                                                    ✓ Enlace de Google Maps válido
                                                </p>
                                                <a href="' . htmlspecialchars($url) . '" 
                                                   target="_blank" 
                                                   class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                                    </svg>
                                                    Abrir en Google Maps
                                                </a>
                                            </div>
                                        </div>
                                    </div>'
                                );
                            })
                            ->visible(fn (Forms\Get $get): bool => filled($get('google_maps_url')))
                            ->columnSpanFull(),
                    ])
                    ->columns(1),

                // Sección de traducción automática
                Forms\Components\Section::make('Traducción al Inglés')
                    ->description('Traducción automática de la descripción (editable)')
                    ->schema([
                        Forms\Components\Actions::make([
                            Forms\Components\Actions\Action::make('translate_content')
                                ->label('Traducir Descripción al Inglés')
                                ->icon('heroicon-o-language')
                                ->color('info')
                                ->action(function (Forms\Set $set, Forms\Get $get) {
                                    $description = $get('description');
                                    
                                    if (empty($description)) {
                                        Notification::make()
                                            ->title('Error de Traducción')
                                            ->danger()
                                            ->body('Debe escribir primero la descripción en español')
                                            ->send();
                                        return;
                                    }
                                    
                                    try {
                                        $translationService = app(TranslationService::class);
                                        
                                        if (!$translationService->isAvailable()) {
                                            Notification::make()
                                                ->title('Servicio de Traducción No Disponible')
                                                ->warning()
                                                ->body('El servicio de traducción LibreTranslate no está disponible en este momento.')
                                                ->send();
                                            return;
                                        }
                                        
                                        $translatedDescription = $translationService->translateToEnglish($description, 'html');
                                        
                                        if ($translatedDescription) {
                                            $set('description_en', $translatedDescription);
                                            
                                            Notification::make()
                                                ->title('Traducción Completada')
                                                ->success()
                                                ->body('La descripción ha sido traducida al inglés automáticamente. Puede revisar y editar la traducción.')
                                                ->send();
                                        } else {
                                            Notification::make()
                                                ->title('Error de Traducción')
                                                ->danger()
                                                ->body('No se pudo traducir la descripción. Intente más tarde.')
                                                ->send();
                                        }
                                    } catch (\Exception $e) {
                                        Log::error('Error en traducción automática: ' . $e->getMessage());
                                        
                                        Notification::make()
                                            ->title('Error de Traducción')
                                            ->danger()
                                            ->body('Ocurrió un error durante la traducción: ' . $e->getMessage())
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
                            ->helperText('Esta traducción se genera automáticamente, pero puede editarla manualmente')
                            ->columnSpanFull(),
                    ])
                    ->columns(1),

                // Campo estado (hidden, se manejará con acciones)
                Forms\Components\Hidden::make('status')
                    ->default('borrador'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('main_image_preview')
                    ->label('Imagen')
                    ->getStateUsing(fn (\App\Models\Route $record) => $record->mainImage()?->preview_url)
                    ->circular()
                    ->size(60),
                    
                Tables\Columns\TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('difficulty')
                    ->label('Dificultad')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'facil' => 'success',
                        'moderada' => 'warning',
                        'dificil' => 'danger',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'facil' => 'Fácil',
                        'moderada' => 'Moderada',
                        'dificil' => 'Difícil',
                        default => ucfirst($state),
                    }),

                Tables\Columns\TextColumn::make('distance_km')
                    ->label('Distancia')
                    ->suffix(' km')
                    ->numeric(decimalPlaces: 1)
                    ->sortable(),

                Tables\Columns\TextColumn::make('duration_minutes')
                    ->label('Duración')
                    ->suffix(' min')
                    ->numeric(decimalPlaces: 0)
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'borrador' => 'gray',
                        'pendiente' => 'warning',
                        'publicado' => 'success',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'borrador' => 'Borrador',
                        'pendiente' => 'En Revisión',
                        'publicado' => 'Publicado',
                        default => ucfirst($state),
                    }),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Creador')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Actualizado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'borrador' => 'Borrador',
                        'pendiente' => 'En Revisión',
                        'publicado' => 'Publicado',
                    ]),

                Tables\Filters\SelectFilter::make('difficulty')
                    ->label('Dificultad')
                    ->options([
                        'facil' => 'Fácil',
                        'moderada' => 'Moderada',
                        'dificil' => 'Difícil',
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
            'index' => Pages\ListRoutes::route('/'),
            'create' => Pages\CreateRoute::route('/create'),
            'edit' => Pages\EditRoute::route('/{record}/edit'),
        ];
    }
}
