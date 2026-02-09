<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-info-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                TOP 5 Puntos de Interés Más Visitados
            </div>
        </x-slot>

        <x-slot name="description">
            Ranking de POIs por engagement de visitantes
        </x-slot>

        @php $pois = $this->getTopPOIs(); @endphp

        @if(empty($pois))
            <div class="text-center py-12">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                </svg>
                <p class="mt-2 text-sm text-gray-500">No hay POIs publicados</p>
            </div>
        @else
            <div class="space-y-4">
                @foreach($pois as $index => $poi)
                    <div class="flex items-center gap-4 p-4 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
                        {{-- Posición --}}
                        <div class="flex-shrink-0 w-8 h-8 rounded-full flex items-center justify-center font-bold text-sm
                            {{ $index === 0 ? 'bg-yellow-500 text-white' : ($index === 1 ? 'bg-gray-400 text-white' : ($index === 2 ? 'bg-orange-600 text-white' : 'bg-gray-500 text-white')) }}">
                            {{ $index + 1 }}
                        </div>

                        {{-- Imagen thumbnail --}}
                        @if($poi['image_url'])
                            <img src="{{ $poi['image_url'] }}" 
                                 alt="{{ $poi['name'] }}"
                                 class="w-16 h-16 rounded object-cover flex-shrink-0"
                                 onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'64\' height=\'64\' viewBox=\'0 0 64 64\'%3E%3Crect width=\'64\' height=\'64\' fill=\'%23e5e7eb\'/%3E%3Ctext x=\'50%25\' y=\'50%25\' dominant-baseline=\'middle\' text-anchor=\'middle\' fill=\'%239ca3af\' font-size=\'24\'%3E📍%3C/text%3E%3C/svg%3E'">
                        @else
                            <div class="w-16 h-16 rounded bg-gray-200 dark:bg-gray-700 flex items-center justify-center text-2xl">
                                📍
                            </div>
                        @endif

                        {{-- Información del POI --}}
                        <div class="flex-1 min-w-0">
                            <h3 class="text-base font-semibold text-gray-900 dark:text-white truncate">
                                {{ $poi['name'] }}
                            </h3>

                            {{-- Metadata --}}
                            <div class="flex items-center gap-3 mt-1 text-sm text-gray-600 dark:text-gray-400">
                                <div class="flex items-center gap-1">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <span>{{ number_format($poi['views_count']) }}</span>
                                </div>

                                @if($poi['has_audio'])
                                    <x-filament::badge color="info" size="xs">
                                        <div class="flex items-center gap-1">
                                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M18 3a1 1 0 00-1.196-.98l-10 2A1 1 0 006 5v9.114A4.369 4.369 0 005 14c-1.657 0-3 .895-3 2s1.343 2 3 2 3-.895 3-2V7.82l8-1.6v5.894A4.37 4.37 0 0015 12c-1.657 0-3 .895-3 2s1.343 2 3 2 3-.895 3-2V3z"/>
                                            </svg>
                                            Audio
                                        </div>
                                    </x-filament::badge>
                                @endif

                                @if($poi['has_video'])
                                    <x-filament::badge color="danger" size="xs">
                                        <div class="flex items-center gap-1">
                                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M2 6a2 2 0 012-2h6a2 2 0 012 2v8a2 2 0 01-2 2H4a2 2 0 01-2-2V6zM14.553 7.106A1 1 0 0014 8v4a1 1 0 00.553.894l2 1A1 1 0 0018 13V7a1 1 0 00-1.447-.894l-2 1z"/>
                                            </svg>
                                            Video
                                        </div>
                                    </x-filament::badge>
                                @endif
                            </div>

                            {{-- Barra de progreso --}}
                            <div class="mt-2 bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                <div class="bg-info-600 h-2 rounded-full transition-all" 
                                     style="width: {{ $poi['percentage'] }}%">
                                </div>
                            </div>
                        </div>

                        {{-- Contador grande --}}
                        <div class="flex-shrink-0 text-right">
                            <div class="text-3xl font-bold text-info-600">
                                {{ number_format($poi['views_count']) }}
                            </div>
                            <div class="text-xs text-gray-500 uppercase">vistas</div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Footer --}}
            <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                <a href="{{ route('filament.admin.resources.point-of-interests.index') }}" 
                   class="text-sm font-medium text-info-600 hover:text-info-700 dark:text-info-400 dark:hover:text-info-300 flex items-center gap-1">
                    Ver todos los puntos de interés
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                    </svg>
                </a>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
