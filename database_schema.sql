-- =========================================================================
-- BASE DE DATOS: TURISMO ALTO CAMPO - VERSIÓN LARAVEL
-- Fecha: 28 de Enero, 2026
-- Descripción: Esquema compatible con Laravel 12 y Filament 3
-- =========================================================================

CREATE DATABASE IF NOT EXISTS `actea` 
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `actea`;

-- Desactiva los checks de claves foráneas temporalmente
SET FOREIGN_KEY_CHECKS = 0;

-- =========================================================================
-- 1. TABLA DE USUARIOS (CONVENCIÓN LARAVEL)
-- =========================================================================

CREATE TABLE `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `email_verified_at` TIMESTAMP NULL DEFAULT NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'creator') NOT NULL DEFAULT 'creator',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `remember_token` VARCHAR(100) NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    INDEX `users_role_index` (`role`),
    INDEX `users_is_active_index` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================================================================
-- 2. TABLAS DE CATÁLOGO (LOOKUP)
-- =========================================================================

-- Tabla de Tipos de Rutas
CREATE TABLE `route_types` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL UNIQUE COMMENT 'circular, linear',
    `label` VARCHAR(100) NOT NULL COMMENT 'Etiqueta en español',
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de Actividades
CREATE TABLE `activities` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL UNIQUE COMMENT 'hiking, biking',
    `label` VARCHAR(100) NOT NULL COMMENT 'Etiqueta en español',
    `icon` VARCHAR(100) NULL COMMENT 'Nombre del icono',
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de Épocas/Temporadas
CREATE TABLE `seasons` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL UNIQUE COMMENT 'spring, summer, autumn, winter',
    `label` VARCHAR(100) NOT NULL COMMENT 'Etiqueta en español',
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de Etiquetas/Tags (para noticias)
CREATE TABLE `tags` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `slug` VARCHAR(100) NOT NULL UNIQUE,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    INDEX `tags_slug_index` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================================================================
-- 3. TABLA DE RECURSOS MULTIMEDIA
-- =========================================================================

CREATE TABLE `resources` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `type` ENUM('image', 'video', 'audio', 'gpx', 'pdf') NOT NULL,
    `path` VARCHAR(500) NOT NULL COMMENT 'Ruta en storage',
    `filename` VARCHAR(255) NOT NULL,
    `mime_type` VARCHAR(100) NULL,
    `size` BIGINT UNSIGNED NULL COMMENT 'Tamaño en bytes',
    `description` TEXT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    INDEX `resources_type_index` (`type`),
    INDEX `resources_user_id_index` (`user_id`),
    CONSTRAINT `resources_user_id_foreign` 
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================================================================
-- 4. TABLAS DE CONTENIDO PRINCIPAL
-- =========================================================================

-- Tabla de Rutas
CREATE TABLE `routes` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL UNIQUE,
    `description` LONGTEXT NOT NULL,
    `distance_km` DECIMAL(5,2) NOT NULL COMMENT 'Distancia en kilómetros',
    `duration_hours` DECIMAL(3,1) NOT NULL COMMENT 'Duración en horas',
    `difficulty` ENUM('fácil', 'media', 'difícil') NOT NULL,
    `elevation_positive` INT UNSIGNED NOT NULL COMMENT 'Desnivel positivo en metros',
    `elevation_negative` INT UNSIGNED NOT NULL COMMENT 'Desnivel negativo en metros',
    `max_altitude` INT UNSIGNED NOT NULL COMMENT 'Altitud máxima en metros',
    `min_altitude` INT UNSIGNED NOT NULL COMMENT 'Altitud mínima en metros',
    `status` ENUM('borrador', 'pendiente', 'publicado') NOT NULL DEFAULT 'borrador',
    `user_id` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `routes_slug_unique` (`slug`),
    INDEX `routes_status_index` (`status`),
    INDEX `routes_difficulty_index` (`difficulty`),
    INDEX `routes_user_id_index` (`user_id`),
    CONSTRAINT `routes_user_id_foreign` 
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de Puntos de Interés
CREATE TABLE `points_of_interest` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL UNIQUE,
    `description` LONGTEXT NOT NULL,
    `latitude` DECIMAL(10,8) NOT NULL,
    `longitude` DECIMAL(11,8) NOT NULL,
    `status` ENUM('borrador', 'pendiente', 'publicado') NOT NULL DEFAULT 'borrador',
    `user_id` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `points_of_interest_slug_unique` (`slug`),
    INDEX `points_of_interest_status_index` (`status`),
    INDEX `points_of_interest_latitude_longitude_index` (`latitude`, `longitude`),
    INDEX `points_of_interest_user_id_index` (`user_id`),
    CONSTRAINT `points_of_interest_user_id_foreign` 
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de Noticias
CREATE TABLE `news` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL UNIQUE,
    `content` LONGTEXT NOT NULL,
    `published_at` TIMESTAMP NULL DEFAULT NULL,
    `status` ENUM('borrador', 'pendiente', 'publicado') NOT NULL DEFAULT 'borrador',
    `user_id` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `news_slug_unique` (`slug`),
    INDEX `news_status_index` (`status`),
    INDEX `news_published_at_index` (`published_at`),
    INDEX `news_user_id_index` (`user_id`),
    CONSTRAINT `news_user_id_foreign` 
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de Contenido Estático (Páginas)
CREATE TABLE `pages` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `type` ENUM('quienes_somos', 'servicios_locales', 'otras_actividades', 'contacto', 'privacidad', 'legal') NOT NULL UNIQUE,
    `title` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL UNIQUE,
    `content` LONGTEXT NOT NULL,
    `status` ENUM('borrador', 'pendiente', 'publicado') NOT NULL DEFAULT 'borrador',
    `user_id` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `pages_type_unique` (`type`),
    UNIQUE KEY `pages_slug_unique` (`slug`),
    INDEX `pages_status_index` (`status`),
    INDEX `pages_user_id_index` (`user_id`),
    CONSTRAINT `pages_user_id_foreign` 
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de FAQ (Preguntas Frecuentes)
CREATE TABLE `faqs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `question` VARCHAR(500) NOT NULL,
    `answer` TEXT NOT NULL,
    `category` VARCHAR(100) NOT NULL,
    `category_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `question_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` ENUM('borrador', 'pendiente', 'publicado') NOT NULL DEFAULT 'borrador',
    `user_id` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    INDEX `faqs_category_order_index` (`category`, `category_order`),
    INDEX `faqs_status_index` (`status`),
    INDEX `faqs_user_id_index` (`user_id`),
    CONSTRAINT `faqs_user_id_foreign` 
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================================================================
-- 5. TABLAS PIVOT (RELACIONES MUCHOS A MUCHOS)
-- =========================================================================

-- Relación: Rutas - Recursos
CREATE TABLE `resource_route` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `route_id` BIGINT UNSIGNED NOT NULL,
    `resource_id` BIGINT UNSIGNED NOT NULL,
    `type` ENUM('hero', 'thumbnail', 'gpx', 'pdf', 'gallery') NOT NULL,
    `order` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    INDEX `resource_route_route_id_index` (`route_id`),
    INDEX `resource_route_resource_id_index` (`resource_id`),
    CONSTRAINT `resource_route_route_id_foreign` 
        FOREIGN KEY (`route_id`) REFERENCES `routes`(`id`) ON DELETE CASCADE,
    CONSTRAINT `resource_route_resource_id_foreign` 
        FOREIGN KEY (`resource_id`) REFERENCES `resources`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Relación: Noticias - Recursos
CREATE TABLE `news_resource` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `news_id` BIGINT UNSIGNED NOT NULL,
    `resource_id` BIGINT UNSIGNED NOT NULL,
    `type` ENUM('main', 'thumbnail', 'attachment') NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    INDEX `news_resource_news_id_index` (`news_id`),
    INDEX `news_resource_resource_id_index` (`resource_id`),
    CONSTRAINT `news_resource_news_id_foreign` 
        FOREIGN KEY (`news_id`) REFERENCES `news`(`id`) ON DELETE CASCADE,
    CONSTRAINT `news_resource_resource_id_foreign` 
        FOREIGN KEY (`resource_id`) REFERENCES `resources`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Relación: Puntos de Interés - Recursos
CREATE TABLE `point_of_interest_resource` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `point_of_interest_id` BIGINT UNSIGNED NOT NULL,
    `resource_id` BIGINT UNSIGNED NOT NULL,
    `order` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    INDEX `poi_resource_poi_id_index` (`point_of_interest_id`),
    INDEX `poi_resource_resource_id_index` (`resource_id`),
    CONSTRAINT `poi_resource_poi_id_foreign` 
        FOREIGN KEY (`point_of_interest_id`) REFERENCES `points_of_interest`(`id`) ON DELETE CASCADE,
    CONSTRAINT `poi_resource_resource_id_foreign` 
        FOREIGN KEY (`resource_id`) REFERENCES `resources`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Relación: Páginas - Recursos
CREATE TABLE `page_resource` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `page_id` BIGINT UNSIGNED NOT NULL,
    `resource_id` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    INDEX `page_resource_page_id_index` (`page_id`),
    INDEX `page_resource_resource_id_index` (`resource_id`),
    CONSTRAINT `page_resource_page_id_foreign` 
        FOREIGN KEY (`page_id`) REFERENCES `pages`(`id`) ON DELETE CASCADE,
    CONSTRAINT `page_resource_resource_id_foreign` 
        FOREIGN KEY (`resource_id`) REFERENCES `resources`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Relación: Rutas - Puntos de Interés (con orden secuencial)
CREATE TABLE `point_of_interest_route` (
    `route_id` BIGINT UNSIGNED NOT NULL,
    `point_of_interest_id` BIGINT UNSIGNED NOT NULL,
    `order` INT UNSIGNED NOT NULL COMMENT 'Orden en la secuencia de la ruta',
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`route_id`, `point_of_interest_id`),
    INDEX `poi_route_route_id_index` (`route_id`),
    INDEX `poi_route_poi_id_index` (`point_of_interest_id`),
    CONSTRAINT `poi_route_route_id_foreign` 
        FOREIGN KEY (`route_id`) REFERENCES `routes`(`id`) ON DELETE CASCADE,
    CONSTRAINT `poi_route_poi_id_foreign` 
        FOREIGN KEY (`point_of_interest_id`) REFERENCES `points_of_interest`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Relación: Noticias - Etiquetas
CREATE TABLE `news_tag` (
    `news_id` BIGINT UNSIGNED NOT NULL,
    `tag_id` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`news_id`, `tag_id`),
    INDEX `news_tag_news_id_index` (`news_id`),
    INDEX `news_tag_tag_id_index` (`tag_id`),
    CONSTRAINT `news_tag_news_id_foreign` 
        FOREIGN KEY (`news_id`) REFERENCES `news`(`id`) ON DELETE CASCADE,
    CONSTRAINT `news_tag_tag_id_foreign` 
        FOREIGN KEY (`tag_id`) REFERENCES `tags`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Relación: Rutas - Tipos de Ruta
CREATE TABLE `route_route_type` (
    `route_id` BIGINT UNSIGNED NOT NULL,
    `route_type_id` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`route_id`, `route_type_id`),
    INDEX `route_type_route_id_index` (`route_id`),
    INDEX `route_type_type_id_index` (`route_type_id`),
    CONSTRAINT `route_type_route_id_foreign` 
        FOREIGN KEY (`route_id`) REFERENCES `routes`(`id`) ON DELETE CASCADE,
    CONSTRAINT `route_type_type_id_foreign` 
        FOREIGN KEY (`route_type_id`) REFERENCES `route_types`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Relación: Rutas - Actividades
CREATE TABLE `activity_route` (
    `route_id` BIGINT UNSIGNED NOT NULL,
    `activity_id` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`route_id`, `activity_id`),
    INDEX `activity_route_route_id_index` (`route_id`),
    INDEX `activity_route_activity_id_index` (`activity_id`),
    CONSTRAINT `activity_route_route_id_foreign` 
        FOREIGN KEY (`route_id`) REFERENCES `routes`(`id`) ON DELETE CASCADE,
    CONSTRAINT `activity_route_activity_id_foreign` 
        FOREIGN KEY (`activity_id`) REFERENCES `activities`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Relación: Rutas - Temporadas/Épocas
CREATE TABLE `route_season` (
    `route_id` BIGINT UNSIGNED NOT NULL,
    `season_id` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`route_id`, `season_id`),
    INDEX `route_season_route_id_index` (`route_id`),
    INDEX `route_season_season_id_index` (`season_id`),
    CONSTRAINT `route_season_route_id_foreign` 
        FOREIGN KEY (`route_id`) REFERENCES `routes`(`id`) ON DELETE CASCADE,
    CONSTRAINT `route_season_season_id_foreign` 
        FOREIGN KEY (`season_id`) REFERENCES `seasons`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================================================================
-- 6. DATOS INICIALES (SEEDERS)
-- =========================================================================

-- Inserción de Tipos de Ruta
INSERT INTO `route_types` (`name`, `label`, `created_at`, `updated_at`) VALUES
('circular', 'Circular', NOW(), NOW()),
('linear', 'Linear', NOW(), NOW());

-- Inserción de Actividades
INSERT INTO `activities` (`name`, `label`, `icon`, `created_at`, `updated_at`) VALUES
('hiking', 'Senderismo', 'heroicon-o-map', NOW(), NOW()),
('biking', 'Bicicleta', 'heroicon-o-truck', NOW(), NOW());

-- Inserción de Temporadas
INSERT INTO `seasons` (`name`, `label`, `created_at`, `updated_at`) VALUES
('spring', 'Primavera', NOW(), NOW()),
('summer', 'Verano', NOW(), NOW()),
('autumn', 'Otoño', NOW(), NOW()),
('winter', 'Invierno', NOW(), NOW());

-- Usuario administrador por defecto
-- Contraseña: password (hash generado con bcrypt)
INSERT INTO `users` (`name`, `email`, `password`, `role`, `is_active`, `created_at`, `updated_at`) VALUES
('Administrador', 'admin@actea.com', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1, NOW(), NOW());

-- Usuario creador de prueba
-- Contraseña: password
INSERT INTO `users` (`name`, `email`, `password`, `role`, `is_active`, `created_at`, `updated_at`) VALUES
('Editor de Prueba', 'editor@actea.com', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'creator', 1, NOW(), NOW());

-- Reactiva los checks de claves foráneas
SET FOREIGN_KEY_CHECKS = 1;

-- =========================================================================
-- 7. NOTAS IMPORTANTES
-- =========================================================================

/*
CONVENCIONES SEGUIDAS:
---------------------
1. ✅ Tabla 'users' siguiendo estándar de Laravel
2. ✅ Roles manejados con campo ENUM en users (admin, creator)
3. ✅ Todas las tablas en snake_case minúsculas plural
4. ✅ Todas las claves foráneas como singular_id (user_id, route_id, etc.)
5. ✅ ENUMs con valores en español para contenido visible al editor
6. ✅ ENUMs con valores en inglés para identificadores internos
7. ✅ Timestamps (created_at, updated_at) en todas las tablas
8. ✅ Soft deletes (deleted_at) en tablas principales de contenido
9. ✅ Slugs para URLs amigables en contenido publicable
10. ✅ Índices en campos de búsqueda frecuente

CAMPOS DE ESTADO (status):
-------------------------
- 'borrador': Contenido en proceso de creación
- 'pendiente': Enviado para revisión del administrador
- 'publicado': Aprobado y visible en el frontend

ROLES DE USUARIO:
-----------------
- 'admin': Puede aprobar/rechazar contenido y gestionar usuarios
- 'creator': Puede crear contenido y subirlo para aprobación

CONTRASEÑAS POR DEFECTO:
------------------------
Todos los usuarios de prueba tienen la contraseña: password
IMPORTANTE: Cambiar estas contraseñas en producción

PRÓXIMOS PASOS:
---------------
1. Importar este SQL en MySQL
2. Crear migraciones Laravel equivalentes
3. Generar modelos Eloquent con relaciones
4. Crear recursos de Filament para cada entidad
5. Configurar políticas de autorización
6. Crear seeders con datos de prueba adicionales

COMPATIBILIDAD:
--------------
- Laravel 12.x
- Filament 3.x
- MySQL 8.0+
- PHP 8.2+
*/
