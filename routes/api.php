<?php

declare(strict_types=1);

use App\Http\Controllers\Api\FaqController;
use App\Http\Controllers\Api\NewsController;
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
