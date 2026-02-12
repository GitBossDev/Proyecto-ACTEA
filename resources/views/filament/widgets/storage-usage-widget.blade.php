<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/>
                </svg>
                Uso de Almacenamiento MinIO
            </div>
        </x-slot>

        <x-slot name="description">
            Espacio utilizado por tipo de archivo
        </x-slot>

        @php $storage = $this->getStorageData(); @endphp

        {{-- Resumen total --}}
        <div class="mb-6 p-4 bg-primary-50 dark:bg-primary-900/20 rounded-lg border border-primary-100 dark:border-primary-900">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-sm text-gray-600 dark:text-gray-400">Almacenamiento Total</div>
                    <div class="text-3xl font-bold text-primary-600">
                        {{ $storage['total_formatted'] }}
                    </div>
                </div>
                <div class="text-right">
                    <div class="text-sm text-gray-500">Total de archivos</div>
                    <div class="text-2xl font-semibold text-gray-900 dark:text-white">
                        {{ \App\Models\Resource::count() }}
                    </div>
                </div>
            </div>
        </div>

        {{-- Desglose por tipo --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($storage['breakdown'] as $item)
                <div class="p-4 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
                    <div class="flex items-start justify-between mb-3">
                        <div class="flex items-center gap-2">
                            <x-filament::icon 
                                :icon="$item['icon']" 
                                class="w-5 h-5 text-{{ $item['color'] }}-600"
                            />
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                {{ $item['type'] }}
                            </span>
                        </div>
                        <x-filament::badge :color="$item['color']" size="sm">
                            {{ $item['count'] }}
                        </x-filament::badge>
                    </div>

                    <div class="mb-2">
                        <div class="text-2xl font-bold text-gray-900 dark:text-white">
                            {{ $item['formatted'] }}
                        </div>
                        <div class="text-xs text-gray-500">
                            {{ $item['percentage'] }}% del total
                        </div>
                    </div>

                    {{-- Barra de progreso --}}
                    <div class="bg-gray-200 dark:bg-gray-700 rounded-full h-1.5">
                        <div class="bg-{{ $item['color'] }}-600 h-1.5 rounded-full transition-all" 
                             style="width: {{ $item['percentage'] }}%">
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Información adicional --}}
        <div class="mt-4 p-3 bg-gray-50 dark:bg-gray-800 rounded-lg">
            <div class="flex items-start gap-2 text-sm text-gray-600 dark:text-gray-400">
                <svg class="w-5 h-5 flex-shrink-0 text-info-500" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                </svg>
                <div>
                    <p class="font-medium text-gray-700 dark:text-gray-300">Gestión de Almacenamiento</p>
                    <p class="mt-1">Los archivos se almacenan en MinIO con redundancia. Las imágenes tienen versiones preview automáticas para optimizar la carga.</p>
                </div>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
