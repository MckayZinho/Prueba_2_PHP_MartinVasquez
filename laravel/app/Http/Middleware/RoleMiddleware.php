<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();
        if (!$user) {
            if ($request->expectsJson()) return response()->json(['error' => 'No autenticado.'], 401);
            return redirect()->route('login');
        }
        if ($user->rol !== $role) {
            if ($request->expectsJson()) return response()->json(['error' => 'No autorizado.'], 403);
            return $user->rol === 'admin' ? redirect()->route('admin.dashboard') : redirect()->route('comprador.panel');
        }
        return $next($request);
    }
}
