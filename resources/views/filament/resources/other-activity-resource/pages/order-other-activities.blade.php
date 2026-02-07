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
                        <li>Usa las <strong>flechas ↑↓</strong> para reordenar actividades dentro de cada categoría</li>
                        <li>Solo se muestran categorías y actividades con estado <strong>"Publicado"</strong></li>
                        <li>Haz clic en <strong>"Guardar Orden"</strong> al terminar para aplicar los cambios</li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- Contenedor de categorías ordenables --}}
        <div id="categories-container" class="space-y-4">
            @forelse ($orderedCategories as $categoryIndex => $categoryData)
                <div class="category-item bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700"
                     data-category-id="{{ $categoryData['id'] }}"
                     data-category-index="{{ $categoryIndex }}">
                    
                    {{-- Header de categoría (draggable) --}}
                    <div class="category-handle flex items-center gap-3 p-4 bg-gray-50 dark:bg-gray-900 border-b border-gray-200 dark:border-gray-700 rounded-t-lg cursor-move">
                        <x-heroicon-o-bars-3 class="w-5 h-5 text-gray-400" />
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                            {{ $categoryData['name'] }}
                        </h3>
                        <span class="ml-auto text-xs text-gray-500 dark:text-gray-400">
                            {{ count($categoryData['activities']) }} actividad(es)
                        </span>
                    </div>

                    {{-- Lista de actividades --}}
                    <div class="activities-container p-4 space-y-2"
                         data-category-id="{{ $categoryData['id'] }}"
                         data-category-index="{{ $categoryIndex }}">
                        @forelse ($categoryData['activities'] as $activityIndex => $activityData)
                            <div class="activity-item flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-900 rounded-lg border border-gray-200 dark:border-gray-700"
                                 data-activity-id="{{ $activityData['id'] }}"
                                 data-activity-index="{{ $activityIndex }}">
                                
                                {{-- Botones de ordenamiento --}}
                                <div class="flex flex-col gap-1">
                                    <button type="button"
                                            class="move-up-btn p-1 text-gray-400 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded transition disabled:opacity-30 disabled:cursor-not-allowed"
                                            {{ $activityIndex === 0 ? 'disabled' : '' }}
                                            title="Mover arriba">
                                        <x-heroicon-o-chevron-up class="w-4 h-4" />
                                    </button>
                                    <button type="button"
                                            class="move-down-btn p-1 text-gray-400 hover:text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded transition disabled:opacity-30 disabled:cursor-not-allowed"
                                            {{ $activityIndex === count($categoryData['activities']) - 1 ? 'disabled' : '' }}
                                            title="Mover abajo">
                                        <x-heroicon-o-chevron-down class="w-4 h-4" />
                                    </button>
                                </div>
                                
                                <span class="flex-1 text-sm text-gray-700 dark:text-gray-300">
                                    {{ $activityData['name'] }}
                                </span>
                                <span class="text-xs text-gray-400 dark:text-gray-500 font-mono">
                                    #{{ $activityIndex + 1 }}
                                </span>
                            </div>
                        @empty
                            <div class="text-center py-6 text-gray-500 dark:text-gray-400 text-sm">
                                No hay actividades publicadas en esta categoría
                            </div>
                        @endforelse
                    </div>
                </div>
            @empty
                <div class="bg-gray-50 dark:bg-gray-900 rounded-lg p-8 text-center">
                    <x-heroicon-o-building-storefront class="w-12 h-12 text-gray-400 mx-auto mb-3" />
                    <p class="text-gray-600 dark:text-gray-400">
                        No hay categorías publicadas para ordenar.
                    </p>
                    <p class="text-sm text-gray-500 dark:text-gray-500 mt-1">
                        Publica algunas categorías primero para poder ordenarlas aquí.
                    </p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Scripts para drag-and-drop y ordenamiento --}}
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
                    moveActivity(moveUpBtn.closest('.activity-item'), 'up');
                } else if (moveDownBtn && !moveDownBtn.disabled) {
                    moveActivity(moveDownBtn.closest('.activity-item'), 'down');
                }
            });

            /**
             * Mover actividad arriba o abajo
             */
            function moveActivity(activityElement, direction) {
                const container = activityElement.parentElement;
                
                if (direction === 'up') {
                    const previous = activityElement.previousElementSibling;
                    if (previous) {
                        container.insertBefore(activityElement, previous);
                    }
                } else if (direction === 'down') {
                    const next = activityElement.nextElementSibling;
                    if (next) {
                        container.insertBefore(next, activityElement);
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
                const activities = container.querySelectorAll('.activity-item');
                
                activities.forEach((activity, index) => {
                    const upBtn = activity.querySelector('.move-up-btn');
                    const downBtn = activity.querySelector('.move-down-btn');
                    const numberSpan = activity.querySelector('.text-xs.font-mono');
                    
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
                        downBtn.disabled = (index === activities.length - 1);
                    }
                });
            }

            /**
             * Actualizar orden completo leyendo desde el DOM
             */
            function updateFullOrder() {
                const categories = [];
                
                document.querySelectorAll('.category-item').forEach((categoryElement, categoryIndex) => {
                    const categoryId = parseInt(categoryElement.dataset.categoryId);
                    const categoryName = categoryElement.querySelector('.category-handle h3').textContent.trim();
                    const activities = [];
                    const container = categoryElement.querySelector('.activities-container');
                    
                    container.querySelectorAll('.activity-item').forEach((activityElement, activityIndex) => {
                        const activityId = parseInt(activityElement.dataset.activityId);
                        const activityName = activityElement.querySelector('span.flex-1').textContent.trim();
                        
                        activities.push({
                            id: activityId,
                            name: activityName,
                            order: activityIndex + 1
                        });
                    });

                    categories.push({
                        id: categoryId,
                        name: categoryName,
                        order: categoryIndex + 1,
                        activities: activities
                    });
                    
                    // Actualizar estados de botones
                    updateButtonStates(container);
                });

                // Actualizar propiedad de Livewire con el orden completo
                @this.set('orderedCategories', categories);
            }
            
            // Inicializar estados de botones al cargar
            document.querySelectorAll('.activities-container').forEach(container => {
                updateButtonStates(container);
            });
        });
    </script>
    @endpush
</x-filament-panels::page>
