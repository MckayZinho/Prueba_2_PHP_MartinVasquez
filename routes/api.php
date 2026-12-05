<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ParticipanteController;
use App\Http\Controllers\Api\PremioController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('jwt.auth')->group(function () {
    Route::get('/logout', [AuthController::class, 'logout']);

    Route::get('/participantes', [ParticipanteController::class, 'index']);
    Route::post('/registrar_participante', [ParticipanteController::class, 'store']);
    Route::post('/actualizar_participante', [ParticipanteController::class, 'update']);
    Route::get('/eliminar_participante', [ParticipanteController::class, 'destroy']);

    Route::get('/premios', [PremioController::class, 'index']);
});
