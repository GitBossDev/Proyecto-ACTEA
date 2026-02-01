<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Header con botón de recarga --}}
        <div class="flex justify-between items-center">
            <h2 class="text-2xl font-bold">Diagnósticos del Sistema</h2>
            <x-filament::button wire:click="refresh" icon="heroicon-o-arrow-path">
                Actualizar
            </x-filament::button>
        </div>

        {{-- PHP Configuration --}}
        <x-filament::section>
            <x-slot name="heading">
                Configuración PHP
            </x-slot>
            
            <div class="grid grid-cols-2 gap-4">
                @foreach($diagnostics['php'] as $key => $value)
                    <div class="flex justify-between py-2 border-b">
                        <span class="font-medium">{{ $key }}:</span>
                        <span class="text-gray-600">{{ $value }}</span>
                    </div>
                @endforeach
            </div>
        </x-filament::section>

        {{-- Storage Diagnostics --}}
        <x-filament::section>
            <x-slot name="heading">
                Directorios de Storage
            </x-slot>
            
            <div class="space-y-4">
                @foreach($diagnostics['storage'] as $key => $info)
                    <div class="bg-gray-50 rounded-lg p-4">
                        <h4 class="font-bold mb-2">{{ $key }}</h4>
                        
                        @if(is_array($info))
                            <dl class="grid grid-cols-2 gap-2 text-sm">
                                @foreach($info as $subKey => $subValue)
                                    <div class="flex items-center gap-2">
                                        <dt class="font-medium">{{ $subKey }}:</dt>
                                        <dd>
                                            @if(is_bool($subValue))
                                                @if($subValue)
                                                    <span class="text-green-600">✓ Sí</span>
                                                @else
                                                    <span class="text-red-600">✗ No</span>
                                                @endif
                                            @else
                                                {{ $subValue }}
                                            @endif
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-filament::section>

        {{-- Permissions --}}
        <x-filament::section>
            <x-slot name="heading">
                Permisos de Directorios
            </x-slot>
            
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Directorio</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Permisos</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Owner</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Lectura</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Escritura</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($diagnostics['permissions'] as $name => $info)
                            <tr>
                                <td class="px-4 py-2 text-sm">{{ $name }}</td>
                                <td class="px-4 py-2 text-sm">
                                    @if($info['exists'])
                                        <code class="bg-gray-100 px-2 py-1 rounded">{{ $info['permissions'] }}</code>
                                    @else
                                        <span class="text-red-600">No existe</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2 text-sm">{{ $info['owner'] ?? '-' }}</td>
                                <td class="px-4 py-2 text-sm">
                                    @if($info['exists'] && $info['readable'])
                                        <span class="text-green-600">✓</span>
                                    @else
                                        <span class="text-red-600">✗</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2 text-sm">
                                    @if($info['exists'] && $info['writable'])
                                        <span class="text-green-600">✓</span>
                                    @else
                                        <span class="text-red-600">✗</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        {{-- MinIO Status --}}
        <x-filament::section>
            <x-slot name="heading">
                Estado de MinIO
            </x-slot>
            
            <div class="space-y-2">
                <div class="flex items-center gap-2">
                    <span class="font-medium">Estado:</span>
                    @if($diagnostics['minio']['available'])
                        <span class="px-2 py-1 bg-green-100 text-green-800 rounded">✓ Disponible</span>
                    @else
                        <span class="px-2 py-1 bg-red-100 text-red-800 rounded">✗ No disponible</span>
                    @endif
                </div>
                
                @if(isset($diagnostics['minio']['configuration']))
                    <div class="bg-gray-50 rounded p-3 mt-3">
                        <h4 class="font-bold mb-2">Configuración:</h4>
                        <pre class="text-xs overflow-x-auto">{{ json_encode($diagnostics['minio']['configuration'], JSON_PRETTY_PRINT) }}</pre>
                    </div>
                @endif
                
                @if(isset($diagnostics['minio']['error']))
                    <div class="bg-red-50 border border-red-200 rounded p-3 mt-3">
                        <p class="text-red-800">{{ $diagnostics['minio']['error'] }}</p>
                    </div>
                @endif
            </div>
        </x-filament::section>

        {{-- Environment Variables --}}
        <x-filament::section>
            <x-slot name="heading">
                Variables de Entorno
            </x-slot>
            
            <div class="grid grid-cols-2 gap-4">
                @foreach($diagnostics['environment'] as $key => $value)
                    <div class="flex justify-between py-2 border-b">
                        <span class="font-medium">{{ $key }}:</span>
                        <code class="text-sm bg-gray-100 px-2 py-1 rounded">{{ $value }}</code>
                    </div>
                @endforeach
            </div>
        </x-filament::section>

        {{-- Livewire Configuration --}}
        <x-filament::section>
            <x-slot name="heading">
                Configuración de Livewire
            </x-slot>
            
            <div class="space-y-2">
                @foreach($diagnostics['livewire'] as $key => $value)
                    <div class="flex justify-between py-2 border-b">
                        <span class="font-medium">{{ $key }}:</span>
                        <span class="text-gray-600">
                            @if(is_bool($value))
                                {{ $value ? 'true' : 'false' }}
                            @else
                                {{ $value }}
                            @endif
                        </span>
                    </div>
                @endforeach
            </div>
        </x-filament::section>

        {{-- Console Logs Notice --}}
        <x-filament::section>
            <x-slot name="heading">
                Información de Debugging
            </x-slot>
            
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                <p class="text-blue-800 mb-2">
                    <strong>Nota:</strong> Se han habilitado logs detallados en la consola del navegador.
                </p>
                <p class="text-blue-700 text-sm">
                    Abre las herramientas de desarrollo (F12) y revisa la consola para ver información detallada sobre:
                </p>
                <ul class="list-disc list-inside text-sm text-blue-700 mt-2 space-y-1">
                    <li>Estado de carga de Livewire</li>
                    <li>Requests XHR y Fetch a endpoints de upload</li>
                    <li>Archivos seleccionados y sus características</li>
                    <li>Errores de JavaScript</li>
                    <li>Configuración de URLs y assets</li>
                </ul>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
