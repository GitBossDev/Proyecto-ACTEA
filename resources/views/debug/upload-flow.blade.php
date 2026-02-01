<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Debug Upload Flow - ACTEA</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .status-success { @apply bg-green-100 border-green-500 text-green-800; }
        .status-error { @apply bg-red-100 border-red-500 text-red-800; }
        .status-warning { @apply bg-yellow-100 border-yellow-500 text-yellow-800; }
        pre { @apply text-xs overflow-x-auto; }
    </style>
</head>
<body class="bg-gray-50">
    <div class="container mx-auto px-4 py-8">
        <h1 class="text-4xl font-bold mb-8 text-gray-800">🔍 Debug Upload Flow</h1>
        
        <div class="mb-8 p-6 bg-blue-50 border-2 border-blue-200 rounded-lg">
            <h2 class="text-xl font-bold mb-2">📊 Resumen General</h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-4">
                <div class="bg-white p-4 rounded shadow">
                    <div class="text-2xl font-bold text-blue-600">{{ $results['temp_files']['total_images'] ?? 0 }}</div>
                    <div class="text-sm text-gray-600">Archivos en temp</div>
                </div>
                <div class="bg-white p-4 rounded shadow">
                    <div class="text-2xl font-bold text-green-600">{{ $results['database_resources']['total'] ?? 0 }}</div>
                    <div class="text-sm text-gray-600">Recursos en DB</div>
                </div>
                <div class="bg-white p-4 rounded shadow">
                    <div class="text-2xl font-bold text-purple-600">{{ $results['processed_files']['total_images'] ?? 0 }}</div>
                    <div class="text-sm text-gray-600">Imágenes procesadas</div>
                </div>
                <div class="bg-white p-4 rounded shadow">
                    <div class="text-2xl font-bold text-orange-600">{{ $results['processed_files']['total_pdfs'] ?? 0 }}</div>
                    <div class="text-sm text-gray-600">PDFs procesados</div>
                </div>
            </div>
        </div>

        <!-- Test de Upload -->
        <div class="mb-8 p-6 bg-white border-2 border-gray-200 rounded-lg shadow-lg">
            <h2 class="text-2xl font-bold mb-4">🧪 Test de Upload Simulado</h2>
            <p class="text-gray-600 mb-4">Sube un archivo para probar el flujo completo</p>
            
            <form id="testUploadForm" class="space-y-4">
                <input type="file" id="testFile" accept="image/*" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Probar Upload</button>
            </form>
            
            <div id="testResult" class="mt-4 hidden">
                <h3 class="font-bold text-lg mb-2">Resultado:</h3>
                <div class="bg-gray-100 p-4 rounded">
                    <pre id="testLog"></pre>
                </div>
            </div>
        </div>

        <!-- 1. Configuración de Filesystems -->
        <div class="mb-8 p-6 bg-white border-2 border-gray-200 rounded-lg shadow-lg">
            <h2 class="text-2xl font-bold mb-4">⚙️ 1. Configuración de Filesystems</h2>
            
            <div class="space-y-4">
                <div class="p-4 border-l-4 {{ $results['filesystems']['minio_configured'] ? 'status-success' : 'status-error' }}">
                    <strong>MinIO Principal:</strong> {{ $results['filesystems']['minio_configured'] ? '✓ Configurado' : '✗ No configurado' }}
                    @if($results['filesystems']['minio_configured'])
                        <pre class="mt-2">{{ json_encode($results['filesystems']['minio_config'], JSON_PRETTY_PRINT) }}</pre>
                    @endif
                </div>
                
                <div class="p-4 border-l-4 {{ $results['filesystems']['minio_temp_configured'] ? 'status-success' : 'status-error' }}">
                    <strong>MinIO Temp:</strong> {{ $results['filesystems']['minio_temp_configured'] ? '✓ Configurado' : '✗ No configurado' }}
                    @if($results['filesystems']['minio_temp_configured'])
                        <pre class="mt-2">{{ json_encode($results['filesystems']['minio_temp_config'], JSON_PRETTY_PRINT) }}</pre>
                    @endif
                </div>
            </div>
        </div>

        <!-- 2. Conectividad MinIO -->
        <div class="mb-8 p-6 bg-white border-2 border-gray-200 rounded-lg shadow-lg">
            <h2 class="text-2xl font-bold mb-4">🔌 2. Conectividad con MinIO</h2>
            
            <div class="p-4 border-l-4 {{ $results['minio_connection']['status'] === 'success' ? 'status-success' : 'status-error' }}">
                <strong>Estado:</strong> {{ $results['minio_connection']['message'] ?? 'Error' }}
                @if(isset($results['minio_connection']['write_test']))
                    <div class="mt-2">
                        <div>✓ Escritura: {{ $results['minio_connection']['write_test'] ? 'OK' : 'FALLO' }}</div>
                        <div>✓ Lectura: {{ $results['minio_connection']['read_test'] ? 'OK' : 'FALLO' }}</div>
                    </div>
                @endif
                @if(isset($results['minio_connection']['trace']))
                    <pre class="mt-2 text-red-600">{{ $results['minio_connection']['trace'] }}</pre>
                @endif
            </div>
        </div>

        <!-- 3. Disco minio-temp -->
        <div class="mb-8 p-6 bg-white border-2 border-gray-200 rounded-lg shadow-lg">
            <h2 class="text-2xl font-bold mb-4">📁 3. Disco minio-temp</h2>
            
            <div class="p-4 border-l-4 {{ $results['minio_temp']['status'] === 'success' ? 'status-success' : 'status-error' }}">
                <strong>Estado:</strong> {{ $results['minio_temp']['message'] ?? 'Error' }}
                @if(isset($results['minio_temp']['write_test']))
                    <div class="mt-2">
                        <div>✓ Escritura: {{ $results['minio_temp']['write_test'] ? 'OK' : 'FALLO' }}</div>
                        <div>✓ Lectura: {{ $results['minio_temp']['read_test'] ? 'OK' : 'FALLO' }}</div>
                        <div>✓ Tamaño: {{ $results['minio_temp']['size_test'] ? 'OK' : 'FALLO' }}</div>
                    </div>
                @endif
                @if(isset($results['minio_temp']['trace']))
                    <pre class="mt-2 text-red-600">{{ $results['minio_temp']['trace'] }}</pre>
                @endif
            </div>
        </div>

        <!-- 4. Archivos Temporales -->
        <div class="mb-8 p-6 bg-white border-2 border-gray-200 rounded-lg shadow-lg">
            <h2 class="text-2xl font-bold mb-4">🗂️ 4. Archivos en minio-temp</h2>
            
            <div class="mb-4">
                <strong>Imágenes:</strong> {{ $results['temp_files']['total_images'] ?? 0 }} archivos
                @if(isset($results['temp_files']['images']) && count($results['temp_files']['images']) > 0)
                    <div class="mt-2 overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Archivo</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Tamaño</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Antigüedad</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($results['temp_files']['images'] as $file)
                                    <tr class="{{ $file['age_minutes'] > 60 ? 'bg-yellow-50' : '' }}">
                                        <td class="px-3 py-2 text-sm">{{ $file['path'] }}</td>
                                        <td class="px-3 py-2 text-sm">{{ number_format($file['size'] / 1024, 2) }} KB</td>
                                        <td class="px-3 py-2 text-sm">{{ $file['age_minutes'] }} min</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-gray-500 mt-2">No hay archivos temporales</p>
                @endif
            </div>
            
            <div class="mb-4">
                <strong>PDFs:</strong> {{ $results['temp_files']['total_pdfs'] ?? 0 }} archivos
                @if(isset($results['temp_files']['pdfs']) && count($results['temp_files']['pdfs']) > 0)
                    <div class="mt-2 overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Archivo</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Tamaño</th>
                                    <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Antigüedad</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($results['temp_files']['pdfs'] as $file)
                                    <tr class="{{ $file['age_minutes'] > 60 ? 'bg-yellow-50' : '' }}">
                                        <td class="px-3 py-2 text-sm">{{ $file['path'] }}</td>
                                        <td class="px-3 py-2 text-sm">{{ number_format($file['size'] / 1024, 2) }} KB</td>
                                        <td class="px-3 py-2 text-sm">{{ $file['age_minutes'] }} min</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <!-- 5. Recursos en Base de Datos -->
        <div class="mb-8 p-6 bg-white border-2 border-gray-200 rounded-lg shadow-lg">
            <h2 class="text-2xl font-bold mb-4">💾 5. Recursos en Base de Datos</h2>
            
            <div><strong>Total:</strong> {{ $results['database_resources']['total'] ?? 0 }} recursos</div>
            
            @if(isset($results['database_resources']['recent']) && count($results['database_resources']['recent']) > 0)
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">ID</th>
                                <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Tipo</th>
                                <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Path</th>
                                <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Filename</th>
                                <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Creado</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($results['database_resources']['recent'] as $resource)
                                <tr>
                                    <td class="px-3 py-2 text-sm">{{ $resource['id'] }}</td>
                                    <td class="px-3 py-2 text-sm">{{ $resource['type'] }}</td>
                                    <td class="px-3 py-2 text-sm text-xs">{{ $resource['path'] }}</td>
                                    <td class="px-3 py-2 text-sm">{{ $resource['filename'] }}</td>
                                    <td class="px-3 py-2 text-sm">{{ $resource['created_at'] }} <span class="text-gray-500">({{ $resource['age_minutes'] }} min)</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <!-- 6. Archivos Procesados -->
        <div class="mb-8 p-6 bg-white border-2 border-gray-200 rounded-lg shadow-lg">
            <h2 class="text-2xl font-bold mb-4">✅ 6. Archivos Procesados en MinIO</h2>
            
            <div class="mb-4">
                <strong>Imágenes:</strong> {{ $results['processed_files']['total_images'] ?? 0 }}
                @if(isset($results['processed_files']['images']) && count($results['processed_files']['images']) > 0)
                    <ul class="mt-2 space-y-1">
                        @foreach(array_slice($results['processed_files']['images'], 0, 10) as $file)
                            <li class="text-sm text-gray-600">{{ $file }}</li>
                        @endforeach
                        @if(count($results['processed_files']['images']) > 10)
                            <li class="text-sm text-gray-500">... y {{ count($results['processed_files']['images']) - 10 }} más</li>
                        @endif
                    </ul>
                @endif
            </div>
            
            <div class="mb-4">
                <strong>PDFs:</strong> {{ $results['processed_files']['total_pdfs'] ?? 0 }}
                @if(isset($results['processed_files']['pdfs']) && count($results['processed_files']['pdfs']) > 0)
                    <ul class="mt-2 space-y-1">
                        @foreach(array_slice($results['processed_files']['pdfs'], 0, 10) as $file)
                            <li class="text-sm text-gray-600">{{ $file }}</li>
                        @endforeach
                        @if(count($results['processed_files']['pdfs']) > 10)
                            <li class="text-sm text-gray-500">... y {{ count($results['processed_files']['pdfs']) - 10 }} más</li>
                        @endif
                    </ul>
                @endif
            </div>
        </div>

        <!-- 7. Noticias Recientes -->
        <div class="mb-8 p-6 bg-white border-2 border-gray-200 rounded-lg shadow-lg">
            <h2 class="text-2xl font-bold mb-4">📰 7. Noticias Recientes y sus Recursos</h2>
            
            @if(isset($results['recent_news']['news']) && count($results['recent_news']['news']) > 0)
                @foreach($results['recent_news']['news'] as $news)
                    <div class="mb-4 p-4 bg-gray-50 rounded">
                        <div class="font-bold">{{ $news['title'] }}</div>
                        <div class="text-sm text-gray-600">ID: {{ $news['id'] }} | Creado: {{ $news['created_at'] }} | Recursos: {{ $news['resources_count'] }}</div>
                        
                        @if(count($news['resources']) > 0)
                            <div class="mt-2">
                                @foreach($news['resources'] as $resource)
                                    <div class="text-xs text-gray-700 ml-4">
                                        ➜ {{ $resource['type'] }}: {{ $resource['filename'] }} ({{ $resource['path'] }})
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-sm text-red-600 mt-2">⚠️ Sin recursos vinculados</div>
                        @endif
                    </div>
                @endforeach
            @else
                <p class="text-gray-500">No hay noticias recientes</p>
            @endif
        </div>

        <!-- 8. Logs de Upload -->
        <div class="mb-8 p-6 bg-white border-2 border-gray-200 rounded-lg shadow-lg">
            <h2 class="text-2xl font-bold mb-4">📋 8. Logs de Upload (últimas 100 líneas filtradas)</h2>
            
            @foreach($results['upload_logs']['logs'] as $name => $log)
                <div class="mb-4">
                    <h3 class="font-bold text-lg">{{ ucfirst($name) }}.log</h3>
                    @if(isset($log['status']) && $log['status'] === 'not_found')
                        <p class="text-gray-500">Archivo no encontrado</p>
                    @else
                        <div class="text-xs text-gray-600 mb-2">
                            Tamaño: {{ number_format($log['size'] / 1024, 2) }} KB | 
                            Modificado: {{ $log['modified'] }} |
                            Líneas filtradas: {{ count($log['lines']) }}
                        </div>
                        <div class="bg-gray-900 text-green-400 p-4 rounded overflow-x-auto max-h-96">
                            <pre>@foreach($log['lines'] as $line){{ $line }}@endforeach</pre>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <!-- 9. Permisos y Configuración -->
        <div class="mb-8 p-6 bg-white border-2 border-gray-200 rounded-lg shadow-lg">
            <h2 class="text-2xl font-bold mb-4">🔐 9. Permisos y Configuración</h2>
            
            @foreach($results['permissions']['checks'] as $name => $check)
                <div class="mb-4 p-4 border-l-4 {{ isset($check['writable']) && $check['writable'] ? 'status-success' : (isset($check['exists']) && !$check['exists'] ? 'status-error' : 'status-warning') }}">
                    <strong>{{ ucfirst(str_replace('_', ' ', $name)) }}:</strong>
                    @if(isset($check['path']))
                        <div class="text-sm mt-1">Path: {{ $check['path'] }}</div>
                        @if(isset($check['exists']))
                            <div class="text-sm">Existe: {{ $check['exists'] ? '✓' : '✗' }}</div>
                        @endif
                        @if(isset($check['writable']))
                            <div class="text-sm">Escribible: {{ $check['writable'] ? '✓' : '✗' }}</div>
                        @endif
                    @endif
                    @if(is_array($check) && !isset($check['path']))
                        <pre class="mt-2">{{ json_encode($check, JSON_PRETTY_PRINT) }}</pre>
                    @endif
                </div>
            @endforeach
        </div>

        <!-- Botón para refrescar -->
        <div class="text-center mt-8">
            <a href="{{ url('/debug-upload-flow') }}" class="inline-block px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                🔄 Refrescar Página
            </a>
        </div>
    </div>

    <script>
        // Test de upload simulado
        document.getElementById('testUploadForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const fileInput = document.getElementById('testFile');
            const resultDiv = document.getElementById('testResult');
            const logPre = document.getElementById('testLog');
            
            if (!fileInput.files[0]) {
                alert('Selecciona un archivo');
                return;
            }
            
            const formData = new FormData();
            formData.append('test_file', fileInput.files[0]);
            
            try {
                const response = await fetch('/debug-upload-simulate', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: formData
                });
                
                const data = await response.json();
                
                resultDiv.classList.remove('hidden');
                logPre.textContent = data.log.join('\n');
                
                if (data.error) {
                    logPre.style.color = 'red';
                } else {
                    logPre.style.color = 'green';
                }
            } catch (error) {
                resultDiv.classList.remove('hidden');
                logPre.textContent = 'Error: ' + error.message;
                logPre.style.color = 'red';
            }
        });
    </script>
</body>
</html>
