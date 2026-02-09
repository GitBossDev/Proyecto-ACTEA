<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                </svg>
                TOP 5 Rutas Más Visitadas
            </div>
        </x-slot>

        <x-slot name="description">
            Contenido con mayor engagement de usuarios
        </x-slot>

        <div class="space-y-3">
            @forelse($this->getTopRoutes() as $index => $route)
                <div class="flex items-center gap-4 p-3 bg-gray-50 dark:bg-gray-800 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                    {{-- Posición --}}
                    <div class="flex-shrink-0 w-8 h-8 flex items-center justify-center rounded-full text-white font-bold text-sm
                        {{ $index === 0 ? 'bg-yellow-500' : ($index === 1 ? 'bg-gray-400' : ($index === 2 ? 'bg-orange-600' : 'bg-gray-500')) }}">
                        {{ $index + 1 }}
                    </div>

                    {{-- Imagen thumbnail (si existe) --}}
                    @if($route['image_url'])
                        <div class="flex-shrink-0">
                            <img src="{{ $route['image_url'] }}" 
                                 alt="{{ $route['name'] }}" 
                                 class="w-16 h-16 rounded object-cover">
                        </div>
                    @endif

                    {{-- Información de la ruta --}}
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-1">
                            <h4 class="font-semibold text-gray-900 dark:text-white truncate">
                                {{ $route['name'] }}
                            </h4>
                            <x-filament::badge :color="$this->getDifficultyColor($route['difficulty'])">
                                {{ $this->getDifficultyLabel($route['difficulty']) }}
                            </x-filament::badge>
                        </div>
                        
                        <div class="flex items-center gap-4 text-sm text-gray-600 dark:text-gray-400">
                            <span class="flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                {{ number_format($route['views_count']) }} vistas
                            </span>
                            <span>{{ $route['distance_km'] }} km</span>
                            <span>{{ $this->formatDuration($route['duration_minutes']) }}</span>
                        </div>
                        
                        {{-- Barra de progreso --}}
                        <div class="mt-2 w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                            <div class="bg-primary-600 h-2 rounded-full transition-all duration-500" 
                                 style="width: {{ $route['percentage'] }}%">
                            </div>
                        </div>
                    </div>

                    {{-- Contador de vistas (grande) --}}
                    <div class="flex-shrink-0 text-right">
                        <div class="text-2xl font-bold text-primary-600">
                            {{ number_format($route['views_count']) }}
                        </div>
                        <div class="text-xs text-gray-500">
                            vistas
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-8 text-gray-500">
                    <svg class="w-12 h-12 mx-auto mb-2 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                    <p>No hay rutas publicadas todavía</p>
                </div>
            @endforelse
        </div>

        @if(count($this->getTopRoutes()) > 0)
            <x-slot name="footerActions">
                <x-filament::button
                    tag="a"
                    href="{{ route('filament.admin.resources.routes.index') }}"
                    size="sm"
                    outlined
                >
                    Ver todas las rutas
                </x-filament::button>
            </x-slot>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
