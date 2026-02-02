{{-- Script de diagnóstico para uploads de Livewire --}}
<script src="{{ asset('js/upload-debug.js') }}"></script>

<script>
    // Verificar configuración de la aplicación
    console.log('🔧 [Config] APP_URL:', '{{ config("app.url") }}');
    console.log('🔧 [Config] ASSET_URL:', '{{ config("app.asset_url") ?? "null" }}');
    console.log('🔧 [Config] Livewire asset_url:', '{{ config("livewire.asset_url") ?? "null" }}');
    console.log('🔧 [Config] Base URL actual:', window.location.origin);
    
    // Verificar que los assets de Filament se carguen
    document.addEventListener('DOMContentLoaded', function() {
        // Verificar scripts de Filament
        const scripts = document.querySelectorAll('script[src]');
        let filamentScripts = [];
        scripts.forEach(script => {
            if (script.src.includes('filament') || script.src.includes('livewire')) {
                filamentScripts.push(script.src);
            }
        });
        
        console.log('📦 [Assets] Scripts de Filament/Livewire cargados:', filamentScripts);
        
        // Verificar que existan inputs de tipo file
        const fileInputs = document.querySelectorAll('input[type="file"]');
        console.log('📁 [Form] Inputs de archivo encontrados:', fileInputs.length);
        
        if (fileInputs.length > 0) {
            console.log('📁 [Form] Detalles de inputs:', Array.from(fileInputs).map(input => ({
                name: input.name,
                accept: input.accept,
                multiple: input.multiple,
                wire: input.getAttribute('wire:model') || input.getAttribute('x-model')
            })));
        }
    });
</script>
