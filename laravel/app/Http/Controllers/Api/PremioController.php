<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Premio;

class PremioController extends Controller
{
    public function index()
    {
        return response()->json(Premio::orderBy('id')->get());
    }
}
