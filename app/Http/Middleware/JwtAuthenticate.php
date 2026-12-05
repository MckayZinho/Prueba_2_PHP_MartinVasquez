<?php

namespace App\Http\Middleware;

use App\Services\JwtService;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class JwtAuthenticate
{
    public function __construct(private JwtService $jwt)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $header = $request->header('Authorization', '');
        if (!preg_match('/^Bearer\s+(.*)$/i', $header, $m)) {
            return response()->json(['error' => 'Token JWT requerido.'], 401);
        }

        try {
            $payload = $this->jwt->decode(trim($m[1]));
        } catch (\Throwable $e) {
            return response()->json(['error' => 'Token JWT inválido o expirado.'], 401);
        }

        $user = User::find($payload->sub ?? 0);
        if (!$user) {
            return response()->json(['error' => 'Usuario no encontrado.'], 401);
        }

        $request->setUserResolver(fn () => $user);
        auth()->setUser($user);
        return $next($request);
    }
}
