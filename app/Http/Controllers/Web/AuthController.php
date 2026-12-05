<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\LoginRequest;
use App\Http\Requests\Web\RegisterRequest;
use App\Services\AuthService;
use App\Services\CaptchaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private CaptchaService $captcha)
    {
    }

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirigirSegunRol();
        }

        $this->captcha->asegurar();

        return view('auth.login', ['captcha' => session('captcha_pregunta')]);
    }

    public function login(LoginRequest $request, AuthService $auth): RedirectResponse
    {
        $captchaOk = $this->captcha->verificar((int) $request->input('captcha'));
        $this->captcha->refrescar();

        if (!$captchaOk) {
            return back()->withInput($request->only('usuario'))
                ->withErrors(['captcha' => 'La respuesta de la operación es incorrecta.']);
        }

        $usuario = trim((string) $request->input('usuario'));
        $contrasena = (string) $request->input('contrasena');

        // Administrador fijo por compatibilidad con el Certamen 1.
        if ($admin = $auth->adminFijo($usuario, $contrasena)) {
            Auth::login($admin);
            $request->session()->regenerate();

            return redirect()->route('admin.dashboard');
        }

        $user = $auth->porUsuario($usuario);

        if (!$auth->credencialesValidas($user, $contrasena) || $user->rol !== 'comprador') {
            return back()->withInput($request->only('usuario'))
                ->withErrors(['login' => 'El usuario o la contraseña son incorrectos.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('comprador.panel');
    }

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }

        return view('auth.register');
    }

    public function register(RegisterRequest $request, AuthService $auth): RedirectResponse
    {
        $auth->registrarComprador($request->validated());

        return redirect()->route('login')->with('exito', '¡Tu cuenta se creó correctamente! Ya puedes iniciar sesión.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function redirigirSegunRol(): RedirectResponse
    {
        return Auth::user()->rol === 'admin'
            ? redirect()->route('admin.dashboard')
            : redirect()->route('comprador.panel');
    }
}
