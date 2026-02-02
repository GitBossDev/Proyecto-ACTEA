<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\FaqResource\Pages;
use App\Filament\Resources\FaqResource\RelationManagers;
use App\Models\Faq;
use App\Services\TranslationService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;

class FaqResource extends Resource
{
    protected static ?string $model = Faq::class;

    protected static ?string $navigationIcon = 'heroicon-o-question-mark-circle';
    
    protected static ?string $navigationLabel = 'Preguntas Frecuentes';
    
    protected static ?string $modelLabel = 'Pregunta Frecuente';
    
    protected static ?string $pluralModelLabel = 'Preguntas Frecuentes';
    
    protected static ?string $navigationGroup = 'Contenido';
    
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // Sección principal: Pregunta y Respuesta
                Forms\Components\Section::make('Contenido de la Pregunta Frecuente')
                    ->description('Ingrese la pregunta y su respuesta detallada')
                    ->schema([
                        Forms\Components\TextInput::make('question')
                            ->label('Pregunta')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull()
                            ->placeholder('Ej: ¿Cómo puedo registrarme en la plataforma?'),
                        
                        Forms\Components\RichEditor::make('answer')
                            ->label('Respuesta')
                            ->required()
                            ->columnSpanFull()
                            ->toolbarButtons([
                                'bold',
                                'italic',
                                'underline',
                                'link',
                                'bulletList',
                                'orderedList',
                            ])
                            ->placeholder('Escriba aquí la respuesta detallada con formato HTML'),
                    ])
                    ->columns(1),
                
                // Sección de categorización
                Forms\Components\Section::make('Categorización y Estado')
                    ->description('Defina la categoría y el estado de publicación')
                    ->schema([
                        Forms\Components\Select::make('category')
                            ->label('Categoría')
                            ->options(function () {
                                $categories = Faq::getCategories();
                                return array_combine($categories, $categories);
                            })
                            ->searchable()
                            ->required()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('category')
                                    ->label('Nueva Categoría')
                                    ->required()
                                    ->maxLength(100)
                                    ->placeholder('Ej: Registro, Pagos, Soporte'),
                            ])
                            ->createOptionUsing(function ($data) {
                                // Retorna la categoría ingresada para asignarla al campo
                                return $data['category'];
                            })
                            ->placeholder('Seleccione o cree una categoría'),
                        
                        Forms\Components\Radio::make('status')
                            ->label('Estado de Publicación')
                            ->options(function () {
                                $options = [
                                    'borrador' => 'Borrador',
                                ];
                                
                                if (!Auth::user()?->isAdmin()) {
                                    $options['pendiente'] = 'Proponer para Aprobación';
                                } else {
                                    $options['pendiente'] = 'Pendiente de Aprobación';
                                    $options['publicado'] = 'Publicado';
                                }
                                
                                return $options;
                            })
                            ->descriptions([
                                'borrador' => 'Solo visible para el autor',
                                'pendiente' => 'Solicitar aprobación del administrador',
                                'publicado' => 'Visible públicamente (solo admin)',
                            ])
                            ->default('borrador')
                            ->required()
                            ->inline()
                            ->inlineLabel(false),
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

                                    $question = $get('question');
                                    $answer = $get('answer');
                                    $category = $get('category');

                                    if (!$question || !$answer || !$category) {
                                        Notification::make()
                                            ->warning()
                                            ->title('Campos incompletos')
                                            ->body('Debes completar la pregunta, respuesta y categoría antes de traducir')
                                            ->send();
                                        return;
                                    }

                                    // Traducir pregunta, respuesta y categoría
                                    $translations = $translationService->translateMultiple(
                                        [
                                            'question' => $question,
                                            'answer' => $answer,
                                            'category' => $category,
                                        ],
                                        [
                                            'question' => 'text',
                                            'answer' => 'html',
                                            'category' => 'text',
                                        ]
                                    );

                                    if ($translations['question'] && $translations['answer'] && $translations['category']) {
                                        $set('question_en', $translations['question']);
                                        $set('answer_en', $translations['answer']);
                                        $set('category_en', $translations['category']);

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

                        Forms\Components\TextInput::make('question_en')
                            ->label('Pregunta en Inglés')
                            ->maxLength(255)
                            ->helperText('Revisa y corrige la traducción automática si es necesario')
                            ->columnSpanFull(),

                        Forms\Components\RichEditor::make('answer_en')
                            ->label('Respuesta en Inglés')
                            ->toolbarButtons([
                                'bold',
                                'italic',
                                'underline',
                                'link',
                                'bulletList',
                                'orderedList',
                            ])
                            ->helperText('Revisa y corrige la traducción automática si es necesario')
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('category_en')
                            ->label('Categoría en Inglés')
                            ->maxLength(100)
                            ->helperText('Revisa y corrige la traducción automática si es necesario'),
                    ])
                    ->columns(1)
                    ->collapsed(),
                
                // Campo oculto para user_id
                Forms\Components\Hidden::make('user_id')
                    ->default(fn () => Auth::id())
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('question')
                    ->label('Pregunta')
                    ->searchable()
                    ->sortable()
                    ->limit(50)
                    ->tooltip(fn ($record) => $record->question),
                
                Tables\Columns\TextColumn::make('category')
                    ->label('Categoría')
                    ->searchable()
                    ->sortable()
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
                        'heroicon-o-pencil' => 'borrador',
                        'heroicon-o-clock' => 'pendiente',
                        'heroicon-o-check-circle' => 'publicado',
                    ]),
                
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Autor')
                    ->sortable()
                    ->toggleable(),
                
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
            ->defaultSort('category_order')
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->label('Categoría')
                    ->options(function () {
                        $categories = Faq::getCategories();
                        return array_combine($categories, $categories);
                    })
                    ->placeholder('Todas las categorías'),
                
                Tables\Filters\SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'borrador' => 'Borrador',
                        'pendiente' => 'Pendiente',
                        'publicado' => 'Publicado',
                    ])
                    ->placeholder('Todos los estados'),
                
                Tables\Filters\TrashedFilter::make()
                    ->label('Eliminadas'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('Ver'),
                Tables\Actions\EditAction::make()
                    ->label('Editar'),
                Tables\Actions\DeleteAction::make()
                    ->label('Eliminar'),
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
            'index' => Pages\ListFaqs::route('/'),
            'create' => Pages\CreateFaq::route('/create'),
            'edit' => Pages\EditFaq::route('/{record}/edit'),
            'order' => Pages\ManageFaqOrder::route('/order'),
        ];
    }
    
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
