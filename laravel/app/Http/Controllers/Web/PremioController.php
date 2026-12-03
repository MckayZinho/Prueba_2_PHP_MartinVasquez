<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Premio;

class PremioController extends Controller
{
    public function index()
    {
        $premios = Premio::orderBy('id')->get();
        $volver = auth()->check() && auth()->user()->rol === 'admin' ? route('admin.dashboard') : route('comprador.panel');
        return view('comprador.premios', compact('premios','volver'));
    }
}
