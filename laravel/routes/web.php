<?php

use App\Http\Controllers\Web\AdminController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CompradorController;
use App\Http\Controllers\Web\ParticipanteController;
use App\Http\Controllers\Web\PremioController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'showLogin'])->name('home');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/comprobantes/{archivo}', function (string $archivo) {
        $archivo = basename($archivo);
        $path = base_path('../comprobantes/' . $archivo);
        abort_unless(is_file($path), 404);
        $user = auth()->user();
        if ($user->rol !== 'admin') {
            $own = \App\Models\Solicitud::where('user_id', $user->id)->where('comprobante', $archivo)->exists();
            abort_unless($own, 403);
        }
        return response()->file($path);
    })->where('archivo', '[A-Za-z0-9._-]+')->name('comprobante.ver');

    Route::middleware('role:comprador')->group(function () {
        Route::get('/panel', [CompradorController::class, 'panel'])->name('comprador.panel');
        Route::get('/compra', [CompradorController::class, 'compraForm'])->name('comprador.compra');
        Route::post('/compra', [CompradorController::class, 'compraSubmit'])->name('comprador.compra.post');
        Route::get('/rifa', [CompradorController::class, 'rifa'])->name('comprador.rifa');
        Route::post('/rifa/seleccionar', [CompradorController::class, 'rifaSeleccionar'])->name('comprador.rifa.seleccionar');
        Route::post('/rifa/guardar', [CompradorController::class, 'rifaGuardar'])->name('comprador.rifa.guardar');
        Route::get('/mis-solicitudes', [CompradorController::class, 'misSolicitudes'])->name('comprador.solicitudes');
    });

    Route::get('/premios', [PremioController::class, 'index'])->name('premios');

    Route::middleware('role:admin')->group(function () {
        Route::get('/admin', [AdminController::class, 'index'])->name('admin.dashboard');
        Route::post('/admin/solicitud', [AdminController::class, 'accionSolicitud'])->name('admin.solicitud');
        Route::get('/buscar', [ParticipanteController::class, 'buscar'])->name('admin.buscar');
        Route::post('/admin/participantes/actualizar', [ParticipanteController::class, 'actualizar'])->name('admin.participantes.actualizar');
    });
});
