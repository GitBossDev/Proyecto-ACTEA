<?php

namespace App\Http\Controllers;

use App\Models\News;
use App\Models\Route;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Página de inicio: hero, rutas destacadas (API routes), novedades.
     */
    public function index(): View
    {
        $rutasDestacadas = Route::published()
            ->with(['resources'])
            ->inRandomOrder()
            ->limit(5)
            ->get();

        $noticiasRecientes = News::published()
            ->recent()
            ->with(['resources'])
            ->limit(3)
            ->get();

        return view('pages.inicio', compact('rutasDestacadas', 'noticiasRecientes'));
    }
}
