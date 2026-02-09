<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129"/>
                </svg>
                Cobertura Multilingüe (Inglés)
            </div>
        </x-slot>

        <x-slot name="description">
            Porcentaje de contenido traducido al inglés
        </x-slot>

        @php $coverage = $this->getCoverageData(); @endphp

        {{-- Resumen global --}}
        <div class="mb-6 p-6 bg-gradient-to-r from-primary-50 to-info-50 dark:from-primary-900/20 dark:to-info-900/20 rounded-lg border border-primary-100 dark:border-primary-900">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Cobertura Global</div>
                    <div class="flex items-baseline gap-2">
                        <div class="text-5xl font-bold text-primary-600">
                            {{ $coverage['overall']['percentage'] }}%
                        </div>
                        <div class="text-lg text-gray-600 dark:text-gray-400">
                            ({{ $coverage['overall']['translated'] }}/{{ $coverage['overall']['total'] }})
                        </div>
                    </div>
                </div>
                <div class="w-32 h-32">
                    <svg viewBox="0 0 100 100" class="transform -rotate-90">
                        {{-- Círculo de fondo --}}
                        <circle cx="50" cy="50" r="40" fill="none" stroke="currentColor" stroke-width="8" class="text-gray-200 dark:text-gray-700"/>
                        {{-- Círculo de progreso --}}
                        <circle cx="50" cy="50" r="40" fill="none" stroke="currentColor" stroke-width="8" 
                                class="text-primary-600 transition-all duration-500"
                                stroke-dasharray="{{ $coverage['overall']['percentage'] * 2.51 }} 251"
                                stroke-linecap="round"/>
                    </svg>
                </div>
            </div>
        </div>

        {{-- Desglose por tipo de contenido --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
            {{-- Rutas --}}
            <div class="p-4 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
                <div class="flex items-center gap-2 mb-3">
                    <svg class="w-5 h-5 text-success-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                    </svg>
                    <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">Rutas</span>
                </div>
                <div class="mb-2">
                    <div class="text-3xl font-bold text-{{ $this->getColorClass($coverage['routes']['percentage']) }}-600">
                        {{ $coverage['routes']['percentage'] }}%
                    </div>
                    <div class="text-xs text-gray-500">
                        {{ $coverage['routes']['translated'] }} de {{ $coverage['routes']['total'] }} traducidas
                    </div>
                </div>
                <div class="bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                    <div class="bg-{{ $this->getColorClass($coverage['routes']['percentage']) }}-600 h-2 rounded-full transition-all" 
                         style="width: {{ $coverage['routes']['percentage'] }}%">
                    </div>
                </div>
            </div>

            {{-- POIs --}}
            <div class="p-4 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
                <div class="flex items-center gap-2 mb-3">
                    <svg class="w-5 h-5 text-info-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">POIs</span>
                </div>
                <div class="mb-2">
                    <div class="text-3xl font-bold text-{{ $this->getColorClass($coverage['pois']['percentage']) }}-600">
                        {{ $coverage['pois']['percentage'] }}%
                    </div>
                    <div class="text-xs text-gray-500">
                        {{ $coverage['pois']['translated'] }} de {{ $coverage['pois']['total'] }} traducidos
                    </div>
                </div>
                <div class="bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                    <div class="bg-{{ $this->getColorClass($coverage['pois']['percentage']) }}-600 h-2 rounded-full transition-all" 
                         style="width: {{ $coverage['pois']['percentage'] }}%">
                    </div>
                </div>
            </div>

            {{-- Actividades --}}
            <div class="p-4 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
                <div class="flex items-center gap-2 mb-3">
                    <svg class="w-5 h-5 text-warning-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">Actividades</span>
                </div>
                <div class="mb-2">
                    <div class="text-3xl font-bold text-{{ $this->getColorClass($coverage['activities']['percentage']) }}-600">
                        {{ $coverage['activities']['percentage'] }}%
                    </div>
                    <div class="text-xs text-gray-500">
                        {{ $coverage['activities']['translated'] }} de {{ $coverage['activities']['total'] }} traducidas
                    </div>
                </div>
                <div class="bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                    <div class="bg-{{ $this->getColorClass($coverage['activities']['percentage']) }}-600 h-2 rounded-full transition-all" 
                         style="width: {{ $coverage['activities']['percentage'] }}%">
                    </div>
                </div>
            </div>

            {{-- Noticias --}}
            <div class="p-4 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
                <div class="flex items-center gap-2 mb-3">
                    <svg class="w-5 h-5 text-danger-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                    </svg>
                    <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">Noticias</span>
                </div>
                <div class="mb-2">
                    <div class="text-3xl font-bold text-{{ $this->getColorClass($coverage['news']['percentage']) }}-600">
                        {{ $coverage['news']['percentage'] }}%
                    </div>
                    <div class="text-xs text-gray-500">
                        {{ $coverage['news']['translated'] }} de {{ $coverage['news']['total'] }} traducidas
                    </div>
                </div>
                <div class="bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                    <div class="bg-{{ $this->getColorClass($coverage['news']['percentage']) }}-600 h-2 rounded-full transition-all" 
                         style="width: {{ $coverage['news']['percentage'] }}%">
                    </div>
                </div>
            </div>

            {{-- FAQs --}}
            <div class="p-4 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
                <div class="flex items-center gap-2 mb-3">
                    <svg class="w-5 h-5 text-warning-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">Preguntas Frecuentes</span>
                </div>
                <div class="mb-2">
                    <div class="text-3xl font-bold text-{{ $this->getColorClass($coverage['faqs']['percentage']) }}-600">
                        {{ $coverage['faqs']['percentage'] }}%
                    </div>
                    <div class="text-xs text-gray-500">
                        {{ $coverage['faqs']['translated'] }} de {{ $coverage['faqs']['total'] }} traducidas
                    </div>
                </div>
                <div class="bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                    <div class="bg-{{ $this->getColorClass($coverage['faqs']['percentage']) }}-600 h-2 rounded-full transition-all" 
                         style="width: {{ $coverage['faqs']['percentage'] }}%">
                    </div>
                </div>
            </div>
        </div>

        {{-- Recomendaciones --}}
        @if($coverage['overall']['percentage'] < 100)
            <div class="mt-4 p-4 bg-warning-50 dark:bg-warning-900/20 rounded-lg border border-warning-200 dark:border-warning-800">
                <div class="flex items-start gap-2">
                    <svg class="w-5 h-5 text-warning-600 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                    </svg>
                    <div class="text-sm text-warning-800 dark:text-warning-200">
                        <p class="font-semibold mb-1">Mejora la accesibilidad internacional</p>
                        <p>{{ 100 - $coverage['overall']['percentage'] }}% del contenido aún no está traducido al inglés. Completar las traducciones aumentará el alcance a visitantes internacionales.</p>
                    </div>
                </div>
            </div>
        @else
            <div class="mt-4 p-4 bg-success-50 dark:bg-success-900/20 rounded-lg border border-success-200 dark:border-success-800">
                <div class="flex items-center gap-2 text-sm text-success-800 dark:text-success-200">
                    <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <p><strong>¡Excelente!</strong> Todo el contenido está traducido al inglés</p>
                </div>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
