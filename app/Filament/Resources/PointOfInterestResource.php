<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\PointOfInterestResource\Pages;
use App\Models\PointOfInterest;
use App\Models\Route;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;

class PointOfInterestResource extends Resource
{
    protected static ?string $model = PointOfInterest::class;

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';
    
    protected static ?string $navigationLabel = 'Puntos de Interés';
    
    protected static ?string $modelLabel = 'Punto de Interés';
    
    protected static ?string $pluralModelLabel = 'Puntos de Interés';
    
    protected static ?string $navigationGroup = 'Contenido';
    
    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // Información básica
                Forms\Components\Section::make('Información Básica')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre del Punto de Interés')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, Forms\Set $set) => $set('slug', \Illuminate\Support\Str::slug($state)))
                            ->helperText('Nombre del punto de interés (solo en español)'),
                        
                        Forms\Components\TextInput::make('slug')
                            ->label('Slug (URL)')
                            ->disabled()
                            ->dehydrated()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->helperText('Se genera automáticamente del nombre'),
                    ])
                    ->columns(2),

                // Descripción
                Forms\Components\Section::make('Descripción')
                    ->schema([
                        Forms\Components\Textarea::make('description')
                            ->label('Descripción (Español)')
                            ->required()
                            ->rows(4)
                            ->maxLength(1000)
                            ->helperText('Descripción breve del punto de interés'),
                    ]),

                // Ubicación con mapa Leaflet
                Forms\Components\Section::make('Ubicación')
                    ->schema([
                        Forms\Components\ViewField::make('map')
                            ->label('Seleccionar Ubicación en el Mapa')
                            ->view('filament.forms.components.leaflet-map')
                            ->afterStateHydrated(function (Forms\Components\ViewField $component, $state, $record) {
                                $component->state([
                                    'latitude' => $record?->latitude ?? 43.03695622,
                                    'longitude' => $record?->longitude ?? -4.37384605,
                                ]);
                            })
                            ->reactive()
                            ->columnSpanFull(),
                        
                        Forms\Components\TextInput::make('latitude')
                            ->label('Latitud')
                            ->numeric()
                            ->required()
                            ->step(0.00000001)
                            ->minValue(-90)
                            ->maxValue(90)
                            ->helperText('Se autocompletará al seleccionar en el mapa'),
                        
                        Forms\Components\TextInput::make('longitude')
                            ->label('Longitud')
                            ->numeric()
                            ->required()
                            ->step(0.00000001)
                            ->minValue(-180)
                            ->maxValue(180)
                            ->helperText('Se autocompletará al seleccionar en el mapa'),
                    ])
                    ->columns(2),

                // Recursos Multimedia
                Forms\Components\Section::make('Recursos Multimedia')
                    ->schema([
                        // Imagen (requerida)
                        Forms\Components\Placeholder::make('image_preview')
                            ->label('Imagen Actual')
                            ->content(function ($record) {
                                if (!$record || !$record->mainImage()) {
                                    return 'No hay imagen';
                                }
                                
                                $image = $record->mainImage();
                                $imageUrl = \Illuminate\Support\Facades\Storage::disk('minio')->url($image->path);
                                $filename = $image->filename;
                                $title = $image->pivot->title ?? 'Sin título';
                                $filesize = round($image->size / 1024, 2) . ' KB';
                                
                                return new \Illuminate\Support\HtmlString(
                                    '<div class="space-y-2">
                                        <div class="relative w-full h-48 rounded-lg overflow-hidden bg-gray-100">
                                            <img src="' . $imageUrl . '" alt="' . htmlspecialchars($title) . '" class="w-full h-full object-cover">
                                        </div>
                                        <div class="flex items-center gap-2 text-sm text-gray-600">
                                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M4 3a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V5a2 2 0 00-2-2H4zm12 12H4l4-8 3 6 2-4 3 6z" clip-rule="evenodd"/>
                                            </svg>
                                            <span>' . htmlspecialchars($title) . ' (' . $filesize . ')</span>
                                        </div>
                                    </div>'
                                );
                            })
                            ->visible(fn (string $operation, $record) => $operation === 'edit' && $record?->mainImage())
                            ->columnSpanFull(),
                        
                        Forms\Components\TextInput::make('image_title')
                            ->label('Título de la Imagen')
                            ->maxLength(255)
                            ->helperText('Nombre o título descriptivo para la imagen'),
                        
                        Forms\Components\FileUpload::make('image_file')
                            ->label(fn (string $operation) => $operation === 'edit' ? 'Cambiar Imagen' : 'Imagen Principal')
                            ->image()
                            ->imageEditor()
                            ->imageEditorAspectRatios(['16:9', '4:3', '1:1'])
                            ->maxSize(5120)
                            ->disk('minio-temp')
                            ->directory('images')
                            ->visibility('public')
                            ->preserveFilenames(false)
                            ->required(fn (string $operation) => $operation === 'create')
                            ->helperText('Imagen principal del punto de interés. Máximo 5MB.')
                            ->dehydrated(false)
                            ->live(),
                        
                        // Audio (opcional)
                        Forms\Components\Placeholder::make('audio_preview')
                            ->label('Audio Actual')
                            ->content(function ($record) {
                                if (!$record || !$record->audioFile()) {
                                    return 'No hay audio';
                                }
                                
                                $audio = $record->audioFile();
                                $audioUrl = \Illuminate\Support\Facades\Storage::disk('minio')->url($audio->path);
                                $filename = $audio->filename;
                                $title = $audio->pivot->title ?? 'Sin título';
                                $filesize = round($audio->size / 1024, 2) . ' KB';
                                
                                return new \Illuminate\Support\HtmlString(
                                    '<div class="space-y-2">
                                        <div class="flex items-start gap-3 p-4 bg-gray-50 rounded-lg">
                                            <svg class="w-10 h-10 text-purple-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M18 3a1 1 0 00-1.196-.98l-10 2A1 1 0 006 5v9.114A4.369 4.369 0 005 14c-1.657 0-3 .895-3 2s1.343 2 3 2 3-.895 3-2V7.82l8-1.6v5.894A4.37 4.37 0 0015 12c-1.657 0-3 .895-3 2s1.343 2 3 2 3-.895 3-2V3z"/>
                                            </svg>
                                            <div class="flex-1">
                                                <p class="font-medium text-gray-900">' . htmlspecialchars($title) . '</p>
                                                <p class="text-xs text-gray-500">' . $filesize . '</p>
                                                <audio controls class="w-full mt-2">
                                                    <source src="' . $audioUrl . '" type="audio/mpeg">
                                                    Tu navegador no soporta el elemento de audio.
                                                </audio>
                                            </div>
                                        </div>
                                    </div>'
                                );
                            })
                            ->visible(fn (string $operation, $record) => $operation === 'edit' && $record?->audioFile())
                            ->columnSpanFull(),
                        
                        Forms\Components\TextInput::make('audio_title')
                            ->label('Título del Audio (Opcional)')
                            ->maxLength(255)
                            ->helperText('Nombre o título descriptivo para el audio'),
                        
                        Forms\Components\FileUpload::make('audio_file')
                            ->label(fn (string $operation) => $operation === 'edit' ? 'Cambiar Audio (Opcional)' : 'Archivo de Audio (Opcional)')
                            ->acceptedFileTypes(['audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/ogg', 'audio/aac', 'audio/m4a'])
                            ->maxSize(20480)
                            ->disk('minio-temp')
                            ->directory('audios')
                            ->visibility('public')
                            ->preserveFilenames(false)
                            ->helperText('Audio descriptivo del punto. Formatos: MP3, WAV, OGG, AAC, M4A. Máximo 20MB.')
                            ->dehydrated(false)
                            ->live(),
                        
                        // Video YouTube (opcional)
                        Forms\Components\TextInput::make('youtube_url')
                            ->label('URL de Video de YouTube (Opcional)')
                            ->url()
                            ->prefix('https://')
                            ->placeholder('www.youtube.com/watch?v=...')
                            ->maxLength(255)
                            ->helperText('Enlace al video de YouTube del punto de interés')
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                // Validar y normalizar URL de YouTube
                                if ($state && preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]+)/', $state, $matches)) {
                                    $videoId = $matches[1];
                                    $set('youtube_url', 'https://www.youtube.com/watch?v=' . $videoId);
                                }
                            }),
                        
                        Forms\Components\Placeholder::make('youtube_preview')
                            ->label('Vista Previa del Video')
                            ->content(function ($get) {
                                $url = $get('youtube_url');
                                if (!$url) {
                                    return 'No hay video';
                                }
                                
                                // Extraer ID del video
                                if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]+)/', $url, $matches)) {
                                    $videoId = $matches[1];
                                    $embedUrl = 'https://www.youtube.com/embed/' . $videoId;
                                    
                                    return new \Illuminate\Support\HtmlString(
                                        '<div class="relative w-full" style="padding-bottom: 56.25%;">
                                            <iframe 
                                                src="' . $embedUrl . '" 
                                                class="absolute top-0 left-0 w-full h-full rounded-lg"
                                                frameborder="0" 
                                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                                                allowfullscreen>
                                            </iframe>
                                        </div>'
                                    );
                                }
                                
                                return 'URL de YouTube inválida';
                            })
                            ->visible(fn ($get) => !empty($get('youtube_url')))
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                // Rutas asociadas
                Forms\Components\Section::make('Rutas Asociadas')
                    ->schema([
                        Forms\Components\CheckboxList::make('routes')
                            ->label('Seleccionar Rutas')
                            ->relationship('routes', 'name')
                            ->options(function () {
                                return Route::whereIn('status', ['pendiente', 'publicado'])
                                    ->pluck('name', 'id');
                            })
                            ->columns(2)
                            ->helperText('Selecciona las rutas en las que aparece este punto de interés'),
                    ])
                    ->visible(fn () => Route::whereIn('status', ['pendiente', 'publicado'])->exists())
                    ->collapsed(),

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
                                        \Filament\Notifications\Notification::make()
                                            ->title('Error de Traducción')
                                            ->danger()
                                            ->body('Debe escribir primero la descripción en español')
                                            ->send();
                                        return;
                                    }
                                    
                                    try {
                                        $translationService = app(\App\Services\TranslationService::class);
                                        
                                        if (!$translationService->isAvailable()) {
                                            \Filament\Notifications\Notification::make()
                                                ->title('Servicio de Traducción No Disponible')
                                                ->warning()
                                                ->body('El servicio de traducción LibreTranslate no está disponible en este momento.')
                                                ->send();
                                            return;
                                        }
                                        
                                        $translatedDescription = $translationService->translateToEnglish($description, 'text');
                                        
                                        if ($translatedDescription) {
                                            $set('description_en', $translatedDescription);
                                            
                                            \Filament\Notifications\Notification::make()
                                                ->title('Traducción Completada')
                                                ->success()
                                                ->body('La descripción ha sido traducida al inglés automáticamente. Puede revisar y editar la traducción.')
                                                ->send();
                                        } else {
                                            \Filament\Notifications\Notification::make()
                                                ->title('Error de Traducción')
                                                ->danger()
                                                ->body('No se pudo traducir la descripción. Intente más tarde.')
                                                ->send();
                                        }
                                    } catch (\Exception $e) {
                                        \Illuminate\Support\Facades\Log::error('Error en traducción automática: ' . $e->getMessage());
                                        
                                        \Filament\Notifications\Notification::make()
                                            ->title('Error de Traducción')
                                            ->danger()
                                            ->body('Ocurrió un error durante la traducción: ' . $e->getMessage())
                                            ->send();
                                    }
                                })
                                ->visible(fn (Forms\Get $get): bool => filled($get('description'))),
                        ]),
                        
                        Forms\Components\Textarea::make('description_en')
                            ->label('Descripción en Inglés')
                            ->rows(4)
                            ->maxLength(1000)
                            ->helperText('Esta traducción se genera automáticamente, pero puede editarla manualmente')
                            ->columnSpanFull(),
                    ])
                    ->columns(1),

                // Status (oculto, se maneja con los botones)
                Forms\Components\Hidden::make('status')
                    ->default('borrador'),
                
                Forms\Components\Hidden::make('user_id')
                    ->default(Auth::id()),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->label('Imagen')
                    ->getStateUsing(function (PointOfInterest $record) {
                        $image = $record->mainImage();
                        if (!$image) {
                            return null;
                        }
                        // Usar preview_path si existe, sino path normal
                        return $image->preview_path ?? $image->path;
                    })
                    ->disk('minio')
                    ->square()
                    ->defaultImageUrl(url('/images/placeholder.png')),
                
                Tables\Columns\TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable()
                    ->description(fn (PointOfInterest $record): string => \Illuminate\Support\Str::limit($record->description, 50)),
                
                Tables\Columns\TextColumn::make('routes_count')
                    ->label('Rutas')
                    ->counts('routes')
                    ->badge()
                    ->color('info'),
                
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Estado')
                    ->colors([
                        'secondary' => 'borrador',
                        'warning' => 'pendiente',
                        'success' => 'publicado',
                    ])
                    ->icons([
                        'heroicon-o-document' => 'borrador',
                        'heroicon-o-clock' => 'pendiente',
                        'heroicon-o-check-circle' => 'publicado',
                    ]),
                
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Creado por')
                    ->toggleable(isToggledHiddenByDefault: true),
                
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(),
            ])
            ->defaultSort('order', 'asc')
            ->reorderable('order')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'borrador' => 'Borrador',
                        'pendiente' => 'Pendiente',
                        'publicado' => 'Publicado',
                    ]),
                
                Tables\Filters\Filter::make('with_audio')
                    ->label('Con Audio')
                    ->query(fn (Builder $query): Builder => $query->whereHas('resources', function ($q) {
                        $q->where('point_of_interest_resource.type', 'audio');
                    })),
                
                Tables\Filters\Filter::make('with_video')
                    ->label('Con Video')
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('youtube_url')),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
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
            'index' => Pages\ListPointOfInterests::route('/'),
            'create' => Pages\CreatePointOfInterest::route('/create'),
            'edit' => Pages\EditPointOfInterest::route('/{record}/edit'),
        ];
    }
    
    /**
     * Verificar si se puede crear un punto de interés
     * Solo se permite si existen rutas aprobadas o pendientes
     */
    public static function canCreate(): bool
    {
        return Route::whereIn('status', ['pendiente', 'publicado'])->exists();
    }
    
    /**
     * Obtener mensaje cuando no se puede crear
     */
    public static function getNavigationBadge(): ?string
    {
        if (!static::canCreate()) {
            return '!';
        }
        
        return null;
    }
    
    /**
     * Color del badge
     */
    public static function getNavigationBadgeColor(): ?string
    {
        if (!static::canCreate()) {
            return 'warning';
        }
        
        return null;
    }
}
