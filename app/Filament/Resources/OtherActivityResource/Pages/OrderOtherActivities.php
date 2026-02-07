<?php

declare(strict_types=1);

namespace App\Filament\Resources\OtherActivityResource\Pages;

use App\Filament\Resources\OtherActivityResource;
use App\Models\ActivityCategory;
use App\Models\OtherActivity;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\DB;

class OrderOtherActivities extends Page
{
    protected static string $resource = OtherActivityResource::class;

    protected static string $view = 'filament.resources.other-activity-resource.pages.order-other-activities';
    
    protected static ?string $title = 'Ordenar Categorías y Actividades';
    
    protected static ?string $navigationLabel = 'Ordenar Actividades';
    
    public array $orderedCategories = [];

    public function mount(): void
    {
        // Cargar categorías publicadas con sus actividades
        $this->orderedCategories = $this->getCategoriesWithActivities();
    }

    /**
     * Obtener categorías publicadas con sus actividades
     */
    protected function getCategoriesWithActivities(): array
    {
        $categories = ActivityCategory::published()
            ->ordered()
            ->with(['publishedActivities' => function ($query) {
                $query->orderBy('order')->orderBy('name');
            }])
            ->get();

        return $categories->map(function ($category) {
            return [
                'id' => $category->id,
                'name' => $category->name,
                'order' => $category->order,
                'activities' => $category->publishedActivities->map(function ($activity) {
                    return [
                        'id' => $activity->id,
                        'name' => $activity->name,
                        'order' => $activity->order,
                    ];
                })->toArray(),
            ];
        })->toArray();
    }

    /**
     * Guardar el nuevo orden de categorías y actividades
     */
    public function saveOrder()
    {
        try {
            DB::beginTransaction();

            // Actualizar orden de categorías
            foreach ($this->orderedCategories as $categoryIndex => $categoryData) {
                $categoryId = $categoryData['id'];
                $categoryOrder = $categoryIndex + 1;

                ActivityCategory::where('id', $categoryId)
                    ->update(['order' => $categoryOrder]);

                // Actualizar orden de actividades dentro de esta categoría
                if (isset($categoryData['activities']) && is_array($categoryData['activities'])) {
                    foreach ($categoryData['activities'] as $activityIndex => $activityData) {
                        $activityId = $activityData['id'];
                        $activityOrder = $activityIndex + 1;

                        OtherActivity::where('id', $activityId)
                            ->update(['order' => $activityOrder]);
                    }
                }
            }

            DB::commit();

            Notification::make()
                ->title('Orden guardado exitosamente')
                ->success()
                ->body('El orden de las categorías y actividades ha sido actualizado.')
                ->send();
            
            // Recargar datos
            $this->orderedCategories = $this->getCategoriesWithActivities();

        } catch (\Exception $e) {
            DB::rollBack();

            \Log::error('Error al guardar orden de actividades', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            Notification::make()
                ->title('Error al guardar el orden')
                ->danger()
                ->body('Ocurrió un error al intentar guardar el orden: ' . $e->getMessage())
                ->send();
        }
    }

    /**
     * Acción en el header para guardar
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('Guardar Orden')
                ->icon('heroicon-o-check')
                ->color('success')
                ->action('saveOrder'),
        ];
    }
}
