<?php

declare(strict_types=1);

namespace App\Filament\Resources\FaqResource\Pages;

use App\Filament\Resources\FaqResource;
use App\Models\Faq;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\DB;

class ManageFaqOrder extends Page
{
    protected static string $resource = FaqResource::class;

    protected static string $view = 'filament.resources.faq-resource.pages.manage-faq-order';
    
    protected static ?string $title = 'Ordenar Preguntas Frecuentes';
    
    protected static ?string $navigationLabel = 'Ordenar FAQs';
    
    public array $orderedFaqs = [];

    public function mount(): void
    {
        // Cargar FAQs publicadas agrupadas por categoría
        $this->orderedFaqs = $this->getFaqsGroupedByCategory();
    }

    /**
     * Obtener FAQs publicadas agrupadas por categoría con su orden actual
     */
    protected function getFaqsGroupedByCategory(): array
    {
        $faqs = Faq::published()
            ->ordered()
            ->get(['id', 'question', 'category', 'category_order', 'question_order'])
            ->groupBy('category');

        $grouped = [];
        foreach ($faqs as $category => $items) {
            $grouped[] = [
                'category' => $category,
                'category_order' => $items->first()->category_order,
                'questions' => $items->map(function ($faq) {
                    return [
                        'id' => $faq->id,
                        'question' => $faq->question,
                        'question_order' => $faq->question_order,
                    ];
                })->toArray(),
            ];
        }

        // Ordenar categorías por category_order
        usort($grouped, fn ($a, $b) => $a['category_order'] <=> $b['category_order']);

        return $grouped;
    }

    /**
     * Guardar el nuevo orden de categorías y preguntas
     */
    public function saveOrder()
    {
        try {
            DB::beginTransaction();

            foreach ($this->orderedFaqs as $categoryIndex => $categoryData) {
                $categoryName = $categoryData['category'];
                $categoryOrder = $categoryIndex + 1;

                // Actualizar category_order de todas las FAQs de esta categoría
                Faq::where('category', $categoryName)
                    ->update(['category_order' => $categoryOrder]);

                // Actualizar question_order de cada FAQ
                foreach ($categoryData['questions'] as $questionIndex => $questionData) {
                    Faq::where('id', $questionData['id'])
                        ->update(['question_order' => $questionIndex + 1]);
                }
            }

            DB::commit();

            Notification::make()
                ->title('Orden guardado exitosamente')
                ->success()
                ->body('El orden de las categorías y preguntas ha sido actualizado.')
                ->send();
            
            // Redirigir al listado de FAQs
            return redirect()->to(FaqResource::getUrl('index'));

        } catch (\Exception $e) {
            DB::rollBack();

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
