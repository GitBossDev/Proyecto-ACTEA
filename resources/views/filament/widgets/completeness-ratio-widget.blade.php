<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Índice de Calidad del Contenido
            </div>
        </x-slot>

        <x-slot name="description">
            Score de completitud basado en campos, traducciones y multimedia
        </x-slot>

        @php $data = $this->getCompletenessData(); @endphp

        {{-- Score Global --}}
        <div class="mb-6 p-6 bg-gradient-to-br from-primary-50 via-info-50 to-success-50 dark:from-primary-900/20 dark:via-info-900/20 dark:to-success-900/20 rounded-xl border-2 border-primary-200 dark:border-primary-800">
            <div class="flex items-center justify-between">
                <div class="flex-1">
                    <div class="text-sm font-medium text-gray-600 dark:text-gray-400 mb-2">Score de Calidad Global</div>
                    <div class="flex items-baseline gap-3">
                        <div class="text-6xl font-bold text-{{ $this->getScoreColor($data['overall']) }}-600">
                            {{ $data['overall'] }}
                        </div>
                        <div class="text-3xl font-semibold text-gray-400">/100</div>
                    </div>
                    <x-filament::badge 
                        :color="$this->getScoreColor($data['overall'])" 
                        size="lg"
                        class="mt-3"
                    >
                        {{ $this->getScoreLabel($data['overall']) }}
                    </x-filament::badge>
                </div>
                
                {{-- Gráfico circular --}}
                <div class="relative w-40 h-40">
                    <svg viewBox="0 0 100 100" class="transform -rotate-90">
                        {{-- Círculo de fondo --}}
                        <circle cx="50" cy="50" r="35" fill="none" stroke="currentColor" stroke-width="10" class="text-gray-200 dark:text-gray-700"/>
                        {{-- Círculo de progreso --}}
                        <circle cx="50" cy="50" r="35" fill="none" stroke="currentColor" stroke-width="10" 
                                class="text-{{ $this->getScoreColor($data['overall']) }}-600 transition-all duration-1000"
                                stroke-dasharray="{{ $data['overall'] * 2.2 }} 220"
                                stroke-linecap="round"/>
                    </svg>
                    <div class="absolute inset-0 flex items-center justify-center">
                        <div class="text-center">
                            <div class="text-2xl font-bold text-gray-900 dark:text-white">{{ $data['overall'] }}%</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Desglose por tipo --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            {{-- Rutas --}}
            <div class="p-5 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 hover:shadow-lg transition">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-success-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                        </svg>
                        <span class="text-sm font-bold text-gray-700 dark:text-gray-300">Rutas</span>
                    </div>
                    <x-filament::badge :color="$this->getScoreColor($data['routes']['score'])" size="sm">
                        {{ $this->getScoreLabel($data['routes']['score']) }}
                    </x-filament::badge>
                </div>

                <div class="mb-3">
                    <div class="text-4xl font-bold text-{{ $this->getScoreColor($data['routes']['score']) }}-600">
                        {{ $data['routes']['score'] }}<span class="text-xl text-gray-400">/100</span>
                    </div>
                    <div class="text-xs text-gray-500 mt-1">
                        {{ $data['routes']['complete'] }} de {{ $data['routes']['count'] }} completas al 100%
                    </div>
                </div>

                <div class="space-y-1 text-xs text-gray-600 dark:text-gray-400 mb-2">
                    <div class="font-semibold text-gray-700 dark:text-gray-300 mb-1">Para alcanzar 100%:</div>
                    <div class="flex items-start gap-1">
                        <span class="text-success-600">•</span>
                        <span>description: Descripción completa (10pts)</span>
                    </div>
                    <div class="flex items-start gap-1">
                        <span class="text-success-600">•</span>
                        <span>distance_km: Distancia en km (10pts)</span>
                    </div>
                    <div class="flex items-start gap-1">
                        <span class="text-success-600">•</span>
                        <span>duration_minutes: Duración (10pts)</span>
                    </div>
                    <div class="flex items-start gap-1">
                        <span class="text-success-600">•</span>
                        <span>difficulty: Dificultad (10pts)</span>
                    </div>
                    <div class="flex items-start gap-1">
                        <span class="text-info-600">•</span>
                        <span>description_en: Traducción al inglés (20pts)</span>
                    </div>
                    <div class="flex items-start gap-1">
                        <span class="text-warning-600">•</span>
                        <span>Recurso tipo 'hero': Imagen principal (10pts)</span>
                    </div>
                    <div class="flex items-start gap-1">
                        <span class="text-warning-600">•</span>
                        <span>Recurso tipo 'gpx': Archivo GPX (10pts)</span>
                    </div>
                    <div class="flex items-start gap-1">
                        <span class="text-warning-600">•</span>
                        <span>Recurso tipo 'pdf': Documento PDF (10pts)</span>
                    </div>
                    <div class="flex items-start gap-1">
                        <span class="text-danger-600">•</span>
                        <span>google_maps_url: Enlace Google Maps (10pts)</span>
                    </div>
                </div>

                <div class="space-y-2 text-xs text-gray-600 dark:text-gray-400">
                    <div class="flex items-center gap-1">
                        <svg class="w-3 h-3 text-success-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                        Campos básicos (40pts)
                    </div>
                    <div class="flex items-center gap-1">
                        <svg class="w-3 h-3 text-info-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                        Traducción inglés (20pts)
                    </div>
                    <div class="flex items-center gap-1">
                        <svg class="w-3 h-3 text-warning-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                        Multimedia: GPX/PDF (30pts)
                    </div>
                    <div class="flex items-center gap-1">
                        <svg class="w-3 h-3 text-danger-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                        Google Maps (10pts)
                    </div>
                </div>
                
                {{-- Acción para completar --}}
                @if($data['routes']['score'] < 100)
                    <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <a href="{{ route('filament.admin.resources.routes.index') }}" 
                           class="flex items-center justify-center gap-2 text-xs font-medium text-{{ $this->getScoreColor($data['routes']['score']) }}-600 hover:text-{{ $this->getScoreColor($data['routes']['score']) }}-700 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                            Completar {{ $data['routes']['count'] - $data['routes']['complete'] }} rutas pendientes
                        </a>
                    </div>
                @else
                    <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <div class="flex items-center justify-center gap-2 text-xs font-medium text-success-600">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            ¡Todas las rutas completadas!
                        </div>
                    </div>
                @endif
            </div>

            {{-- POIs --}}
            <div class="p-5 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 hover:shadow-lg transition">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-info-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        </svg>
                        <span class="text-sm font-bold text-gray-700 dark:text-gray-300">POIs</span>
                    </div>
                    <x-filament::badge :color="$this->getScoreColor($data['pois']['score'])" size="sm">
                        {{ $this->getScoreLabel($data['pois']['score']) }}
                    </x-filament::badge>
                </div>

                <div class="mb-3">
                    <div class="text-4xl font-bold text-{{ $this->getScoreColor($data['pois']['score']) }}-600">
                        {{ $data['pois']['score'] }}<span class="text-xl text-gray-400">/100</span>
                    </div>
                    <div class="text-xs text-gray-500 mt-1">
                        {{ $data['pois']['complete'] }} de {{ $data['pois']['count'] }} completos al 100%
                    </div>
                </div>

                <div class="space-y-1 text-xs text-gray-600 dark:text-gray-400 mb-2">
                    <div class="font-semibold text-gray-700 dark:text-gray-300 mb-1">Para alcanzar 100%:</div>
                    <div class="flex items-start gap-1">
                        <span class="text-success-600">•</span>
                        <span>Descripción completa (20pts)</span>
                    </div>
                    <div class="flex items-start gap-1">
                        <span class="text-success-600">•</span>
                        <span>Latitud y Longitud (20pts)</span>
                    </div>
                    <div class="flex items-start gap-1">
                        <span class="text-info-600">•</span>
                        <span>Traducción al inglés: description_en (20pts)</span>
                    </div>
                    <div class="flex items-start gap-1">
                        <span class="text-warning-600">•</span>
                        <span>Imagen del POI (15pts)</span>
                    </div>
                    <div class="flex items-start gap-1">
                        <span class="text-warning-600">•</span>
                        <span>Audioguía (15pts)</span>
                    </div>
                    <div class="flex items-start gap-1">
                        <span class="text-warning-600">•</span>
                        <span>Video YouTube: youtube_url (10pts)</span>
                    </div>
                </div>

                <div class="space-y-2 text-xs text-gray-600 dark:text-gray-400">
                    <div class="flex items-center gap-1">
                        <svg class="w-3 h-3 text-success-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                        Descripción y ubicación (40pts)
                    </div>
                    <div class="flex items-center gap-1">
                        <svg class="w-3 h-3 text-info-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                        Traducción inglés (20pts)
                    </div>
                    <div class="flex items-center gap-1">
                        <svg class="w-3 h-3 text-warning-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                        Multimedia completo (40pts)
                    </div>
                </div>
                
                {{-- Acción para completar --}}
                @if($data['pois']['score'] < 100)
                    <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <a href="{{ route('filament.admin.resources.point-of-interests.index') }}" 
                           class="flex items-center justify-center gap-2 text-xs font-medium text-{{ $this->getScoreColor($data['pois']['score']) }}-600 hover:text-{{ $this->getScoreColor($data['pois']['score']) }}-700 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                            Completar {{ $data['pois']['count'] - $data['pois']['complete'] }} POIs pendientes
                        </a>
                    </div>
                @else
                    <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <div class="flex items-center justify-center gap-2 text-xs font-medium text-success-600">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            ¡Todos los POIs completados!
                        </div>
                    </div>
                @endif
            </div>

            {{-- Actividades --}}
            <div class="p-5 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 hover:shadow-lg transition">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-warning-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                        <span class="text-sm font-bold text-gray-700 dark:text-gray-300">Actividades</span>
                    </div>
                    <x-filament::badge :color="$this->getScoreColor($data['activities']['score'])" size="sm">
                        {{ $this->getScoreLabel($data['activities']['score']) }}
                    </x-filament::badge>
                </div>

                <div class="mb-3">
                    <div class="text-4xl font-bold text-{{ $this->getScoreColor($data['activities']['score']) }}-600">
                        {{ $data['activities']['score'] }}<span class="text-xl text-gray-400">/100</span>
                    </div>
                    <div class="text-xs text-gray-500 mt-1">
                        {{ $data['activities']['complete'] }} de {{ $data['activities']['count'] }} completas
                    </div>
                </div>

                <div class="space-y-1 text-xs text-gray-600 dark:text-gray-400 mb-2">
                    <div class="font-semibold text-gray-700 dark:text-gray-300 mb-1">Para alcanzar 100%:</div>
                    <div class="flex items-start gap-1">
                        <span class="text-success-600">•</span>
                        <span>description: Descripción completa (25pts)</span>
                    </div>
                    <div class="flex items-start gap-1">
                        <span class="text-success-600">•</span>
                        <span>activity_category_id: Categoría asignada (25pts)</span>
                    </div>
                    <div class="flex items-start gap-1">
                        <span class="text-info-600">•</span>
                        <span>description_en: Traducción al inglés (30pts)</span>
                    </div>
                    <div class="flex items-start gap-1">
                        <span class="text-warning-600">•</span>
                        <span>Recurso: Al menos una imagen (20pts)</span>
                    </div>
                </div>

                <div class="space-y-2 text-xs text-gray-600 dark:text-gray-400">
                    <div class="flex items-center gap-1">
                        <svg class="w-3 h-3 text-success-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                        Descripción y categoría (50pts)
                    </div>
                    <div class="flex items-center gap-1">
                        <svg class="w-3 h-3 text-info-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                        Traducción inglés (30pts)
                    </div>
                    <div class="flex items-center gap-1">
                        <svg class="w-3 h-3 text-warning-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                        Imagen (20pts)
                    </div>
                </div>
                
                {{-- Acción para completar --}}
                @if($data['activities']['score'] < 100)
                    <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <a href="{{ route('filament.admin.resources.other-activities.index') }}" 
                           class="flex items-center justify-center gap-2 text-xs font-medium text-{{ $this->getScoreColor($data['activities']['score']) }}-600 hover:text-{{ $this->getScoreColor($data['activities']['score']) }}-700 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                            Completar {{ $data['activities']['count'] - $data['activities']['complete'] }} actividades pendientes
                        </a>
                    </div>
                @else
                    <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <div class="flex items-center justify-center gap-2 text-xs font-medium text-success-600">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            ¡Todas las actividades completadas!
                        </div>
                    </div>
                @endif
            </div>

            {{-- Noticias --}}
            <div class="p-5 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 hover:shadow-lg transition">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-danger-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                        </svg>
                        <span class="text-sm font-bold text-gray-700 dark:text-gray-300">Noticias</span>
                    </div>
                    <x-filament::badge :color="$this->getScoreColor($data['news']['score'])" size="sm">
                        {{ $this->getScoreLabel($data['news']['score']) }}
                    </x-filament::badge>
                </div>

                <div class="mb-3">
                    <div class="text-4xl font-bold text-{{ $this->getScoreColor($data['news']['score']) }}-600">
                        {{ $data['news']['score'] }}<span class="text-xl text-gray-400">/100</span>
                    </div>
                    <div class="text-xs text-gray-500 mt-1">
                        {{ $data['news']['complete'] }} de {{ $data['news']['count'] }} completas
                    </div>
                </div>

                <div class="space-y-1 text-xs text-gray-600 dark:text-gray-400 mb-2">
                    <div class="font-semibold text-gray-700 dark:text-gray-300 mb-1">Para alcanzar 100%:</div>
                    <div class="flex items-start gap-1">
                        <span class="text-success-600">•</span>
                        <span>title: Título de la noticia (15pts)</span>
                    </div>
                    <div class="flex items-start gap-1">
                        <span class="text-success-600">•</span>
                        <span>content: Contenido completo (35pts)</span>
                    </div>
                    <div class="flex items-start gap-1">
                        <span class="text-info-600">•</span>
                        <span>title_en: Título en inglés (10pts)</span>
                    </div>
                    <div class="flex items-start gap-1">
                        <span class="text-info-600">•</span>
                        <span>content_en: Contenido en inglés (20pts)</span>
                    </div>
                    <div class="flex items-start gap-1">
                        <span class="text-warning-600">•</span>
                        <span>Recurso: Al menos una imagen (20pts)</span>
                    </div>
                </div>

                <div class="space-y-2 text-xs text-gray-600 dark:text-gray-400">
                    <div class="flex items-center gap-1">
                        <svg class="w-3 h-3 text-success-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                        Título y contenido (50pts)
                    </div>
                    <div class="flex items-center gap-1">
                        <svg class="w-3 h-3 text-info-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                        Traducción inglés (30pts)
                    </div>
                    <div class="flex items-center gap-1">
                        <svg class="w-3 h-3 text-warning-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                        Recursos (20pts)
                    </div>
                </div>
                
                {{-- Acción para completar --}}
                @if($data['news']['score'] < 100)
                    <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <a href="{{ route('filament.admin.resources.news.index') }}" 
                           class="flex items-center justify-center gap-2 text-xs font-medium text-{{ $this->getScoreColor($data['news']['score']) }}-600 hover:text-{{ $this->getScoreColor($data['news']['score']) }}-700 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                            Completar {{ $data['news']['count'] - $data['news']['complete'] }} noticias pendientes
                        </a>
                    </div>
                @else
                    <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <div class="flex items-center justify-center gap-2 text-xs font-medium text-success-600">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            ¡Todas las noticias completadas!
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Consejos de mejora --}}
        @if($data['overall'] < 85)
            <div class="mt-6 p-4 bg-info-50 dark:bg-info-900/20 rounded-lg border border-info-200 dark:border-info-800">
                <div class="flex items-start gap-3">
                    <svg class="w-6 h-6 text-info-600 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                    </svg>
                    <div class="text-sm text-info-800 dark:text-info-200">
                        <p class="font-semibold mb-2">💡 Recomendaciones para mejorar la calidad</p>
                        <ul class="space-y-1 list-disc list-inside">
                            @if($data['overall'] < 70)
                                <li>Completa las descripciones y campos básicos de todos los contenidos</li>
                            @endif
                            <li>Añade traducciones al inglés para aumentar el alcance internacional</li>
                            <li>Enriquece el contenido con archivos GPX, PDFs informativos y multimedia</li>
                            <li>Revisa que todos los enlaces (Google Maps, YouTube) estén funcionando</li>
                        </ul>
                    </div>
                </div>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
