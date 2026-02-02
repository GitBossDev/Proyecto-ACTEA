<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Instrucciones --}}
        <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4">
            <div class="flex items-start gap-3">
                <x-heroicon-o-information-circle class="w-5 h-5 text-blue-500 flex-shrink-0 mt-0.5" />
                <div class="text-sm text-blue-700 dark:text-blue-300">
                    <p class="font-semibold mb-1">Instrucciones de ordenamiento:</p>
                    <ul class="list-disc list-inside space-y-1">
                        <li>Arrastra las <strong>categorías</strong> para cambiar su orden de aparición</li>
                        <li>Usa las <strong>flechas ↑↓</strong> para reordenar preguntas dentro de cada categoría</li>
                        <li>Solo se muestran las preguntas con estado <strong>"Publicado"</strong></li>
                        <li>Haz clic en <strong>"Guardar Orden"</strong> al terminar para aplicar los cambios</li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- Contenedor de categorías ordenables --}}
        <div id="categories-container" class="space-y-4">
            @forelse ($orderedFaqs as $categoryIndex => $categoryData)
                <div class="category-item bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700"
                     data-category-index="{{ $categoryIndex }}">
                    
                    {{-- Header de categoría (draggable) --}}
                    <div class="category-handle flex items-center gap-3 p-4 bg-gray-50 dark:bg-gray-900 border-b border-gray-200 dark:border-gray-700 rounded-t-lg cursor-move">
                        <x-heroicon-o-bars-3 class="w-5 h-5 text-gray-400" />
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                            {{ $categoryData['category'] }}
                        </h3>
                        <span class="ml-auto text-xs text-gray-500 dark:text-gray-400">
                            {{ count($categoryData['questions']) }} pregunta(s)
                        </span>
                    </div>

                    {{-- Lista de preguntas ordenables con flechas --}}
                    <div class="questions-container p-4 space-y-2"
                         data-category="{{ $categoryData['category'] }}"
                         data-category-index="{{ $categoryIndex }}">
                        @foreach ($categoryData['questions'] as $questionIndex => $questionData)
                            <div class="question-item flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-900 rounded-lg border border-gray-200 dark:border-gray-700"
                                 data-question-id="{{ $questionData['id'] }}"
                                 data-question-index="{{ $questionIndex }}">
                                
                                {{-- Botones de ordenamiento --}}
                                <div class="flex flex-col gap-1">
                                    <button type="button"
                                            class="move-up-btn p-1 text-gray-400 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded transition disabled:opacity-30 disabled:cursor-not-allowed"
                                            {{ $questionIndex === 0 ? 'disabled' : '' }}
                                            title="Mover arriba">
                                        <x-heroicon-o-chevron-up class="w-4 h-4" />
                                    </button>
                                    <button type="button"
                                            class="move-down-btn p-1 text-gray-400 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded transition disabled:opacity-30 disabled:cursor-not-allowed"
                                            {{ $questionIndex === count($categoryData['questions']) - 1 ? 'disabled' : '' }}
                                            title="Mover abajo">
                                        <x-heroicon-o-chevron-down class="w-4 h-4" />
                                    </button>
                                </div>
                                
                                <span class="flex-1 text-sm text-gray-700 dark:text-gray-300">
                                    {{ $questionData['question'] }}
                                </span>
                                <span class="text-xs text-gray-400 dark:text-gray-500 font-mono">
                                    #{{ $questionIndex + 1 }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="bg-gray-50 dark:bg-gray-900 rounded-lg p-8 text-center">
                    <x-heroicon-o-question-mark-circle class="w-12 h-12 text-gray-400 mx-auto mb-3" />
                    <p class="text-gray-600 dark:text-gray-400">
                        No hay preguntas frecuentes publicadas para ordenar.
                    </p>
                    <p class="text-sm text-gray-500 dark:text-gray-500 mt-1">
                        Publica algunas preguntas primero para poder ordenarlas aquí.
                    </p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Script para drag-and-drop de categorías y flechas para preguntas --}}
    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Sortable solo para categorías
            const categoriesContainer = document.getElementById('categories-container');
            
            if (categoriesContainer) {
                new Sortable(categoriesContainer, {
                    animation: 150,
                    handle: '.category-handle',
                    draggable: '.category-item',
                    ghostClass: 'bg-blue-100',
                    onEnd: function(evt) {
                        updateFullOrder();
                    }
                });
            }

            // Event listeners para botones de flechas
            document.addEventListener('click', function(e) {
                const moveUpBtn = e.target.closest('.move-up-btn');
                const moveDownBtn = e.target.closest('.move-down-btn');
                
                if (moveUpBtn && !moveUpBtn.disabled) {
                    moveQuestion(moveUpBtn.closest('.question-item'), 'up');
                } else if (moveDownBtn && !moveDownBtn.disabled) {
                    moveQuestion(moveDownBtn.closest('.question-item'), 'down');
                }
            });

            /**
             * Mover pregunta arriba o abajo
             */
            function moveQuestion(questionElement, direction) {
                const container = questionElement.parentElement;
                
                if (direction === 'up') {
                    const previous = questionElement.previousElementSibling;
                    if (previous) {
                        container.insertBefore(questionElement, previous);
                    }
                } else if (direction === 'down') {
                    const next = questionElement.nextElementSibling;
                    if (next) {
                        container.insertBefore(next, questionElement);
                    }
                }
                
                // Actualizar estado después de mover
                updateButtonStates(container);
                updateFullOrder();
            }

            /**
             * Actualizar estados de botones (habilitar/deshabilitar)
             */
            function updateButtonStates(container) {
                const questions = container.querySelectorAll('.question-item');
                
                questions.forEach((question, index) => {
                    const upBtn = question.querySelector('.move-up-btn');
                    const downBtn = question.querySelector('.move-down-btn');
                    const numberSpan = question.querySelector('.text-xs.font-mono');
                    
                    // Actualizar número
                    if (numberSpan) {
                        numberSpan.textContent = '#' + (index + 1);
                    }
                    
                    // Deshabilitar botón arriba si es el primero
                    if (upBtn) {
                        upBtn.disabled = (index === 0);
                    }
                    
                    // Deshabilitar botón abajo si es el último
                    if (downBtn) {
                        downBtn.disabled = (index === questions.length - 1);
                    }
                });
            }

            /**
             * Actualizar orden completo leyendo desde el DOM
             */
            function updateFullOrder() {
                const categories = [];
                
                document.querySelectorAll('.category-item').forEach((categoryElement, categoryIndex) => {
                    const categoryName = categoryElement.querySelector('.category-handle h3').textContent.trim();
                    const questions = [];
                    const container = categoryElement.querySelector('.questions-container');
                    
                    container.querySelectorAll('.question-item').forEach((questionElement, questionIndex) => {
                        const questionId = parseInt(questionElement.dataset.questionId);
                        const questionText = questionElement.querySelector('span.flex-1').textContent.trim();
                        
                        questions.push({
                            id: questionId,
                            question: questionText,
                            question_order: questionIndex + 1
                        });
                    });

                    categories.push({
                        category: categoryName,
                        category_order: categoryIndex + 1,
                        questions: questions
                    });
                    
                    // Actualizar estados de botones
                    updateButtonStates(container);
                });

                // Actualizar propiedad de Livewire con el orden completo
                @this.set('orderedFaqs', categories);
            }
            
            // Inicializar estados de botones al cargar
            document.querySelectorAll('.questions-container').forEach(container => {
                updateButtonStates(container);
            });
        });
    </script>
    @endpush
</x-filament-panels::page>
