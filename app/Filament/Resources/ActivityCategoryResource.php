<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\ActivityCategoryResource\Pages;
use App\Models\ActivityCategory;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ActivityCategoryResource extends Resource
{
    protected static ?string $model = ActivityCategory::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationGroup = 'Contenido';

    protected static ?string $navigationLabel = 'Categorías de Actividades';

    protected static ?string $modelLabel = 'Categoría de Actividad';

    protected static ?string $pluralModelLabel = 'Categorías de Actividades';

    protected static ?int $navigationSort = 4;

    /**
     * Ocultar del menú de navegación - no es necesario mostrarlo
     */
    protected static bool $shouldRegisterNavigation = false;

    /**
     * Las categorías son de solo consulta
     * No se pueden crear, editar ni eliminar desde el CMS
     */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // Vista de solo lectura
                Forms\Components\Section::make('Información de la Categoría')
                    ->description('Categorías predeterminadas (solo lectura)')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nombre (Español)')
                            ->disabled()
                            ->columnSpan(1),

                        Forms\Components\TextInput::make('name_en')
                            ->label('Nombre (Inglés)')
                            ->disabled()
                            ->columnSpan(1),

                        Forms\Components\TextInput::make('slug')
                            ->label('Slug')
                            ->disabled()
                            ->columnSpan(1),

                        Forms\Components\TextInput::make('order')
                            ->label('Orden')
                            ->disabled()
                            ->columnSpan(1),

                        Forms\Components\Placeholder::make('activities_count')
                            ->label('Actividades en esta categoría')
                            ->content(fn (?ActivityCategory $record): string => 
                                $record ? $record->activitiesCount() . ' actividades' : '0 actividades'
                            )
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('order')
                    ->label('Orden')
                    ->sortable()
                    ->badge()
                    ->color('info')
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (ActivityCategory $record): string => $record->name_en),

                Tables\Columns\TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable()
                    ->sortable()
                    ->color('gray')
                    ->icon('heroicon-m-link'),

                Tables\Columns\TextColumn::make('activities_count')
                    ->label('Actividades')
                    ->counts('activities')
                    ->badge()
                    ->color('success')
                    ->sortable()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('published_activities_count')
                    ->label('Publicadas')
                    ->getStateUsing(fn (ActivityCategory $record): int => $record->publishedActivitiesCount())
                    ->badge()
                    ->color('primary')
                    ->alignCenter(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([
                // Sin acciones masivas
            ])
            ->defaultSort('order', 'asc')
            ->emptyStateHeading('No hay categorías disponibles')
            ->emptyStateDescription('Las categorías son cargadas automáticamente desde las migraciones.')
            ->emptyStateIcon('heroicon-o-tag');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListActivityCategories::route('/'),
            'view' => Pages\ViewActivityCategory::route('/{record}'),
        ];
    }
}
