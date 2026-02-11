<?php

namespace App\Http\Controllers;

use App\Models\News;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Página de inicio: hero, novedades. Rutas destacadas se cargan por JS desde GET /api/routes/featured.
     */
    public function index(): View
    {
        $noticiasRecientes = News::published()
            ->recent()
            ->with(['resources'])
            ->limit(3)
            ->get();

        return view('pages.inicio', compact('noticiasRecientes'));
    }
}
