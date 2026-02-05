# 📊 Cómo Poblar Datos del Prototipo

Guía simplificada para cargar los datos de demostración de Alto Campoo en tu entorno local.

---

## ✅ Requisitos Previos

- Carpeta `Recursos/` descargada desde Git (ya incluida en el proyecto)
- MinIO corriendo en tu entorno local
- Base de datos MySQL/MariaDB configurada
- Composer y dependencias instaladas

---

## 🚀 Comandos a Ejecutar (en orden)

### 1️⃣ Limpiar y Preparar Base de Datos ⚠️ SOLO USAR PARA BORRAR TODOS LOS DATOS

```bash
php artisan migrate:fresh
```

---

### 2️⃣ Limpiar Archivos en MinIO ⚠️ SOLO USAR PARA BORRAR TODOSLOS ARCHIVOS

```bash
php artisan tinker --execute="Storage::disk('minio')->deleteDirectory('news'); Storage::disk('minio')->deleteDirectory('routes'); Storage::disk('minio')->deleteDirectory('points-of-interest'); echo 'MinIO limpio';"
```

---

### 3️⃣ Crear Usuario Administrador

```bash
php create_admin.php
```

**Credenciales:** `admin@actea.com` / `Actea@2026`

---

### 4️⃣ Subir Archivos a MinIO

```bash
php upload_recursos.php
```

**Resultado:** 53 archivos subidos

---

### 5️⃣ Ejecutar Seeder del Prototipo

```bash
php artisan db:seed --class=AltoCampooPrototypeSeeder
```

**Resultado:** 10 noticias, 7 rutas, 15 FAQs, 10 POIs

---

### 6️⃣ Generar Imágenes Preview

```bash
php generate_previews.php
```

**Resultado:** 29 previews generados

---

### 7️⃣ Verificar Datos Cargados (Opcional)

```bash
php artisan tinker --execute="echo 'Noticias: ' . \App\Models\News::count() . PHP_EOL; echo 'Rutas: ' . \App\Models\Route::count() . PHP_EOL; echo 'FAQs: ' . \App\Models\Faq::count() . PHP_EOL; echo 'POIs: ' . \App\Models\PointOfInterest::count() . PHP_EOL; echo 'Recursos: ' . \App\Models\Resource::count() . PHP_EOL;"
```

**Resultado esperado:** Noticias: 10, Rutas: 7, FAQs: 15, POIs: 10, Recursos: 53

---

## 🎉 ¡Listo!

### Acceso al Panel Admin

- **URL:** http://localhost/admin
- **Email:** admin@actea.com
- **Password:** Actea@2026

### APIs REST Disponibles

```bash
GET http://localhost/api/routes
GET http://localhost/api/routes/1/modal
GET http://localhost/api/routes/ruta-circular-pico-tres-mares
GET http://localhost/api/points-of-interest/mirador-del-aguila-real
```

Agrega `?lang=en` para obtener traducciones en inglés.

---

## ⚠️ Notas Importantes

- Los archivos PHP helper (`create_admin.php`, `upload_recursos.php`, `generate_previews.php`) **ya están incluidos en el repositorio**
- **NO necesitas crearlos ni eliminarlos**, están listos para ejecutar
- Si MinIO no conecta, verifica tu `.env`:
  ```env
  MINIO_ENDPOINT=http://localhost:9000
  MINIO_ACCESS_KEY=actea_admin
  MINIO_SECRET_KEY=ActeaSecure2026!
  MINIO_BUCKET=actea
  ```

---
