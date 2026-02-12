<?php

// Método para agregar al seeder AltoCampooPrototypeSeeder.php
// Insertar antes del cierre de la clase (antes del último })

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
                'description' => '<p>Hotel de montaña con 24 habitaciones, spa y restaurante con vistas panorámicas.</p><p><strong>Servicios:</strong></p><ul><li>Habitaciones con balcón y vistas</li><li>Spa con sauna y jacuzzi</li><li>Restaurante de cocina regional</li><li>Guarda-esquís climatizado</li><li>Parking cubierto</li></ul><p>Desayuno buffet incluido. Wi-Fi gratu ito.</p>',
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
                'description' => '<p>Cocina tradicional cántabra con productos de temporada y kilómetro cero.</p><p><strong>Platos destacados:</strong></p><ul><li>Coc ido montañés</li><li>Carne de vacuno de la zona</li><li>Trucha del río Híjar</li><li>Quesos artesanales</li><li>Postres caseros</li></ul><p>Menú del día: 18€. Reservas recomendadas los fines de semana.</p>',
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
                'description' => '<p>Espacio museístico dedicado a la flora, fauna y geología de la Cordillera Cantábrica.</p><p><strong>Exposiciones permanentes:</strong></p><ul><li>Geología y formación de los picos</li><li>Fauna de alta montaña</li><li>Flora endémica</li><li>Historia de los pastores</li><li>Sala audiovisual inmersiva</li></ul><p>Entrada: 4€ adultos, 2€ niños. Gratuito menores de 6 años.</p>',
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
                'path' => "other-activities/images/{$data['image']}",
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
