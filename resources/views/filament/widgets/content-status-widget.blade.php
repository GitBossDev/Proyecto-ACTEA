<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
                Estado del Contenido - Flujo de Trabajo
            </div>
        </x-slot>

        <x-slot name="description">
            Pipeline de producción de contenido por estado
        </x-slot>

        {{-- Resumen global --}}
        <div class="mb-6 p-4 bg-primary-50 dark:bg-primary-900/20 rounded-lg border border-primary-100 dark:border-primary-900">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-sm text-gray-600 dark:text-gray-400">Tasa de Publicación Global</div>
                    <div class="text-3xl font-bold text-primary-600">
                        {{ $this->getPublicationRate() }}%
                    </div>
                </div>
                <div class="flex gap-6 text-sm">
                    @php $totals = $this->getTotalByStatus(); @endphp
                    <div>
                        <div class="text-gray-500">Publicado</div>
                        <div class="text-xl font-semibold text-success-600">{{ $totals['publicado'] }}</div>
                    </div>
                    <div>
                        <div class="text-gray-500">Pendiente</div>
                        <div class="text-xl font-semibold text-warning-600">{{ $totals['pendiente'] }}</div>
                    </div>
                    <div>
                        <div class="text-gray-500">Borrador</div>
                        <div class="text-xl font-semibold text-gray-600">{{ $totals['borrador'] }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tabla de contenido --}}
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">Tipo de Contenido</th>
                        <th class="px-4 py-3 text-center font-semibold text-gray-700 dark:text-gray-300">
                            <span class="flex items-center justify-center gap-1">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z"/>
                                    <path fill-rule="evenodd" d="M4 5a2 2 0 012-2 3 3 0 003 3h2a3 3 0 003-3 2 2 0 012 2v11a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm3 4a1 1 0 000 2h.01a1 1 0 100-2H7zm3 0a1 1 0 000 2h3a1 1 0 100-2h-3zm-3 4a1 1 0 100 2h.01a1 1 0 100-2H7zm3 0a1 1 0 100 2h3a1 1 0 100-2h-3z" clip-rule="evenodd"/>
                                </svg>
                                Borrador
                            </span>
                        </th>
                        <th class="px-4 py-3 text-center font-semibold text-gray-700 dark:text-gray-300">
                            <span class="flex items-center justify-center gap-1">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>
                                </svg>
                                Pendiente
                            </span>
                        </th>
                        <th class="px-4 py-3 text-center font-semibold text-gray-700 dark:text-gray-300">
                            <span class="flex items-center justify-center gap-1">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                                Publicado
                            </span>
                        </th>
                        <th class="px-4 py-3 text-center font-semibold text-gray-700 dark:text-gray-300">Total</th>
                        <th class="px-4 py-3 text-center font-semibold text-gray-700 dark:text-gray-300">% Publ.</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($this->getContentStatus() as $key => $content)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2 font-medium text-gray-900 dark:text-white">
                                    <x-filament::icon 
                                        :icon="$content['icon']" 
                                        class="w-5 h-5 text-gray-400"
                                    />
                                    {{ $content['label'] }}
                                </div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <x-filament::badge color="gray">
                                    {{ $content['borrador'] }}
                                </x-filament::badge>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <x-filament::badge color="warning">
                                    {{ $content['pendiente'] }}
                                </x-filament::badge>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <x-filament::badge color="success">
                                    {{ $content['publicado'] }}
                                </x-filament::badge>
                            </td>
                            <td class="px-4 py-3 text-center font-semibold text-gray-900 dark:text-white">
                                {{ $content['total'] }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                @php
                                    $percentage = $content['total'] > 0 
                                        ? round(($content['publicado'] / $content['total']) * 100) 
                                        : 0;
                                @endphp
                                <div class="flex items-center justify-center gap-2">
                                    <span class="font-semibold {{ $percentage >= 75 ? 'text-success-600' : ($percentage >= 50 ? 'text-warning-600' : 'text-danger-600') }}">
                                        {{ $percentage }}%
                                    </span>
                                    <div class="w-20 bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                        <div class="h-2 rounded-full transition-all {{ $percentage >= 75 ? 'bg-success-600' : ($percentage >= 50 ? 'bg-warning-600' : 'bg-danger-600') }}" 
                                             style="width: {{ $percentage }}%">
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Alertas y recomendaciones --}}
        @php
            $pendingTotal = $totals['pendiente'];
            $draftTotal = $totals['borrador'];
        @endphp

        @if($pendingTotal > 0 || $draftTotal > 5)
            <div class="mt-4 space-y-2">
                @if($pendingTotal > 0)
                    <x-filament::section
                        collapsible
                        collapsed
                    >
                        <x-slot name="heading">
                            <div class="flex items-center gap-2 text-warning-600">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                </svg>
                                Atención: {{ $pendingTotal }} contenido(s) pendiente(s) de revisión
                            </div>
                        </x-slot>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            Hay contenido esperando aprobación. Revisa y publica para mantener el sitio actualizado.
                        </p>
                    </x-filament::section>
                @endif

                @if($draftTotal > 5)
                    <x-filament::section
                        collapsible
                        collapsed
                    >
                        <x-slot name="heading">
                            <div class="flex items-center gap-2 text-info-600">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                                </svg>
                                Info: {{ $draftTotal }} borradores en progreso
                            </div>
                        </x-slot>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            Buen trabajo en progreso. Considera completar algunos borradores para publicar contenido nuevo.
                        </p>
                    </x-filament::section>
                @endif
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
