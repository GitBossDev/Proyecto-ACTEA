<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ActivityCategory;
use App\Models\Faq;
use App\Models\News;
use App\Models\OtherActivity;
use App\Models\PointOfInterest;
use App\Models\Resource;
use App\Models\Route;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder para poblar datos de prototipo de Alto Campoo
 * 
 * Crea datos realistas para demostración al cliente:
 * - 10 Noticias (con imágenes y PDFs)
 * - 10 Rutas (con imagen, GPX, PDF)
 * - 15 FAQs en 4 categorías
 * - 16 Puntos de Interés (con multimedia variado)
 * - 12 Otras Actividades (distribuidas en 4 categorías)
 */
class AltoCampooPrototypeSeeder extends Seeder
{
    private User $admin;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('🏔️  Iniciando seeder de Alto Campoo...');

        // Obtener usuario admin
        $this->admin = User::where('email', 'admin@actea.com')->first();
        
        if (!$this->admin) {
            $this->command->error('❌ Usuario admin no encontrado. Ejecuta AdminUserSeeder primero.');
            return;
        }

        try {
            // Limpiar datos existentes (SOLO para prototipo)
            $this->cleanExistingData();

            // Crear recursos
            $this->command->info('📰 Creando noticias...');
            $this->seedNews();

            $this->command->info('🥾 Creando rutas...');
            $routes = $this->seedRoutes();

            $this->command->info('❓ Creando FAQs...');
            $this->seedFaqs();

            $this->command->info('📍 Creando puntos de interés...');
            $this->seedPointsOfInterest($routes);

            $this->command->info('🏪 Creando otras actividades...');
            $this->seedOtherActivities();

            $this->command->info('✅ Seeder completado exitosamente');
            $this->command->info('📋 Total: 10 noticias, 10 rutas, 15 FAQs, 16 POIs, 12 actividades');
            
        } catch (\Exception $e) {
            $this->command->error('❌ Error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Limpiar datos existentes
     */
    private function cleanExistingData(): void
    {
        $this->command->warn('🗑️  Limpiando datos existentes...');
        
        // Desactivar restricciones de claves foráneas temporalmente
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        
        // Limpiar tablas pivote
        DB::table('point_of_interest_route')->truncate();
        DB::table('point_of_interest_resource')->truncate();
        DB::table('route_resource')->truncate();
        DB::table('news_resource')->truncate();
        DB::table('other_activity_resource')->truncate();
        
        // Limpiar tablas principales
        OtherActivity::truncate();
        PointOfInterest::truncate();
        Route::truncate();
        News::truncate();
        Faq::truncate();
        Resource::truncate();
        
        // Reactivar restricciones de claves foráneas
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }

    /**
     * Parse GPX file to extract route data
     * 
     * @param string $gpxFilename Nombre del archivo GPX (ej: route_01_tres_mares.gpx)
     * @return array Datos extraídos: start_lat, start_lng, distance_km, elevation_positive, elevation_negative, max_altitude, min_altitude
     */
    private function parseGPXFile(string $gpxFilename): array
    {
        // Ruta al archivo GPX en Recursos/
        $gpxPath = base_path("Recursos/routes/gpxs/{$gpxFilename}");
        
        // Valores por defecto si el archivo no existe
        $defaults = [
            'start_latitude' => 43.03000000,
            'start_longitude' => -4.37000000,
            'distance_km' => 5.0,
            'elevation_positive' => 200,
            'elevation_negative' => 200,
            'max_altitude' => 1800,
            'min_altitude' => 1600,
        ];

        if (!file_exists($gpxPath)) {
            $this->command->warn("  ⚠️  Archivo GPX no encontrado: {$gpxFilename}. Usando datos estimados.");
            return $defaults;
        }

        try {
            // Cargar XML del GPX
            $xml = simplexml_load_file($gpxPath);
            if ($xml === false) {
                throw new \Exception("No se pudo parsear el XML");
            }

            // Registrar namespace GPX
            $xml->registerXPathNamespace('gpx', 'http://www.topografix.com/GPX/1/1');
            
            // Obtener todos los trackpoints
            $trackpoints = $xml->xpath('//gpx:trkpt');
            
            if (empty($trackpoints)) {
                throw new \Exception("No se encontraron trackpoints en el GPX");
            }

            // Extraer primer trackpoint para coordenadas de inicio
            $firstPoint = $trackpoints[0];
            $startLat = (float) $firstPoint['lat'];
            $startLng = (float) $firstPoint['lon'];

            // Arrays para almacenar datos
            $elevations = [];
            $coordinates = [];
            
            foreach ($trackpoints as $trkpt) {
                $lat = (float) $trkpt['lat'];
                $lon = (float) $trkpt['lon'];
                $ele = isset($trkpt->ele) ? (float) $trkpt->ele : null;
                
                $coordinates[] = ['lat' => $lat, 'lon' => $lon];
                
                if ($ele !== null) {
                    $elevations[] = $ele;
                }
            }

            // Calcular distancia total usando fórmula de Haversine
            $totalDistance = 0.0;
            for ($i = 0; $i < count($coordinates) - 1; $i++) {
                $totalDistance += $this->haversineDistance(
                    $coordinates[$i]['lat'],
                    $coordinates[$i]['lon'],
                    $coordinates[$i + 1]['lat'],
                    $coordinates[$i + 1]['lon']
                );
            }

            // Calcular ganancias y pérdidas de elevación
            $elevationGain = 0;
            $elevationLoss = 0;
            
            for ($i = 0; $i < count($elevations) - 1; $i++) {
                $diff = $elevations[$i + 1] - $elevations[$i];
                if ($diff > 0) {
                    $elevationGain += $diff;
                } else {
                    $elevationLoss += abs($diff);
                }
            }

            // Calcular altitudes máxima y mínima
            $maxAltitude = !empty($elevations) ? max($elevations) : $defaults['max_altitude'];
            $minAltitude = !empty($elevations) ? min($elevations) : $defaults['min_altitude'];

            $this->command->info("  ✓ GPX parseado: {$gpxFilename} - {$totalDistance}km, +{$elevationGain}m");

            return [
                'start_latitude' => round($startLat, 8),
                'start_longitude' => round($startLng, 8),
                'distance_km' => round($totalDistance, 2),
                'elevation_positive' => round($elevationGain),
                'elevation_negative' => round($elevationLoss),
                'max_altitude' => round($maxAltitude),
                'min_altitude' => round($minAltitude),
            ];

        } catch (\Exception $e) {
            $this->command->warn("  ⚠️  Error al parsear GPX {$gpxFilename}: {$e->getMessage()}");
            return $defaults;
        }
    }

    /**
     * Calcular distancia entre dos puntos GPS usando fórmula de Haversine
     * 
     * @param float $lat1 Latitud punto 1
     * @param float $lon1 Longitud punto 1
     * @param float $lat2 Latitud punto 2
     * @param float $lon2 Longitud punto 2
     * @return float Distancia en kilómetros
     */
    private function haversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371; // Radio de la Tierra en km

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c; // Distancia en km
    }

    /**
     * Crear 10 noticias con fechas únicas y secuenciales
     */
    private function seedNews(): void
    {
        $newsData = [
            [
                'title' => 'Nueva Temporada Verano 2026 en Alto Campoo',
                'title_en' => 'New Summer 2026 Season at Alto Campoo',
                'content' => '<p>Alto Campoo amplía su oferta turística con actividades de verano. Descubre senderismo, ciclismo de montaña y naturaleza en estado puro.</p><p><strong>Novedades:</strong></p><ul><li>7 nuevas rutas señalizadas</li><li>Servicio de alquiler de bicicletas eléctricas</li><li>Visitas guiadas los fines de semana</li><li>Área de picnic renovada</li></ul>',
                'content_en' => '<p>Alto Campoo expands its tourist offer with summer activities. Discover hiking, mountain biking and nature in its purest state.</p><p><strong>New features:</strong></p><ul><li>7 new signposted routes</li><li>Electric bike rental service</li><li>Guided tours on weekends</li><li>Renovated picnic area</li></ul>',
                'has_pdf' => true,
                'image' => 'news_01_verano_2026.jpg',
                'pdf' => 'news_01_programa_verano.pdf',
            ],
            [
                'title' => 'Apertura del Centro de Interpretación de Montaña',
                'title_en' => 'Opening of the Mountain Interpretation Center',
                'content' => '<p>El nuevo Centro de Interpretación abre sus puertas para mostrar la flora, fauna y geología del Parque Natural.</p><p>Horarios: Lunes a Domingo de 10:00 a 18:00h. Entrada gratuita.</p>',
                'content_en' => '<p>The new Interpretation Center opens its doors to showcase the flora, fauna and geology of the Natural Park.</p><p>Hours: Monday to Sunday from 10:00 to 18:00. Free admission.</p>',
                'has_pdf' => false,
                'image' => 'news_02_centro_interpretacion.jpg',
            ],
            [
                'title' => 'Ruta Accesible: Senderismo para Todos',
                'title_en' => 'Accessible Route: Hiking for Everyone',
                'content' => '<p>Inauguramos la primera ruta totalmente accesible de 2.5 km adaptada para sillas de ruedas y personas con movilidad reducida.</p><p>La ruta cuenta con:</p><ul><li>Pavimento firme y liso</li><li>Áreas de descanso cada 500m</li><li>Paneles informativos en braille</li><li>Zona de observación de aves</li></ul>',
                'content_en' => '<p>We inaugurate the first fully accessible 2.5 km route adapted for wheelchairs and people with reduced mobility.</p><p>The route features:</p><ul><li>Firm and smooth pavement</li><li>Rest areas every 500m</li><li>Information panels in braille</li><li>Bird watching area</li></ul>',
                'has_pdf' => true,
                'image' => 'news_03_ruta_accesible.jpg',
                'pdf' => 'news_03_guia_accesibilidad.pdf',
            ],
            [
                'title' => 'Festival de Montaña Alto Campoo 2026',
                'title_en' => 'Alto Campoo Mountain Festival 2026',
                'content' => '<p>Del 15 al 17 de junio se celebrará el II Festival de Montaña con actividades para toda la familia.</p><p><strong>Programa:</strong></p><ul><li>Proyección de documentales</li><li>Charlas con alpinistas profesionales</li><li>Talleres de fotografía de naturaleza</li><li>Conciertos al aire libre</li><li>Feria de productos locales</li></ul>',
                'content_en' => '<p>From June 15 to 17, the II Mountain Festival will be held with activities for the whole family.</p><p><strong>Program:</strong></p><ul><li>Documentary screenings</li><li>Talks with professional mountaineers</li><li>Nature photography workshops</li><li>Outdoor concerts</li><li>Local products fair</li></ul>',
                'has_pdf' => true,
                'image' => 'news_04_festival_montana.jpg',
                'pdf' => 'news_04_programa_festival.pdf',
            ],
            [
                'title' => 'Observación de Estrellas: Noches de Astronomía',
                'title_en' => 'Stargazing: Astronomy Nights',
                'content' => '<p>Aprovecha los cielos despejados de Alto Campoo para observar las estrellas. Todos los viernes de julio y agosto.</p><p>Incluye telescopios profesionales y guía especializado. Reserva previa obligatoria.</p>',
                'content_en' => '<p>Take advantage of Alto Campoo\'s clear skies to observe the stars. Every Friday in July and August.</p><p>Includes professional telescopes and specialized guide. Prior reservation required.</p>',
                'has_pdf' => false,
                'image' => 'news_05_astronomia.jpg',
            ],
            [
                'title' => 'Nueva Aplicación Móvil de Rutas',
                'title_en' => 'New Mobile Routes Application',
                'content' => '<p>Descarga nuestra nueva app gratuita con mapas offline, GPS integrado y audio-guías de las rutas.</p><p>Disponible para iOS y Android. Incluye:</p><ul><li>7 rutas detalladas</li><li>Puntos de interés geolocalizados</li><li>Alertas meteorológicas</li><li>Compartir ubicación en tiempo real</li></ul>',
                'content_en' => '<p>Download our new free app with offline maps, integrated GPS and audio guides of the routes.</p><p>Available for iOS and Android. Includes:</p><ul><li>7 detailed routes</li><li>Geolocated points of interest</li><li>Weather alerts</li><li>Share location in real time</li></ul>',
                'has_pdf' => false,
                'image' => 'news_06_app_movil.jpg',
            ],
            [
                'title' => 'Campamento de Verano para Niños 2026',
                'title_en' => 'Summer Camp for Kids 2026',
                'content' => '<p>Semanas de aventura para niños de 8 a 14 años. Actividades de educación ambiental y deportes de montaña.</p><p><strong>Fechas disponibles:</strong></p><ul><li>1-7 de julio</li><li>8-14 de julio</li><li>15-21 de julio</li><li>22-28 de julio</li></ul><p>Plazas limitadas. Inscripción abierta hasta el 15 de junio.</p>',
                'content_en' => '<p>Adventure weeks for children aged 8 to 14. Environmental education activities and mountain sports.</p><p><strong>Available dates:</strong></p><ul><li>July 1-7</li><li>July 8-14</li><li>July 15-21</li><li>July 22-28</li></ul><p>Limited places. Registration open until June 15.</p>',
                'has_pdf' => true,
                'image' => 'news_07_campamento_ninos.jpg',
                'pdf' => 'news_07_inscripcion_campamento.pdf',
            ],
            [
                'title' => 'Gastronomía de Montaña: Nueva Ruta del Sabor',
                'title_en' => 'Mountain Gastronomy: New Flavor Route',
                'content' => '<p>Descubre los productos locales de Cantabria a través de nuestra ruta gastronómica.</p><p>Visita queserías, degustaciones de miel artesanal y talleres de cocina tradicional. Todos los sábados de verano.</p>',
                'content_en' => '<p>Discover the local products of Cantabria through our gastronomic route.</p><p>Visit cheese factories, artisan honey tastings and traditional cooking workshops. Every Saturday in summer.</p>',
                'has_pdf' => false,
                'image' => 'news_08_gastronomia.jpg',
            ],
            [
                'title' => 'Mejoras en Infraestructura: Aparcamientos y Servicios',
                'title_en' => 'Infrastructure Improvements: Parking and Services',
                'content' => '<p>Finalizadas las obras de ampliación del aparcamiento principal y mejora de servicios.</p><p><strong>Nuevas instalaciones:</strong></p><ul><li>200 plazas de aparcamiento adicionales</li><li>Punto de carga para vehículos eléctricos</li><li>Servicios higiénicos renovados</li><li>Área de lavado de equipamiento</li><li>Wi-Fi gratuito en zona de servicios</li></ul>',
                'content_en' => '<p>Completed works for expansion of main parking and service improvements.</p><p><strong>New facilities:</strong></p><ul><li>200 additional parking spaces</li><li>Charging point for electric vehicles</li><li>Renovated restrooms</li><li>Equipment washing area</li><li>Free Wi-Fi in service area</li></ul>',
                'has_pdf' => false,
                'image' => 'news_09_infraestructura.jpg',
            ],
            [
                'title' => 'Alto Campoo Obtiene Certificación de Turismo Sostenible',
                'title_en' => 'Alto Campoo Obtains Sustainable Tourism Certification',
                'content' => '<p>Orgullosos de anunciar que hemos obtenido la certificación Biosphere Responsible Tourism.</p><p>Este reconocimiento avala nuestro compromiso con:</p><ul><li>Gestión responsable de residuos</li><li>Uso de energías renovables</li><li>Conservación del entorno natural</li><li>Apoyo a la economía local</li><li>Educación ambiental</li></ul>',
                'content_en' => '<p>Proud to announce that we have obtained the Biosphere Responsible Tourism certification.</p><p>This recognition endorses our commitment to:</p><ul><li>Responsible waste management</li><li>Use of renewable energies</li><li>Conservation of natural environment</li><li>Support for local economy</li><li>Environmental education</li></ul>',
                'has_pdf' => true,
                'image' => 'news_10_certificacion.jpg',
                'pdf' => 'news_10_certificacion_sostenible.pdf',
            ],
        ];

        // Generar fechas únicas: empezar hace 60 días y distribuir cada 6 días
        $baseDate = now()->subDays(60);
        
        foreach ($newsData as $index => $data) {
            // Calcular fecha única para cada noticia (60, 54, 48, 42... días atrás)
            $publishedAt = $baseDate->copy()->addDays($index * 6);
            
            $news = News::create([
                'title' => $data['title'],
                'title_en' => $data['title_en'],
                'slug' => \Illuminate\Support\Str::slug($data['title']),
                'content' => $data['content'],
                'content_en' => $data['content_en'],
                'status' => 'publicado',
                'published_at' => $publishedAt,
                'user_id' => $this->admin->id,
            ]);

            // Crear recurso de imagen
            $imageResource = Resource::create([
                'filename' => $data['image'],
                'path' => "news/images/{$data['image']}",
                'type' => 'image',
                'mime_type' => 'image/jpeg',
                'size' => rand(500000, 2000000),
                'user_id' => $this->admin->id,
            ]);

            // Asociar imagen como principal
            $news->resources()->attach($imageResource->id, [
                'type' => 'main', // news_resource solo tiene: type (main/gallery/pdf)
            ]);

            // Crear recurso PDF si aplica
            if ($data['has_pdf'] && isset($data['pdf'])) {
                $pdfResource = Resource::create([
                    'filename' => $data['pdf'],
                    'path' => "news/pdfs/{$data['pdf']}",
                    'type' => 'document',
                    'mime_type' => 'application/pdf',
                    'size' => rand(100000, 500000),
                    'user_id' => $this->admin->id,
                ]);

                $news->resources()->attach($pdfResource->id, [
                    'type' => 'pdf', // news_resource solo tiene: type
                ]);
            }

            $this->command->info("  ✓ Noticia creada: {$data['title']}");
        }
    }

    /**
     * Crear 10 rutas con datos extraídos de archivos GPX
     */
    private function seedRoutes(): array
    {
        $routesData = [
            [
                'name' => 'Ruta Circular Pico Tres Mares',
                'description' => '<p>Ascenso al emblemático Pico Tres Mares (2.175m), desde donde nacen tres vertientes fluviales.</p><p><strong>Características:</strong></p><ul><li>Desnivel: +850m</li><li>Vistas panorámicas espectaculares</li><li>Observación de fauna de alta montaña</li><li>Paso por el refugio de Cebolleda</li></ul>',
                'description_en' => '<p>Ascent to the emblematic Pico Tres Mares (2,175m), from where three river basins originate.</p><p><strong>Features:</strong></p><ul><li>Elevation gain: +850m</li><li>Spectacular panoramic views</li><li>High mountain wildlife observation</li><li>Pass through Cebolleda refuge</li></ul>',
                'duration_minutes' => 280,
                'difficulty' => 'dificil',
                'google_maps_url' => 'https://maps.app.goo.gl/cH82au4NWjcXDjG87',
                'image' => 'route_01_tres_mares.jpg',
                'gpx' => 'route_01_tres_mares.gpx',
                'pdf' => 'route_01_tres_mares_guia.pdf',
            ],
            [
                'name' => 'Sendero del Río Híjar',
                'description' => '<p>Ruta tranquila siguiendo el curso del río Híjar a través de bosques de hayas y robledales.</p><p>Perfecta para familias con niños. Área de picnic en el km 3.</p>',
                'description_en' => '<p>Quiet route following the course of the Híjar river through beech and oak forests.</p><p>Perfect for families with children. Picnic area at km 3.</p>',
                'duration_minutes' => 150,
                'difficulty' => 'facil',
                'google_maps_url' => 'https://maps.app.goo.gl/cH82au4NWjcXDjG87',
                'image' => 'route_02_rio_hijar.jpg',
                'gpx' => 'route_02_rio_hijar.gpx',
                'pdf' => 'route_02_rio_hijar_guia.pdf',
            ],
            [
                'name' => 'Ruta de los Miradores',
                'description' => '<p>Seis miradores naturales con vistas al valle de Campoo y los Picos de Europa.</p><p><strong>Puntos destacados:</strong></p><ul><li>Mirador del Águila (km 2)</li><li>Balcón de Cantabria (km 5)</li><li>Mirador de las Nieves (km 8)</li></ul>',
                'description_en' => '<p>Six natural viewpoints with views of the Campoo valley and the Picos de Europa.</p><p><strong>Highlights:</strong></p><ul><li>Eagle Viewpoint (km 2)</li><li>Cantabria Balcony (km 5)</li><li>Snow Viewpoint (km 8)</li></ul>',
                'duration_minutes' => 210,
                'difficulty' => 'moderada',
                'google_maps_url' => 'https://maps.app.goo.gl/cH82au4NWjcXDjG87',
                'image' => 'route_03_miradores.jpg',
                'gpx' => 'route_03_miradores.gpx',
                'pdf' => 'route_03_miradores_guia.pdf',
            ],
            [
                'name' => 'Ascenso al Cuchillón',
                'description' => '<p>Ruta exigente hasta la cima del Cuchillón (2.174m), segunda cumbre más alta de la zona.</p><p>Recomendado para senderistas experimentados. Mejor época: junio a octubre.</p>',
                'description_en' => '<p>Demanding route to the summit of Cuchillón (2,174m), second highest peak in the area.</p><p>Recommended for experienced hikers. Best season: June to October.</p>',
                'distance_km' => 14.3,
                'duration_minutes' => 340,
                'difficulty' => 'dificil',
                'elevation_positive' => 920,
                'elevation_negative' => 920,
                'max_altitude' => 2174,
                'min_altitude' => 1650,
                'start_latitude' => 43.02567890,
                'start_longitude' => -4.35987654,
                'google_maps_url' => 'https://maps.app.goo.gl/cH82au4NWjcXDjG87',
                'image' => 'route_04_cuchillon.jpg',
                'gpx' => 'route_04_cuchillon.gpx',
                'pdf' => 'route_04_cuchillon_guia.pdf',
            ],
            [
                'name' => 'Paseo Botánico de Brañavieja',
                'description' => '<p>Ruta educativa con paneles informativos sobre flora de alta montaña.</p><p>Incluye:</p><ul><li>60 especies identificadas</li><li>Jardín de plantas autóctonas</li><li>Zona de observación de mariposas</li><li>Accesible para sillas de ruedas</li></ul>',
                'description_en' => '<p>Educational route with information panels about high mountain flora.</p><p>Includes:</p><ul><li>60 identified species</li><li>Native plant garden</li><li>Butterfly watching area</li><li>Wheelchair accessible</li></ul>',
                'distance_km' => 4.2,
                'duration_minutes' => 90,
                'difficulty' => 'facil',
                'elevation_positive' => 45,
                'elevation_negative' => 45,
                'max_altitude' => 1680,
                'min_altitude' => 1650,
                'start_latitude' => 43.03678901,
                'start_longitude' => -4.36543210,
                'google_maps_url' => 'https://maps.app.goo.gl/cH82au4NWjcXDjG87',
                'image' => 'route_05_botanico.jpg',
                'gpx' => 'route_05_botanico.gpx',
                'pdf' => 'route_05_botanico_guia.pdf',
            ],
            [
                'name' => 'Travesía de las Lagunas Glaciares',
                'description' => '<p>Ruta espectacular visitando tres lagunas de origen glaciar rodeadas de picos.</p><p><strong>Lagunas:</strong></p><ul><li>Laguna de Fuentes Carrionas</li><li>Laguna de la Cueva</li><li>Laguna del Pozo</li></ul><p>Ideal para fotografía de paisaje.</p>',
                'description_en' => '<p>Spectacular route visiting three glacial lakes surrounded by peaks.</p><p><strong>Lakes:</strong></p><ul><li>Fuentes Carrionas Lake</li><li>Cueva Lake</li><li>Pozo Lake</li></ul><p>Ideal for landscape photography.</p>',
                'distance_km' => 16.7,
                'duration_minutes' => 380,
                'difficulty' => 'dificil',
                'elevation_positive' => 1050,
                'elevation_negative' => 1050,
                'max_altitude' => 2200,
                'min_altitude' => 1650,
                'start_latitude' => 43.04123456,
                'start_longitude' => -4.37654321,
                'google_maps_url' => 'https://maps.app.goo.gl/cH82au4NWjcXDjG87',
                'image' => 'route_06_lagunas.jpg',
                'gpx' => 'route_06_lagunas.gpx',
                'pdf' => 'route_06_lagunas_guia.pdf',
            ],
            [
                'name' => 'Ruta Interpretativa del Bosque',
                'description' => '<p>Sendero circular por bosques centenarios de hayas con guía interpretativa.</p><p>Duración: 2h 30min. Apto para todos los públicos. Salidas guiadas los domingos a las 11:00h.</p>',
                'description_en' => '<p>Circular trail through century-old beech forests with interpretive guide.</p><p>Duration: 2h 30min. Suitable for all audiences. Guided tours on Sundays at 11:00.</p>',
                'distance_km' => 6.3,
                'duration_minutes' => 150,
                'difficulty' => 'facil',
                'elevation_positive' => 210,
                'elevation_negative' => 210,
                'max_altitude' => 1750,
                'min_altitude' => 1650,
                'start_latitude' => 43.02987654,
                'start_longitude' => -4.38765432,
                'google_maps_url' => 'https://maps.app.goo.gl/cH82au4NWjcXDjG87',
                'image' => 'route_07_bosque.jpg',
                'gpx' => 'route_07_bosque.gpx',
                'pdf' => 'route_07_bosque_guia.pdf',
            ],
            [
                'name' => 'Sendero de Las Hoyas',
                'description' => '<p>Ruta que atraviesa las praderas de alta montaña conocidas como "Las Hoyas".</p><p><strong>Características:</strong></p><ul><li>Terreno llano ideal para familias</li><li>Observación de ganado en libertad</li><li>Vistas al Pico Bóveda</li><li>Mejor época: primavera y verano</li></ul>',
                'description_en' => '<p>Route through high mountain meadows known as "Las Hoyas".</p><p><strong>Features:</strong></p><ul><li>Flat terrain ideal for families</li><li>Observation of free-range livestock</li><li>Views of Pico Bóveda</li><li>Best season: spring and summer</li></ul>',
                'distance_km' => 7.8,
                'duration_minutes' => 165,
                'difficulty' => 'facil',
                'elevation_positive' => 220,
                'elevation_negative' => 220,
                'max_altitude' => 1780,
                'min_altitude' => 1650,
                'start_latitude' => 43.03234567,
                'start_longitude' => -4.37891234,
                'google_maps_url' => 'https://maps.app.goo.gl/cH82au4NWjcXDjG87',
                'image' => 'route_08_las_hoyas.jpg',
                'gpx' => 'route_08_las_hoyas.gpx',
                'pdf' => 'route_08_las_hoyas_guia.pdf',
            ],
            [
                'name' => 'Ruta del Acebal de Abiada',
                'description' => '<p>Descubre el único bosque de acebos (Ilex aquifolium) de la zona, especie protegida y en peligro.</p><p>Ruta circular con interpretación ambiental. Incluye:</p><ul><li>60 acebos centenarios catalogados</li><li>Sendero adaptado con pasarelas</li><li>Paneles informativos</li><li>Zona de observación de aves</li></ul>',
                'description_en' => '<p>Discover the only holly forest (Ilex aquifolium) in the area, a protected and endangered species.</p><p>Circular route with environmental interpretation. Includes:</p><ul><li>60 cataloged century-old hollies</li><li>Adapted path with walkways</li><li>Information panels</li><li>Bird watching area</li></ul>',
                'distance_km' => 5.2,
                'duration_minutes' => 120,
                'difficulty' => 'facil',
                'elevation_positive' => 150,
                'elevation_negative' => 150,
                'max_altitude' => 1720,
                'min_altitude' => 1650,
                'start_latitude' => 43.03567890,
                'start_longitude' => -4.36012345,
                'google_maps_url' => 'https://maps.app.goo.gl/cH82au4NWjcXDjG87',
                'image' => 'route_09_acebal.jpg',
                'gpx' => 'route_09_acebal.gpx',
                'pdf' => 'route_09_acebal_guia.pdf',
            ],
            [
                'name' => 'Ascenso al Pico Bóveda',
                'description' => '<p>Ruta exigente hasta la cumbre del Pico Bóveda (2.083m), con vistas privilegiadas de la Cordillera Cantábrica.</p><p><strong>Exigencias:</strong></p><ul><li>Desnivel acumulado de +780m</li><li>Paso por collados expuestos</li><li>Recomendado para montañeros expertos</li><li>Evitar en condiciones de viento fuerte</li></ul>',
                'description_en' => '<p>Demanding route to the summit of Pico Bóveda (2,083m), with privileged views of the Cantabrian Mountains.</p><p><strong>Requirements:</strong></p><ul><li>Accumulated elevation gain of +780m</li><li>Passage through exposed passes</li><li>Recommended for expert mountaineers</li><li>Avoid in strong wind conditions</li></ul>',
                'distance_km' => 12.5,
                'duration_minutes' => 310,
                'difficulty' => 'dificil',
                'elevation_positive' => 780,
                'elevation_negative' => 780,
                'max_altitude' => 2083,
                'min_altitude' => 1650,
                'start_latitude' => 43.02678901,
                'start_longitude' => -4.38234567,
                'google_maps_url' => 'https://maps.app.goo.gl/cH82au4NWjcXDjG87',
                'image' => 'route_10_pico_boveda.jpg',
                'gpx' => 'route_10_pico_boveda.gpx',
                'pdf' => 'route_10_pico_boveda_guia.pdf',
            ],
        ];

        $routes = [];
        foreach ($routesData as $data) {
            // Parsear archivo GPX para obtener datos reales
            $gpxData = $this->parseGPXFile($data['gpx']);
            
            $route = Route::create([
                'name' => $data['name'],
                'slug' => \Illuminate\Support\Str::slug($data['name']),
                'description' => $data['description'],
                'description_en' => $data['description_en'],
                'distance_km' => $gpxData['distance_km'],
                'duration_minutes' => $data['duration_minutes'],
                'difficulty' => $data['difficulty'],
                'elevation_positive' => $gpxData['elevation_positive'],
                'elevation_negative' => $gpxData['elevation_negative'],
                'max_altitude' => $gpxData['max_altitude'],
                'min_altitude' => $gpxData['min_altitude'],
                'start_latitude' => $gpxData['start_latitude'],
                'start_longitude' => $gpxData['start_longitude'],
                'google_maps_url' => $data['google_maps_url'],
                'views_count' => rand(100, 1500),
                'status' => 'publicado',
                'user_id' => $this->admin->id,
            ]);

            // Imagen hero
            $imageResource = Resource::create([
                'filename' => $data['image'],
                'path' => "routes/images/{$data['image']}",
                'type' => 'image',
                'mime_type' => 'image/jpeg',
                'size' => rand(800000, 2500000),
                'user_id' => $this->admin->id,
            ]);
            $route->resources()->attach($imageResource->id, ['type' => 'hero', 'order' => 1]);

            // Archivo GPX
            $gpxResource = Resource::create([
                'filename' => $data['gpx'],
                'path' => "routes/gpxs/{$data['gpx']}",
                'type' => 'gpx',
                'mime_type' => 'application/gpx+xml',
                'size' => rand(50000, 150000),
                'user_id' => $this->admin->id,
            ]);
            $route->resources()->attach($gpxResource->id, ['type' => 'gpx', 'order' => 2]);

            // Archivo PDF
            $pdfResource = Resource::create([
                'filename' => $data['pdf'],
                'path' => "routes/pdfs/{$data['pdf']}",
                'type' => 'document',
                'mime_type' => 'application/pdf',
                'size' => rand(200000, 800000),
                'user_id' => $this->admin->id,
            ]);
            $route->resources()->attach($pdfResource->id, ['type' => 'pdf', 'order' => 3]);

            $routes[] = $route;
            $this->command->info("  ✓ Ruta creada: {$data['name']}");
        }

        return $routes;
    }

    /**
     * Crear 15 FAQs en 4 categorías
     */
    private function seedFaqs(): void
    {
        $faqsData = [
            // Categoría: Información General
            [
                'category' => 'Información General',
                'category_en' => 'General Information',
                'category_order' => 1,
                'question' => '¿Dónde está ubicado Alto Campoo?',
                'question_en' => 'Where is Alto Campoo located?',
                'answer' => '<p>Alto Campoo se encuentra en el sur de Cantabria, en el límite con Palencia. A 28 km de Reinosa por la CA-183.</p><p><strong>Coordenadas:</strong> 43.0315° N, -4.3708° W</p>',
                'answer_en' => '<p>Alto Campoo is located in southern Cantabria, on the border with Palencia. 28 km from Reinosa via CA-183.</p><p><strong>Coordinates:</strong> 43.0315° N, -4.3708° W</p>',
                'order' => 1,
            ],
            [
                'category' => 'Información General',
                'category_en' => 'General Information',
                'category_order' => 1,
                'question' => '¿Cuál es el mejor momento para visitar?',
                'question_en' => 'What is the best time to visit?',
                'answer' => '<p>Alto Campoo es un destino de 4 estaciones:</p><ul><li><strong>Invierno:</strong> Esquí y deportes de nieve</li><li><strong>Primavera:</strong> Flora en floración y temperaturas suaves</li><li><strong>Verano:</strong> Senderismo y actividades al aire libre</li><li><strong>Otoño:</strong> Colores espectaculares del bosque</li></ul>',
                'answer_en' => '<p>Alto Campoo is a 4-season destination:</p><ul><li><strong>Winter:</strong> Skiing and snow sports</li><li><strong>Spring:</strong> Blooming flora and mild temperatures</li><li><strong>Summer:</strong> Hiking and outdoor activities</li><li><strong>Fall:</strong> Spectacular forest colors</li></ul>',
                'order' => 2,
            ],
            [
                'category' => 'Información General',
                'category_en' => 'General Information',
                'category_order' => 1,
                'question' => '¿Hay servicios disponibles en Alto Campoo?',
                'question_en' => 'Are there services available at Alto Campoo?',
                'answer' => '<p>Sí, disponemos de:</p><ul><li>Aparcamiento (capacidad 500 vehículos)</li><li>Servicios higiénicos</li><li>Cafetería/restaurante</li><li>Tienda de equipamiento</li><li>Punto de información turística</li><li>Wi-Fi gratuito</li></ul>',
                'answer_en' => '<p>Yes, we have:</p><ul><li>Parking (capacity 500 vehicles)</li><li>Restrooms</li><li>Cafeteria/restaurant</li><li>Equipment shop</li><li>Tourist information point</li><li>Free Wi-Fi</li></ul>',
                'order' => 3,
            ],
            [
                'category' => 'Información General',
                'category_en' => 'General Information',
                'category_order' => 1,
                'question' => '¿Se admiten mascotas?',
                'question_en' => 'Are pets allowed?',
                'answer' => '<p>Sí, las mascotas son bienvenidas siempre que vayan con correa y bajo supervisión. Recordamos la importancia de recoger los excrementos.</p><p><strong>Nota:</strong> En algunas zonas del Parque Natural pueden aplicarse restricciones temporales.</p>',
                'answer_en' => '<p>Yes, pets are welcome as long as they are on a leash and supervised. We remind you of the importance of picking up waste.</p><p><strong>Note:</strong> Some areas of the Natural Park may have temporary restrictions.</p>',
                'order' => 4,
            ],

            // Categoría: Rutas y Senderismo
            [
                'category' => 'Rutas y Senderismo',
                'category_en' => 'Routes and Hiking',
                'category_order' => 2,
                'question' => '¿Necesito experiencia para hacer las rutas?',
                'question_en' => 'Do I need experience to do the routes?',
                'answer' => '<p>Tenemos rutas para todos los niveles:</p><ul><li><strong>Fácil:</strong> Sin experiencia previa necesaria</li><li><strong>Moderada:</strong> Condición física básica</li><li><strong>Difícil:</strong> Experiencia en montaña y buena forma física</li></ul><p>Consulta la descripción de cada ruta antes de comenzar.</p>',
                'answer_en' => '<p>We have routes for all levels:</p><ul><li><strong>Easy:</strong> No previous experience needed</li><li><strong>Moderate:</strong> Basic physical condition</li><li><strong>Difficult:</strong> Mountain experience and good fitness</li></ul><p>Check the description of each route before starting.</p>',
                'order' => 1,
            ],
            [
                'category' => 'Rutas y Senderismo',
                'category_en' => 'Routes and Hiking',
                'category_order' => 2,
                'question' => '¿Las rutas están señalizadas?',
                'question_en' => 'Are the routes signposted?',
                'answer' => '<p>Sí, todas nuestras rutas están señalizadas con:</p><ul><li>Postes direccionales en cruces</li><li>Marcas de pintura en rocas/árboles</li><li>Paneles informativos en puntos clave</li><li>Códigos QR para información adicional</li></ul>',
                'answer_en' => '<p>Yes, all our routes are signposted with:</p><ul><li>Directional posts at junctions</li><li>Paint marks on rocks/trees</li><li>Information panels at key points</li><li>QR codes for additional information</li></ul>',
                'order' => 2,
            ],
            [
                'category' => 'Rutas y Senderismo',
                'category_en' => 'Routes and Hiking',
                'category_order' => 2,
                'question' => '¿Qué equipo necesito para senderismo?',
                'question_en' => 'What equipment do I need for hiking?',
                'answer' => '<p><strong>Equipo básico recomendado:</strong></p><ul><li>Botas de montaña con buen agarre</li><li>Ropa transpirable e impermeable</li><li>Mochila de 20-30L</li><li>Agua (mínimo 1.5L)</li><li>Protección solar y gorra</li><li>Botiquín básico</li><li>Móvil cargado</li><li>Mapa o GPS</li></ul>',
                'answer_en' => '<p><strong>Recommended basic equipment:</strong></p><ul><li>Mountain boots with good grip</li><li>Breathable and waterproof clothing</li><li>20-30L backpack</li><li>Water (minimum 1.5L)</li><li>Sun protection and hat</li><li>Basic first aid kit</li><li>Charged mobile phone</li><li>Map or GPS</li></ul>',
                'order' => 3,
            ],
            [
                'category' => 'Rutas y Senderismo',
                'category_en' => 'Routes and Hiking',
                'category_order' => 2,
                'question' => '¿Puedo hacer las rutas solo o es mejor en grupo?',
                'question_en' => 'Can I do the routes alone or is it better in a group?',
                'answer' => '<p>Ambas opciones son válidas:</p><ul><li><strong>Solo:</strong> Rutas fáciles y moderadas bien señalizadas</li><li><strong>Grupo:</strong> Recomendado para rutas difíciles</li><li><strong>Guía:</strong> Disponible los fines de semana (reserva previa)</li></ul><p>Siempre informa a alguien de tu ruta planificada.</p>',
                'answer_en' => '<p>Both options are valid:</p><ul><li><strong>Solo:</strong> Well-signposted easy and moderate routes</li><li><strong>Group:</strong> Recommended for difficult routes</li><li><strong>Guide:</strong> Available on weekends (prior booking)</li></ul><p>Always inform someone of your planned route.</p>',
                'order' => 4,
            ],

            // Categoría: Seguridad
            [
                'category' => 'Seguridad',
                'category_en' => 'Safety',
                'category_order' => 3,
                'question' => '¿Qué hago en caso de emergencia?',
                'question_en' => 'What do I do in case of emergency?',
                'answer' => '<p><strong>Teléfonos de emergencia:</strong></p><ul><li>112 - Emergencias generales</li><li>062 - Guardia Civil (Rescate de montaña)</li></ul><p>Proporciona tu ubicación exacta (coordenadas GPS si es posible) y describe la situación.</p>',
                'answer_en' => '<p><strong>Emergency phones:</strong></p><ul><li>112 - General emergencies</li><li>062 - Civil Guard (Mountain rescue)</li></ul><p>Provide your exact location (GPS coordinates if possible) and describe the situation.</p>',
                'order' => 1,
            ],
            [
                'category' => 'Seguridad',
                'category_en' => 'Safety',
                'category_order' => 3,
                'question' => '¿Cómo consulto el estado meteorológico?',
                'question_en' => 'How do I check the weather conditions?',
                'answer' => '<p>Consulta siempre el tiempo antes de salir:</p><ul><li>AEMET (Agencia Estatal de Meteorología)</li><li>Nuestra app móvil (alertas en tiempo real)</li><li>Panel informativo en la estación base</li></ul><p><strong>Importante:</strong> El tiempo en montaña puede cambiar rápidamente.</p>',
                'answer_en' => '<p>Always check the weather before leaving:</p><ul><li>AEMET (State Meteorological Agency)</li><li>Our mobile app (real-time alerts)</li><li>Information panel at base station</li></ul><p><strong>Important:</strong> Mountain weather can change rapidly.</p>',
                'order' => 2,
            ],
            [
                'category' => 'Seguridad',
                'category_en' => 'Safety',
                'category_order' => 3,
                'question' => '¿Hay cobertura móvil en las rutas?',
                'question_en' => 'Is there mobile coverage on the routes?',
                'answer' => '<p>La cobertura es variable:</p><ul><li>Zonas bajas: Cobertura buena (3G/4G)</li><li>Zonas medias: Cobertura intermitente</li><li>Cumbres: Cobertura limitada o nula</li></ul><p>Descarga mapas offline antes de salir.</p>',
                'answer_en' => '<p>Coverage is variable:</p><ul><li>Low areas: Good coverage (3G/4G)</li><li>Middle zones: Intermittent coverage</li><li>Summits: Limited or no coverage</li></ul><p>Download offline maps before leaving.</p>',
                'order' => 3,
            ],
            [
                'category' => 'Seguridad',
                'category_en' => 'Safety',
                'category_order' => 3,
                'question' => '¿Qué fauna puedo encontrar?',
                'question_en' => 'What wildlife can I encounter?',
                'answer' => '<p>Fauna habitual de la zona:</p><ul><li>Rebecos y ciervos</li><li>Águilas y buitres</li><li>Zorros y tejones</li></ul><p><strong>Recomendaciones:</strong></p><ul><li>Observa sin acercarte</li><li>No alimentes a los animales</li><li>Mantén distancia de seguridad</li></ul>',
                'answer_en' => '<p>Common fauna in the area:</p><ul><li>Chamois and deer</li><li>Eagles and vultures</li><li>Foxes and badgers</li></ul><p><strong>Recommendations:</strong></p><ul><li>Observe without approaching</li><li>Do not feed animals</li><li>Maintain safe distance</li></ul>',
                'order' => 4,
            ],

            // Categoría: Acceso y Transporte
            [
                'category' => 'Acceso y Transporte',
                'category_en' => 'Access and Transport',
                'category_order' => 4,
                'question' => '¿Cómo llegar a Alto Campoo?',
                'question_en' => 'How to get to Alto Campoo?',
                'answer' => '<p><strong>En coche:</strong></p><ul><li>Desde Santander: 110 km (1h 30min)</li><li>Desde Bilbao: 150 km (2h)</li><li>Desde Valladolid: 180 km (2h 15min)</li></ul><p><strong>Transporte público:</strong> Autobús desde Reinosa (horarios en web).</p>',
                'answer_en' => '<p><strong>By car:</strong></p><ul><li>From Santander: 110 km (1h 30min)</li><li>From Bilbao: 150 km (2h)</li><li>From Valladolid: 180 km (2h 15min)</li></ul><p><strong>Public transport:</strong> Bus from Reinosa (schedules on website).</p>',
                'order' => 1,
            ],
            [
                'category' => 'Acceso y Transporte',
                'category_en' => 'Access and Transport',
                'category_order' => 4,
                'question' => '¿El aparcamiento es gratuito?',
                'question_en' => 'Is parking free?',
                'answer' => '<p>Sí, el aparcamiento es completamente gratuito.</p><p>Disponemos de:</p><ul><li>500 plazas</li><li>Puntos de carga para vehículos eléctricos</li><li>Zona reservada para minusválidos</li><li>Área para autocaravanas</li></ul>',
                'answer_en' => '<p>Yes, parking is completely free.</p><p>We have:</p><ul><li>500 spaces</li><li>Charging points for electric vehicles</li><li>Reserved area for disabled</li><li>Motorhome area</li></ul>',
                'order' => 2,
            ],
            [
                'category' => 'Acceso y Transporte',
                'category_en' => 'Access and Transport',
                'category_order' => 4,
                'question' => '¿Hay alojamiento cerca?',
                'question_en' => 'Is there accommodation nearby?',
                'answer' => '<p>Opciones de alojamiento en un radio de 30 km:</p><ul><li>Hoteles en Reinosa (28 km)</li><li>Casas rurales en Brañavieja (5 km)</li><li>Camping en Fontibre (15 km)</li><li>Refugios de montaña en rutas largas</li></ul><p>Consulta disponibilidad y ofertas en nuestra web.</p>',
                'answer_en' => '<p>Accommodation options within 30 km:</p><ul><li>Hotels in Reinosa (28 km)</li><li>Rural houses in Brañavieja (5 km)</li><li>Camping in Fontibre (15 km)</li><li>Mountain refuges on long routes</li></ul><p>Check availability and offers on our website.</p>',
                'order' => 3,
            ],
        ];

        foreach ($faqsData as $data) {
            Faq::create([
                'category' => $data['category'],
                'category_en' => $data['category_en'],
                'category_order' => $data['category_order'],
                'question' => $data['question'],
                'question_en' => $data['question_en'],
                'answer' => $data['answer'],
                'answer_en' => $data['answer_en'],
                'question_order' => $data['order'], // Campo correcto en la BD
                'status' => 'publicado',
                'user_id' => $this->admin->id,
            ]);
        }

        $this->command->info("  ✓ 15 FAQs creadas en 4 categorías");
    }

    /**
     * Crear 10 puntos de interés
     */
    private function seedPointsOfInterest(array $routes): void
    {
        $poisData = [
            [
                'name' => 'Mirador del Águila Real',
                'description' => '<p>Espectacular mirador natural a 1.950m de altitud. Punto privilegiado para observar el vuelo de águilas reales y buitres leonados.</p><p>Equipado con telescopio de observación y paneles informativos sobre rapaces.</p>',
                'description_en' => '<p>Spectacular natural viewpoint at 1,950m altitude. Privileged point to observe the flight of golden eagles and griffon vultures.</p><p>Equipped with observation telescope and information panels about raptors.</p>',
                'latitude' => 43.03456789,
                'longitude' => -4.36789012,
                'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'has_audio' => true,
                'image' => 'poi_01_mirador_aguila.jpg',
                'audio' => 'poi_01_mirador_aguila.mp3',
                'routes' => [0, 2], // Índices de las rutas relacionadas
            ],
            [
                'name' => 'Refugio de Cebolleda',
                'description' => '<p>Refugio de montaña situado a 2.050m. Punto estratégico de descanso en rutas largas.</p><p>Capacidad: 12 personas. Abierto todo el año (llave en punto de información).</p>',
                'description_en' => '<p>Mountain refuge located at 2,050m. Strategic rest point on long routes.</p><p>Capacity: 12 people. Open all year (key at information point).</p>',
                'latitude' => 43.03890123,
                'longitude' => -4.37234567,
                'youtube_url' => 'https://www.youtube.com/watch?v=abc123efg45',
                'has_audio' => true,
                'image' => 'poi_02_refugio.jpg',
                'audio' => 'poi_02_refugio.mp3',
                'routes' => [0, 3, 5],
            ],
            [
                'name' => 'Cascada del Tobazo',
                'description' => '<p>Impresionante cascada de 15 metros de altura. Forma parte del río Híjar y es especialmente caudalosa en primavera.</p><p>Zona de baño natural en verano (agua fría).</p>',
                'description_en' => '<p>Impressive 15-meter waterfall. Part of the Híjar river, especially flowing in spring.</p><p>Natural bathing area in summer (cold water).</p>',
                'latitude' => 43.02789012,
                'longitude' => -4.36123456,
                'youtube_url' => 'https://www.youtube.com/watch?v=xyz789abc12',
                'has_audio' => true,
                'image' => 'poi_03_cascada.jpg',
                'audio' => 'poi_03_cascada.mp3',
                'routes' => [1],
            ],
            [
                'name' => 'Hayedo Centenario de Brañavieja',
                'description' => '<p>Bosque de hayas de más de 200 años. Declarado Bosque Singular de Cantabria.</p><p>Sendero interpretativo con guía botánica. Colores espectaculares en otoño.</p>',
                'description_en' => '<p>Beech forest over 200 years old. Declared Singular Forest of Cantabria.</p><p>Interpretive trail with botanical guide. Spectacular colors in autumn.</p>',
                'latitude' => 43.03012345,
                'longitude' => -4.36543210,
                'youtube_url' => 'https://www.youtube.com/watch?v=forest123',
                'has_audio' => false,
                'image' => 'poi_04_hayedo.jpg',
                'routes' => [4, 6],
            ],
            [
                'name' => 'Laguna de la Cueva',
                'description' => '<p>Laguna glaciar a 2.100m de altitud. Agua cristalina rodeada de picos nevados.</p><p>Ideal para fotografía de paisaje. Suele permanecer helada hasta junio.</p>',
                'description_en' => '<p>Glacial lake at 2,100m altitude. Crystal clear water surrounded by snowy peaks.</p><p>Ideal for landscape photography. Usually remains frozen until June.</p>',
                'latitude' => 43.04234567,
                'longitude' => -4.37890123,
                'youtube_url' => 'https://www.youtube.com/watch?v=lake456',
                'has_audio' => false,
                'image' => 'poi_05_laguna.jpg',
                'routes' => [5],
            ],
            [
                'name' => 'Cuevas de los Pastores',
                'description' => '<p>Conjunto de cuevas naturales utilizadas históricamente por pastores.</p><p>Pinturas rupestres de época medieval. Visita supervisada (información en punto turístico).</p>',
                'description_en' => '<p>Group of natural caves historically used by shepherds.</p><p>Medieval rock paintings. Supervised visit (information at tourist point).</p>',
                'latitude' => 43.03567890,
                'longitude' => -4.38012345,
                'youtube_url' => 'https://www.youtube.com/watch?v=caves789',
                'has_audio' => false,
                'image' => 'poi_06_cuevas.jpg',
                'routes' => [2],
            ],
            [
                'name' => 'Prado Alpino de Flores',
                'description' => '<p>Pradera de alta montaña con más de 80 especies de flores autóctonas.</p><p>Mejor época: junio-julio. Zona protegida: no salirse del sendero marcado.</p>',
                'description_en' => '<p>High mountain meadow with more than 80 species of native flowers.</p><p>Best season: June-July. Protected area: do not leave marked path.</p>',
                'latitude' => 43.02456789,
                'longitude' => -4.35890123,
                'youtube_url' => null,
                'has_audio' => true,
                'image' => 'poi_07_prado.jpg',
                'audio' => 'poi_07_prado.mp3',
                'routes' => [4],
            ],
            [
                'name' => 'Mirador del Valle de Campoo',
                'description' => '<p>Balcón natural con vistas panorámicas de 360° del valle de Campoo y el embalse del Ebro.</p><p>Equipado con mesas de interpretación del paisaje y bancos de descanso.</p>',
                'description_en' => '<p>Natural balcony with 360° panoramic views of the Campoo valley and Ebro reservoir.</p><p>Equipped with landscape interpretation tables and rest benches.</p>',
                'latitude' => 43.03678901,
                'longitude' => -4.38234567,
                'youtube_url' => null,
                'has_audio' => true,
                'image' => 'poi_08_valle.jpg',
                'audio' => 'poi_08_valle.mp3',
                'routes' => [2, 6],
            ],
            [
                'name' => 'Robledal de Pando',
                'description' => '<p>Bosque mixto de robles y encinas. Hábitat de ardillas, zorros y aves forestales.</p><p>Área recreativa con mesas de picnic y fuente de agua potable.</p>',
                'description_en' => '<p>Mixed forest of oaks and holm oaks. Habitat of squirrels, foxes and forest birds.</p><p>Recreational area with picnic tables and drinking water fountain.</p>',
                'latitude' => 43.02890123,
                'longitude' => -4.38567890,
                'youtube_url' => null,
                'has_audio' => true,
                'image' => 'poi_09_robledal.jpg',
                'audio' => 'poi_09_robledal.mp3',
                'routes' => [1, 6],
            ],
            [
                'name' => 'Cruz del Pico Tres Mares',
                'description' => '<p>Cima emblemática a 2.175m. Cruz de hierro que marca el punto más alto.</p><p>Desde aquí nacen las vertientes atlántica, cantábrica y mediterránea. Vistas a los Picos de Europa.</p>',
                'description_en' => '<p>Emblematic summit at 2,175m. Iron cross marking the highest point.</p><p>From here originate the Atlantic, Cantabrian and Mediterranean slopes. Views of Picos de Europa.</p>',
                'latitude' => 43.04012345,
                'longitude' => -4.37456789,
                'youtube_url' => null,
                'has_audio' => true,
                'image' => 'poi_10_cumbre.jpg',
                'audio' => 'poi_10_cumbre.mp3',
                'routes' => [0, 3],
            ],
            [
                'name' => 'Hayedo de Guares',
                'description' => '<p>Bosque de hayas vírgenes situado en la vertiente norte. Paisaje de cuento con árboles retorcidos y musgos.</p><p>Acceso: sendero intermedio desde parking de Guares. Mejor en otoño por los colores. Muy húmedo en invierno.</p>',
                'description_en' => '<p>Virgin beech forest located on the north slope. Fairy tale landscape with twisted trees and moss.</p><p>Access: intermediate trail from Guares parking. Best in autumn for colors. Very humid in winter.</p>',
                'latitude' => 43.03890123,
                'longitude' => -4.35678901,
                'youtube_url' => 'https://www.youtube.com/watch?v=hayedo456',
                'has_audio' => true,
                'image' => 'poi_11_hayedo_guares.jpg',
                'audio' => 'poi_11_hayedo_guares.mp3',
                'routes' => [4, 8],
            ],
            [
                'name' => 'Cascada de Cirezos',
                'description' => '<p>Espectacular salto de agua de 22 metros en el barranco de Cirezos. Acceso por senda señalizada de 1.2 km.</p><p>Caudal máximo en deshielo (mayo-junio). Poza natural apta para refrescarse. Zona de picnic cercana.</p>',
                'description_en' => '<p>Spectacular 22-meter waterfall in the Cirezos ravine. Access via signposted 1.2 km trail.</p><p>Maximum flow during snowmelt (May-June). Natural pool suitable for cooling off. Nearby picnic area.</p>',
                'latitude' => 43.02567890,
                'longitude' => -4.37123456,
                'youtube_url' => 'https://www.youtube.com/watch?v=cascada789',
                'has_audio' => true,
                'image' => 'poi_12_cascada_cirezos.jpg',
                'audio' => 'poi_12_cascada_cirezos.mp3',
                'routes' => [1, 7],
            ],
            [
                'name' => 'Mirador del Río Híjar',
                'description' => '<p>Punto estratégico con vistas al curso alto del río Híjar. Ideal para fotografía de paisaje fluvial.</p><p>Equipado con telescopio y panel informativo sobre el ecosistema del río. Banco de descanso con sombra.</p>',
                'description_en' => '<p>Strategic point overlooking the upper course of the Híjar river. Ideal for river landscape photography.</p><p>Equipped with telescope and information panel about river ecosystem. Shaded rest bench.</p>',
                'latitude' => 43.02978901,
                'longitude' => -4.36567890,
                'youtube_url' => null,
                'has_audio' => true,
                'image' => 'poi_13_mirador_hijar.jpg',
                'audio' => 'poi_13_mirador_hijar.mp3',
                'routes' => [1, 6],
            ],
            [
                'name' => 'El Cuchillón - Cima Sur',
                'description' => '<p>Segunda cumbre del Cuchillón (2.174m), acceso técnico por arista rocosa. Solo para montañeros experimentados.</p><p>Vistas privilegiadas del circo glaciar y las lagunas. Señal de cumbre con libro de firmas. Exposición al viento.</p>',
                'description_en' => '<p>Second summit of Cuchillón (2,174m), technical access via rocky ridge. Only for experienced mountaineers.</p><p>Privileged views of glacial cirque and lakes. Summit signal with guestbook. Wind exposure.</p>',
                'latitude' => 43.02467890,
                'longitude' => -4.35801234,
                'youtube_url' => 'https://www.youtube.com/watch?v=cuchillon123',
                'has_audio' => false,
                'image' => 'poi_14_cuchillon.jpg',
                'routes' => [3],
            ],
            [
                'name' => 'Mirador Fuente de Chivo',
                'description' => '<p>Mirador histórico ubicado junto a un antiguo abrevadero natural. Punto de encuentro tradicional de pastores.</p><p>Vistas al valle de Brañavieja y los pastos de altura. Fuente de agua potable (verificar en épocas de sequía).</p>',
                'description_en' => '<p>Historic viewpoint located next to an old natural drinking trough. Traditional meeting point for shepherds.</p><p>Views of Brañavieja valley and high pastures. Drinking water fountain (check during drought periods).</p>',
                'latitude' => 43.03123456,
                'longitude' => -4.37890123,
                'youtube_url' => null,
                'has_audio' => true,
                'image' => 'poi_15_fuente_chivo.jpg',
                'audio' => 'poi_15_fuente_chivo.mp3',
                'routes' => [2, 7],
            ],
            [
                'name' => 'Refugio Julio Casal',
                'description' => '<p>Refugio de montaña no guardado situado a 1.980m. Capacidad para 8 personas, con chimenea y leña.</p><p>Acceso libre todo el año. Reserva no obligatoria pero recomendada en temporada alta. Llave disponible en punto de información.</p>',
                'description_en' => '<p>Unmanned mountain refuge located at 1,980m. Capacity for 8 people, with fireplace and firewood.</p><p>Free access all year. Reservation not required but recommended in high season. Key available at information point.</p>',
                'latitude' => 43.03456789,
                'longitude' => -4.38890123,
                'youtube_url' => 'https://www.youtube.com/watch?v=refugio456',
                'has_audio' => true,
                'image' => 'poi_16_refugio_casal.jpg',
                'audio' => 'poi_16_refugio_casal.mp3',
                'routes' => [0, 5, 9],
            ],
        ];

        foreach ($poisData as $index => $data) {
            $poi = PointOfInterest::create([
                'name' => $data['name'],
                'slug' => \Illuminate\Support\Str::slug($data['name']),
                'description' => $data['description'],
                'description_en' => $data['description_en'],
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'youtube_url' => $data['youtube_url'],
                'views_count' => rand(100, 1500),
                'status' => 'publicado',
                'user_id' => $this->admin->id,
            ]);

            // Imagen
            $imageResource = Resource::create([
                'filename' => $data['image'],
                'path' => "points-of-interest/images/{$data['image']}",
                'type' => 'image',
                'mime_type' => 'image/jpeg',
                'size' => rand(600000, 2000000),
                'user_id' => $this->admin->id,
            ]);
            $poi->resources()->attach($imageResource->id, [
                'type' => 'image',
                'title' => 'Imagen principal',
                'order' => 1,
            ]);

            // Audio si aplica
            if ($data['has_audio'] && isset($data['audio'])) {
                $audioResource = Resource::create([
                    'filename' => $data['audio'],
                    'path' => "points-of-interest/audio/{$data['audio']}",
                    'type' => 'document',
                    'mime_type' => 'audio/mpeg',
                    'size' => rand(1000000, 5000000),
                    'user_id' => $this->admin->id,
                ]);
                $poi->resources()->attach($audioResource->id, [
                    'type' => 'audio',
                    'title' => 'Audio descriptivo',
                    'order' => 2,
                ]);
            }

            // Asociar a rutas
            foreach ($data['routes'] as $routeIndex) {
                if (isset($routes[$routeIndex])) {
                    $poi->routes()->attach($routes[$routeIndex]->id, [
                        'order' => $index + 1,
                    ]);
                }
            }

            $this->command->info("  ✓ POI creado: {$data['name']}");
        }
    }

    /**
     * Crear 12 otras actividades distribuidas en 4 categorías
     * Con fechas created_at incrementales para testing de ordenamiento
     */
    private function seedOtherActivities(): void
    {
        // Obtener las categorías
        $categories = ActivityCategory::orderBy('order')->get()->keyBy('slug');
        
        if ($categories->isEmpty()) {
            $this->command->error('❌ No se encontraron categorías de actividades. Ejecuta las migraciones primero.');
            return;
        }

        $activitiesData = [
            // Categoría 1: Negocios locales (3 actividades)
            [
                'category_slug' => 'negocios-locales',
                'name' => 'Tienda de Artesanía Local Montaraz',
                'description' => '<p>Productos artesanales de la región: cerámica, textiles y trabajos en madera.</p><p><strong>Especialidades:</strong></p><ul><li>Cestas de mimbre tejidas a mano</li><li>Cerámica tradicional de Cantabria</li><li>Textiles de lana merina</li><li>Tallados en madera de haya</li></ul><p>Abierto de lunes a sábado, 10:00-14:00 y 16:00-20:00h.</p>',
                'description_en' => '<p>Regional artisan products: ceramics, textiles and wooden crafts.</p><p><strong>Specialties:</strong></p><ul><li>Hand-woven wicker baskets</li><li>Traditional Cantabrian ceramics</li><li>Merino wool textiles</li><li>Beech wood carvings</li></ul><p>Open Monday to Saturday, 10:00-14:00 and 16:00-20:00.</p>',
                'image' => 'activity_01_artesania.jpg',
                'seconds_offset' => 0,
            ],
            [
                'category_slug' => 'negocios-locales',
                'name' => 'Alquiler de Material de Montaña Summit',
                'description' => '<p>Equipamiento completo para senderismo, escalada y deportes de nieve. Material homologado y revisado.</p><p><strong>Disponemos de:</strong></p><ul><li>Mochilas técnicas de 30L a 70L</li><li>Bastones de trekking telescópicos</li><li>Crampones y piolets</li><li>Cuerdas de escalada certificadas</li><li>Raquetas de nieve</li></ul><p>Reserva online con descuento del 10%.</p>',
                'description_en' => '<p>Complete equipment for hiking, climbing and snow sports. Certified and inspected material.</p><p><strong>We have:</strong></p><ul><li>Technical backpacks 30L to 70L</li><li>Telescopic trekking poles</li><li>Crampons and ice axes</li><li>Certified climbing ropes</li><li>Snowshoes</li></ul><p>Online booking with 10% discount.</p>',
                'image' => 'activity_02_alquiler.jpg',
                'seconds_offset' => 5,
            ],
            [
                'category_slug' => 'negocios-locales',
                'name' => 'Farmacia y Herboristería del Valle',
                'description' => '<p>Farmacia con servicio especializado en productos naturales y plantas medicinales de la región.</p><p>Ofrecemos:</p><ul><li>Medicamentos convencionales</li><li>Fitoterapia y homeopatía</li><li>Cosmética natural</li><li>Botiquín de montaña</li></ul><p>Servicio 24h con farmacia de guardia.</p>',
                'description_en' => '<p>Pharmacy with specialized service in natural products and medicinal plants from the region.</p><p>We offer:</p><ul><li>Conventional medicines</li><li>Phytotherapy and homeopathy</li><li>Natural cosmetics</li><li>Mountain first aid kit</li></ul><p>24h service with on-call pharmacy.</p>',
                'image' => 'activity_03_farmacia.jpg',
                'seconds_offset' => 10,
            ],

            // Categoría 2: Donde alojarse (3 actividades)
            [
                'category_slug' => 'donde-alojarse',
                'name' => 'Hotel Rural Pico Tres Mares',
                'description' => '<p>Hotel de montaña con 24 habitaciones, spa y restaurante con vistas panorámicas.</p><p><strong>Servicios:</strong></p><ul><li>Habitaciones con balcón y vistas</li><li>Spa con sauna y jacuzzi</li><li>Restaurante de cocina regional</li><li>Guarda-esquís climatizado</li><li>Parking cubierto</li></ul><p>Desayuno buffet incluido. Wi-Fi gratuito.</p>',
                'description_en' => '<p>Mountain hotel with 24 rooms, spa and restaurant with panoramic views.</p><p><strong>Services:</strong></p><ul><li>Rooms with balcony and views</li><li>Spa with sauna and jacuzzi</li><li>Regional cuisine restaurant</li><li>Heated ski storage</li><li>Covered parking</li></ul><p>Buffet breakfast included. Free Wi-Fi.</p>',
                'image' => 'activity_04_hotel.jpg',
                'seconds_offset' => 15,
            ],
            [
                'category_slug' => 'donde-alojarse',
                'name' => 'Casa Rural La Braña',
                'description' => '<p>Acogedora casa rural con capacidad para 8 personas. Perfecta para familias y grupos.</p><p>La casa dispone de:</p><ul><li>4 habitaciones dobles</li><li>2 baños completos</li><li>Cocina totalmente equipada</li><li>Salón con chimenea</li><li>Jardín privado con barbacoa</li></ul><p>Sábanas y toallas incluidas. Admite mascotas.</p>',
                'description_en' => '<p>Cozy rural house with capacity for 8 people. Perfect for families and groups.</p><p>The house has:</p><ul><li>4 double bedrooms</li><li>2 full bathrooms</li><li>Fully equipped kitchen</li><li>Living room with fireplace</li><li>Private garden with barbecue</li></ul><p>Sheets and towels included. Pets allowed.</p>',
                'image' => 'activity_05_casa_rural.jpg',
                'seconds_offset' => 20,
            ],
            [
                'category_slug' => 'donde-alojarse',
                'name' => 'Camping Alto Campoo',
                'description' => '<p>Camping de montaña con parcelas y bungalows. Abierto de junio a septiembre.</p><p><strong>Instalaciones:</strong></p><ul><li>60 parcelas con toma de luz</li><li>12 bungalows de madera</li><li>Baños con agua caliente</li><li>Lavadero y secadero</li><li>Área infantil</li><li>Supermercado</li></ul><p>Zona de autocaravanas disponible.</p>',
                'description_en' => '<p>Mountain campsite with pitches and bungalows. Open from June to September.</p><p><strong>Facilities:</strong></p><ul><li>60 pitches with electricity</li><li>12 wooden bungalows</li><li>Bathrooms with hot water</li><li>Laundry and drying area</li><li>Children\'s area</li><li>Supermarket</li></ul><p>Motorhome area available.</p>',
                'image' => 'activity_06_camping.jpg',
                'seconds_offset' => 25,
            ],

            // Categoría 3: Gastronomía (3 actividades)
            [
                'category_slug' => 'gastronomia',
                'name' => 'Restaurante Mesón del Montañero',
                'description' => '<p>Cocina tradicional cántabra con productos de temporada y kilómetro cero.</p><p><strong>Platos destacados:</strong></p><ul><li>Cocido montañés</li><li>Carne de vacuno de la zona</li><li>Trucha del río Híjar</li><li>Quesos artesanales</li><li>Postres caseros</li></ul><p>Menú del día: 18€. Reservas recomendadas los fines de semana.</p>',
                'description_en' => '<p>Traditional Cantabrian cuisine with seasonal and local products.</p><p><strong>Featured dishes:</strong></p><ul><li>Montañés stew</li><li>Local beef</li><li>Híjar river trout</li><li>Artisan cheeses</li><li>Homemade desserts</li></ul><p>Daily menu: 18€. Reservations recommended on weekends.</p>',
                'image' => 'activity_07_restaurante.jpg',
                'seconds_offset' => 30,
            ],
            [
                'category_slug' => 'gastronomia',
                'name' => 'Quesería Artesanal Campoo',
                'description' => '<p>Producción artesanal de quesos con leche de vacas y cabras de la zona. Visitas guiadas y degustación.</p><p>Elaboramos:</p><ul><li>Queso fresco de vaca</li><li>Queso semicurado de cabra</li><li>Queso azul de montaña</li><li>Requesón tradicional</li></ul><p>Visitas de lunes a viernes a las 11:00h y 17:00h. Tarifa: 8€ (incluye degustación).</p>',
                'description_en' => '<p>Artisan cheese production with milk from local cows and goats. Guided tours and tasting.</p><p>We make:</p><ul><li>Fresh cow cheese</li><li>Semi-cured goat cheese</li><li>Mountain blue cheese</li><li>Traditional ricotta</li></ul><p>Visits Monday to Friday at 11:00 and 17:00. Fee: 8€ (includes tasting).</p>',
                'image' => 'activity_08_queseria.jpg',
                'seconds_offset' => 35,
            ],
            [
                'category_slug' => 'gastronomia',
                'name' => 'Cafetería Panorámica La Cumbre',
                'description' => '<p>Cafetería en la estación base con terraza panorámica. Especialidad en repostería casera.</p><p>Ofrecemos:</p><ul><li>Desayunos completos</li><li>Bocadillos gourmet</li><li>Tartas y pasteles caseros</li><li>Chocolate caliente especiado</li><li>Infusiones de hierbas locales</li></ul><p>Abierto todos los días de 8:00 a 20:00h.</p>',
                'description_en' => '<p>Cafeteria at base station with panoramic terrace. Specialty in homemade pastries.</p><p>We offer:</p><ul><li>Full breakfasts</li><li>Gourmet sandwiches</li><li>Homemade cakes and pies</li><li>Spiced hot chocolate</li><li>Local herb infusions</li></ul><p>Open daily from 8:00 to 20:00.</p>',
                'image' => 'activity_09_cafeteria.jpg',
                'seconds_offset' => 40,
            ],

            // Categoría 4: Cultura (3 actividades)
            [
                'category_slug' => 'cultura',
                'name' => 'Centro de Interpretación del Parque Natural',
                'description' => '<p>Espacio museístico dedicado a la flora, fauna y geología de la Cordillra Cantábrica.</p><p><strong>Exposiciones permanentes:</strong></p><ul><li>Geología y formación de los picos</li><li>Fauna de alta montaña</li><li>Flora endémica</li><li>Historia de los pastores</li><li>Sala audiovisual inmersiva</li></ul><p>Entrada: 4€ adultos, 2€ niños. Gratuito menores de 6 años.</p>',
                'description_en' => '<p>Museum space dedicated to the flora, fauna and geology of the Cantabrian Mountains.</p><p><strong>Permanent exhibitions:</strong></p><ul><li>Geology and peak formation</li><li>High mountain fauna</li><li>Endemic flora</li><li>Shepherds\' history</li><li>Immersive audiovisual room</li></ul><p>Admission: 4€ adults, 2€ children. Free under 6 years.</p>',
                'image' => 'activity_10_centro_interpretacion.jpg',
                'seconds_offset' => 45,
            ],
            [
                'category_slug' => 'cultura',
                'name' => 'Taller de Fotografía de Naturaleza',
                'description' => '<p>Cursos y talleres de fotografía de paisaje y fauna salvaje impartidos por fotógrafos profesionales.</p><p>Modalidades:</p><ul><li>Taller de iniciación (4 horas)</li><li>Curso de fin de semana</li><li>Salidas fotográficas al amanecer</li><li>Safari fotográfico de fauna</li></ul><p>Incluye: material didáctico y revisión de fotos. Grupos reducidos (máximo 8 personas).</p>',
                'description_en' => '<p>Courses and workshops on landscape and wildlife photography taught by professional photographers.</p><p>Modalities:</p><ul><li>Introduction workshop (4 hours)</li><li>Weekend course</li><li>Dawn photo outings</li><li>Wildlife photo safari</li></ul><p>Includes: teaching materials and photo review. Small groups (maximum 8 people).</p>',
                'image' => 'activity_11_fotografia.jpg',
                'seconds_offset' => 50,
            ],
            [
                'category_slug' => 'cultura',
                'name' => 'Museo Etnográfico de la Trashumancia',
                'description' => '<p>Museo dedicado a preservar la memoria de la trashumancia y la vida pastoril en la montaña cántabra.</p><p>Colecciones:</p><ul><li>Herramientas tradicionales</li><li>Vestimenta de pastores</li><li>Documentos históricos</li><li>Maquetas de cabañas y rediles</li><li>Archivo fotográfico (1900-1980)</li></ul><p>Horario: sábados y domingos 10:00-14:00h. Entrada libre.</p>',
                'description_en' => '<p>Museum dedicated to preserving the memory of transhumance and pastoral life in Cantabrian mountains.</p><p>Collections:</p><ul><li>Traditional tools</li><li>Shepherds\' clothing</li><li>Historical documents</li><li>Models of huts and pens</li><li>Photo archive (1900-1980)</li></ul><p>Hours: Saturdays and Sundays 10:00-14:00. Free admission.</p>',
                'image' => 'activity_12_museo.jpg',
                'seconds_offset' => 55,
            ],
        ];

        $baseTime = now()->subDays(30); // Empezar hace 30 días
        
        foreach ($activitiesData as $data) {
            $category = $categories->get($data['category_slug']);
            
            if (!$category) {
                $this->command->warn("  ⚠️  Categoría no encontrada: {$data['category_slug']}");
                continue;
            }

            // Calcular fecha de creación con incremento de segundos
            $createdAt = $baseTime->copy()->addSeconds($data['seconds_offset']);

            $activity = OtherActivity::create([
                'name' => $data['name'],
                'slug' => \Illuminate\Support\Str::slug($data['name']),
                'description' => $data['description'],
                'description_en' => $data['description_en'],
                'activity_category_id' => $category->id,
                'status' => 'publicado',
                'user_id' => $this->admin->id,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            // Crear imagen
            $imageResource = Resource::create([
                'filename' => $data['image'],
                'path' => "activities/images/{$data['image']}",
                'type' => 'image',
                'mime_type' => 'image/jpeg',
                'size' => rand(500000, 1800000),
                'user_id' => $this->admin->id,
            ]);

            // Asociar imagen como principal
            $activity->resources()->attach($imageResource->id, [
                'type' => 'main',
            ]);

            $this->command->info("  ✓ Actividad creada: {$data['name']} (Categoría: {$category->name})");
        }

        $this->command->info("  ✓ 12 actividades creadas en 4 categorías (3 por categoría)");
    }
}
