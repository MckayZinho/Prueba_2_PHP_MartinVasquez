<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request, JwtService $jwt)
    {
        $data = $request->json()->all();
        $usuario = $data['usuario'] ?? '';
        $contrasena = $data['contrasena'] ?? '';

        if (!is_string($usuario) || !is_string($contrasena)) {
            return response()->json(['error' => 'Debes enviar usuario y contraseña.'], 400);
        }

        $user = User::whereRaw('LOWER(usuario) = ?', [mb_strtolower($usuario)])->first();
        if (!$user || !Hash::check($contrasena, $user->password)) {
            return response()->json(['error' => 'Usuario o contraseña incorrectos.'], 401);
        }

        $token = $jwt->issue($user);
        return response()->json([
            'mensaje' => 'Inicio de sesión exitoso.',
            'usuario' => $user->usuario,
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => (int) env('JWT_TTL', 3600),
        ]);
    }

    public function logout(Request $request)
    {
        // JWT es stateless; el cliente debe descartar el token.
        return response()->json(['mensaje' => 'Sesión cerrada correctamente.']);
    }
}
