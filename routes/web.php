<?php

use App\Http\Controllers\RutaController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return view('pages.inicio');
});

Route::get('/novedades', function () {
    return view('pages.novedades');
});

Route::get('/rutas', [RutaController::class, 'index'])->name('rutas.index');
Route::get('/api/rutas/datos', [RutaController::class, 'datos'])->name('rutas.datos');

Route::get('/actividades', function () {
    return view('pages.actividades');
});

Route::get('/informacion', function () {
    return view('pages.informacion');
});
