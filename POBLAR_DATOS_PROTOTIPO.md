# 📊 Cómo Poblar Datos del Prototipo

Guía simplificada para cargar los datos de demostración de Alto Campoo en tu entorno local.

---

## ✅ Requisitos Previos

- Carpeta `Recursos/` descargada desde Git (ya incluida en el proyecto)
- MinIO corriendo en tu entorno local
- Base de datos MySQL/MariaDB configurada
- Composer y dependencias instaladas

---

## 🧹 LIMPIEZA COMPLETA (Usar solo si necesitas empezar desde cero)

### Opción 1: Limpiar Base de Datos y MinIO por Separado

```bash
# 1️⃣ Limpiar SOLO Base de Datos
php artisan migrate:fresh

# 2️⃣ Limpiar SOLO Archivos en MinIO
php clean_minio.php
```

### Opción 2: Limpieza Completa Automática (BD + MinIO)

```bash
# Ejecutar script de limpieza total
php clean_all_data.php
```

**⚠️ ADVERTENCIA:** Esto eliminará TODOS los datos y archivos. Solo usar en desarrollo local.

---

## 🚀 Comandos para Poblar Datos (en orden)

### 1️⃣ Crear Usuario Administrador

```bash
php create_admin.php
```

**Credenciales:** `admin@actea.com` / `Actea@2026`

---

### 2️⃣ Subir Archivos a MinIO

```bash
php upload_recursos.php
```

**Resultado:** 82+ archivos subidos (noticias, rutas, POIs, actividades)

---

### 3️⃣ Ejecutar Seeder del Prototipo

```bash
php artisan db:seed --class=AltoCampooPrototypeSeeder
```

**Resultado:**  
- 10 Noticias con imágenes y PDFs
- 10 Rutas con imagen, GPX y PDF
- 15 FAQs en 4 categorías
- 16 Puntos de Interés con multimedia
- 12 Otras Actividades en 4 categorías

---

### 4️⃣ Generar Imágenes Preview

```bash
php generate_previews.php
```

**Resultado:** Previews generados para todas las imágenes (aproximadamente 50+ previews)

---

### 5️⃣ Verificar Datos Cargados (Opcional)

```bash
php artisan tinker --execute="echo 'Noticias: ' . \App\Models\News::count() . PHP_EOL; echo 'Rutas: ' . \App\Models\Route::count() . PHP_EOL; echo 'FAQs: ' . \App\Models\Faq::count() . PHP_EOL; echo 'POIs: ' . \App\Models\PointOfInterest::count() . PHP_EOL; echo 'Actividades: ' . \App\Models\OtherActivity::count() . PHP_EOL; echo 'Recursos: ' . \App\Models\Resource::count() . PHP_EOL;"
```

**Resultado esperado:**  
- Noticias: 10
- Rutas: 10
- FAQs: 15
- POIs: 16
- Actividades: 12
- Recursos: 82+

---

## 🎉 ¡Listo!

### Acceso al Panel Admin

- **URL:** http://localhost/admin
- **Email:** admin@actea.com
- **Password:** Actea@2026

### APIs REST Disponibles

```bash
# Rutas
GET http://localhost/api/routes
GET http://localhost/api/routes/1/modal
GET http://localhost/api/routes/ruta-circular-pico-tres-mares

# Puntos de Interés
GET http://localhost/api/points-of-interest
GET http://localhost/api/points-of-interest/mirador-del-aguila-real

# Otras Actividades
GET http://localhost/api/activity-categories
GET http://localhost/api/activity-categories/negocios-locales
GET http://localhost/api/other-activities/tienda-de-artesania-local-montaraz
```

Agrega `?lang=en` para obtener traducciones en inglés.

---

## 📦 Archivos que Debes Aprovisionar en `Recursos/`

### Noticias (10 items)
**Carpeta:** `Recursos/news/images/` y `Recursos/news/pdfs/`
- news_01_verano_2026.jpg + news_01_programa_verano.pdf
- news_02_centro_interpretacion.jpg
- news_03_ruta_accesible.jpg + news_03_guia_accesibilidad.pdf
- news_04_festival_montana.jpg + news_04_programa_festival.pdf
- news_05_astronomia.jpg
- news_06_app_movil.jpg
- news_07_campamento_ninos.jpg + news_07_inscripcion_campamento.pdf
- news_08_gastronomia.jpg
- news_09_infraestructura.jpg
- news_10_certificacion.jpg + news_10_certificacion_sostenible.pdf

### Rutas (10 items - 3 archivos c/u)
**Carpetas:** `Recursos/routes/images/`, `Recursos/routes/gpxs/`, `Recursos/routes/pdfs/`
1. route_01_tres_mares.jpg + .gpx + _guia.pdf
2. route_02_rio_hijar.jpg + .gpx + _guia.pdf
3. route_03_miradores.jpg + .gpx + _guia.pdf
4. route_04_cuchillon.jpg + .gpx + _guia.pdf
5. route_05_botanico.jpg + .gpx + _guia.pdf
6. route_06_lagunas.jpg + .gpx + _guia.pdf
7. route_07_bosque.jpg + .gpx + _guia.pdf
8. **route_08_las_hoyas.jpg + .gpx + _guia.pdf** (NUEVO)
9. **route_09_acebal.jpg + .gpx + _guia.pdf** (NUEVO)
10. **route_10_pico_boveda.jpg + .gpx + _guia.pdf** (NUEVO)

### Puntos de Interés (16 items)
**Carpetas:** `Recursos/points/images/` y `Recursos/points/audio/`
1-10: poi_01 a poi_10 (ya existentes)
11. **poi_11_hayedo_guares.jpg + .mp3** (NUEVO)
12. **poi_12_cascada_cirezos.jpg + .mp3** (NUEVO)
13. **poi_13_mirador_hijar.jpg + .mp3** (NUEVO)
14. **poi_14_cuchillon.jpg** (NUEVO - sin audio)
15. **poi_15_fuente_chivo.jpg + .mp3** (NUEVO)
16. **poi_16_refugio_casal.jpg + .mp3** (NUEVO)

### Otras Actividades (12 items)
**Carpeta:** `Recursos/activities/images/`
1. **activity_01_artesania.jpg** (Negocios locales)
2. **activity_02_alquiler.jpg** (Negocios locales)
3. **activity_03_farmacia.jpg** (Negocios locales)
4. **activity_04_hotel.jpg** (Donde alojarse)
5. **activity_05_casa_rural.jpg** (Donde alojarse)
6. **activity_06_camping.jpg** (Donde alojarse)
7. **activity_07_restaurante.jpg** (Gastronomía)
8. **activity_08_queseria.jpg** (Gastronomía)
9. **activity_09_cafeteria.jpg** (Gastronomía)
10. **activity_10_centro_interpretacion.jpg** (Cultura)
11. **activity_11_fotografia.jpg** (Cultura)
12. **activity_12_museo.jpg** (Cultura)

**📊 TOTAL DE ARCHIVOS:** Aproximadamente 85 archivos

---

## ⚠️ Notas Importantes

- Los archivos PHP helper (`create_admin.php`, `upload_recursos.php`, `generate_previews.php`, `clean_minio.php`, `clean_all_data.php`) **ya están incluidos en el repositorio**
- **NO necesitas crearlos ni eliminarlos**, están listos para ejecutar
- Si MinIO no conecta, verifica tu `.env`:
  ```env
  MINIO_ENDPOINT=http://localhost:9000
  MINIO_ACCESS_KEY=actea_admin
  MINIO_SECRET_KEY=ActeaSecure2026!
  MINIO_BUCKET=actea
  ```
- Los nombres de archivos deben coincidir exactamente con los listados arriba
- Las imágenes pueden ser JPG de cualquier resolución (se generarán previews automáticamente)
- Los archivos GPX deben ser válidos y contener tracks de rutas
- Los PDFs pueden ser de cualquier tamaño

---

## 🔧 Solución de Problemas

### Error: "No se encontraron categorías de actividades"
```bash
# Verifica que las migraciones se hayan ejecutado
php artisan migrate:status

# Si es necesario, ejecuta de nuevo
php artisan migrate:fresh
```

### Error: "MinIO connection refused"
```bash
# Verifica que MinIO esté corriendo
# En Windows con Laragon, MinIO debe estar activo

# Verifica las credenciales en .env
php artisan tinker --execute="dd(config('filesystems.disks.minio'));"
```

###Error: "Archivo no encontrado en Recursos/"
```bash
# Lista los archivos disponibles
Get-ChildItem -Path Recursos\ -Recurse -File

# Asegúrate de que los nombres coincidan exactamente
```

---
