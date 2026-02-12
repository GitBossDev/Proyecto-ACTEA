<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Header con título personalizado --}}
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900 dark:text-white">
                        Dashboard de Gestión
                    </h1>
                    <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                        Métricas de engagement y estado del contenido de Alto Campoo
                    </p>
                </div>
                <div class="text-right">
                    <div class="text-sm text-gray-500 dark:text-gray-400">Última actualización</div>
                    <div class="text-lg font-semibold text-gray-900 dark:text-white">
                        {{ now()->format('d/m/Y H:i') }}
                    </div>
                </div>
            </div>
        </div>

        {{-- Widgets del dashboard --}}
        <x-filament-widgets::widgets
            :widgets="$this->getWidgets()"
            :columns="$this->getColumns()"
        />
    </div>
</x-filament-panels::page>
