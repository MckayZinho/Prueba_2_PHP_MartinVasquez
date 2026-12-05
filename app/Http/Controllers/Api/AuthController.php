<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Services\AuthService;
use App\Services\JwtService;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    public function login(LoginRequest $request, AuthService $auth, JwtService $jwt): JsonResponse
    {
        $usuario = (string) $request->input('usuario');
        $contrasena = (string) $request->input('contrasena');

        // El administrador fijo del Certamen 1 funciona incluso sin seed.
        $user = $auth->adminFijo(trim($usuario), $contrasena);

        if (!$user) {
            $user = $auth->porUsuario($usuario);

            if (!$auth->credencialesValidas($user, $contrasena)) {
                return response()->json(['error' => 'Usuario o contraseña incorrectos.'], 401);
            }
        }

        return response()->json([
            'mensaje' => 'Inicio de sesión exitoso.',
            'usuario' => $user->usuario,
            'token' => $jwt->issue($user),
            'token_type' => 'Bearer',
            'expires_in' => (int) config('jwt.ttl', 3600),
        ]);
    }

    public function logout(): JsonResponse
    {
        // JWT es stateless; el cliente debe descartar el token.
        return response()->json(['mensaje' => 'Sesión cerrada correctamente.']);
    }
}
