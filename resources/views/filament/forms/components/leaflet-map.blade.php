<div x-data="leafletMap({
    latitude: {{ $getState()['latitude'] ?? 43.03695622 }},
    longitude: {{ $getState()['longitude'] ?? -4.37384605 }},
    formStatePath: '{{ $getStatePath() }}'
})" x-init="initMap()">
    <div id="poi-map-{{ $getId() }}" wire:ignore style="height: 400px; width: 100%; border-radius: 0.5rem;" class="border-2 border-gray-300"></div>
    
    <p class="text-sm text-gray-600 mt-2">
        Haz clic en el mapa para seleccionar la ubicación del punto de interés
    </p>
</div>

@push('scripts')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
function leafletMap(config) {
    return {
        map: null,
        marker: null,
        latitude: config.latitude,
        longitude: config.longitude,
        
        initMap() {
            // Esperar a que el DOM esté listo
            this.$nextTick(() => {
                const mapId = 'poi-map-{{ $getId() }}';
                const mapElement = document.getElementById(mapId);
                
                if (!mapElement) {
                    console.error('Map element not found');
                    return;
                }
                
                // Crear mapa centrado en Alto Campoo con zoom detallado
                this.map = L.map(mapId).setView([this.latitude, this.longitude], 15);
                
                // Agregar capa de OpenStreetMap
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors',
                    maxZoom: 19
                }).addTo(this.map);
                
                // Agregar marcador inicial
                this.marker = L.marker([this.latitude, this.longitude], {
                    draggable: true
                }).addTo(this.map);
                
                // Actualizar coordenadas cuando se arrastra el marcador
                this.marker.on('dragend', (e) => {
                    const position = e.target.getLatLng();
                    this.updateCoordinates(position.lat, position.lng);
                });
                
                // Actualizar coordenadas al hacer clic en el mapa
                this.map.on('click', (e) => {
                    const { lat, lng } = e.latlng;
                    this.marker.setLatLng([lat, lng]);
                    this.updateCoordinates(lat, lng);
                });
            });
        },
        
        updateCoordinates(lat, lng) {
            this.latitude = lat;
            this.longitude = lng;
            
            // Actualizar los campos del formulario
            this.$wire.set('data.latitude', lat.toFixed(8));
            this.$wire.set('data.longitude', lng.toFixed(8));
            
            console.log('Coordinates updated:', { lat, lng });
        }
    }
}
</script>
@endpush
