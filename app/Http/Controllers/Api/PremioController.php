<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Premio;
use Illuminate\Http\JsonResponse;

class PremioController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Premio::orderBy('id')->get());
    }
}
