<?php

declare(strict_types=1);

use App\Http\Controllers\Api\FaqController;
use App\Http\Controllers\Api\NewsController;
use App\Http\Controllers\Api\PointOfInterestController;
use App\Http\Controllers\Api\RouteController;
use App\Http\Controllers\Api\ActivityCategoryController;
use App\Http\Controllers\Api\OtherActivityController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Rutas de la API REST para consumo del frontend
| Todas las rutas tienen el prefijo /api automáticamente
|
*/

// Rutas de Noticias
Route::prefix('news')->name('news.')->group(function () {
    
    // GET /api/news - Listado paginado de noticias
    Route::get('/', [NewsController::class, 'index'])->name('index');
    
    // GET /api/news/latest/{count} - Últimas N noticias
    Route::get('/latest/{count?}', [NewsController::class, 'latest'])->name('latest');
    
    // GET /api/news/{slug} - Detalle de una noticia
    Route::get('/{slug}', [NewsController::class, 'show'])->name('show');
});

// Rutas de FAQs
Route::prefix('faqs')->name('faqs.')->group(function () {
    
    // GET /api/faqs - Listado de FAQs agrupadas por categoría
    Route::get('/', [FaqController::class, 'index'])->name('index');
    
    // GET /api/faqs/categories - Lista de categorías con conteo
    Route::get('/categories', [FaqController::class, 'categories'])->name('categories');
});

// Rutas de Rutas de Senderismo
Route::prefix('routes')->name('routes.')->group(function () {
    
    // GET /api/routes/featured - Top 5 rutas más visitadas (para carrusel)
    Route::get('/featured', [RouteController::class, 'featured'])->name('featured');
    
    // GET /api/routes - Listado de rutas para mapa inicial
    Route::get('/', [RouteController::class, 'index'])->name('index');
    
    // GET /api/routes/{id}/modal - Detalle de ruta para modal (por ID)
    Route::get('/{id}/modal', [RouteController::class, 'showModal'])->name('modal');
    
    // GET /api/routes/{slug} - Detalle completo de ruta (por slug)
    Route::get('/{slug}', [RouteController::class, 'show'])->name('show');
    
    // POST /api/routes/{slug}/view - Incrementar contador de visitas
    Route::post('/{slug}/view', [RouteController::class, 'incrementView'])->name('view');
});

// Rutas de Puntos de Interés
Route::prefix('points-of-interest')->name('points-of-interest.')->group(function () {
    
    // GET /api/points-of-interest - Listado de puntos de interés ordenados por visitas
    Route::get('/', [PointOfInterestController::class, 'index'])->name('index');
    
    // GET /api/points-of-interest/{slug} - Detalle completo de punto de interés
    Route::get('/{slug}', [PointOfInterestController::class, 'show'])->name('show');
    
    // POST /api/points-of-interest/{slug}/view - Incrementar contador de visitas
    Route::post('/{slug}/view', [PointOfInterestController::class, 'incrementView'])->name('view');
});

// Rutas de Categorías de Actividades
Route::prefix('activity-categories')->name('activity-categories.')->group(function () {
    
    // GET /api/activity-categories - Lista de categorías ordenadas
    Route::get('/', [ActivityCategoryController::class, 'index'])->name('index');
    
    // GET /api/activity-categories/{slug} - Detalle de categoría con actividades
    Route::get('/{slug}', [ActivityCategoryController::class, 'show'])->name('show');
});

// Rutas de Otras Actividades
Route::prefix('other-activities')->name('other-activities.')->group(function () {
    
    // GET /api/other-activities/{slug} - Detalle completo de actividad
    Route::get('/{slug}', [OtherActivityController::class, 'show'])->name('show');
});
