<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('pages.inicio');
});

Route::get('/novedades', function () {
    return view('pages.novedades');
});

Route::get('/rutas', function () {
    return view('pages.rutas');
});

Route::get('/actividades', function () {
    return view('pages.actividades');
});

Route::get('/informacion', function () {
    return view('pages.informacion');
});

