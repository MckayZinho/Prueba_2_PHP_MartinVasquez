<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return Auth::user()->rol === 'admin'
                ? redirect()->route('admin.dashboard')
                : redirect()->route('comprador.panel');
        }
        $this->ensureCaptcha();
        return view('auth.login', ['captcha' => session('captcha_pregunta')]);
    }

    public function login(Request $request)
    {
        $request->validate([
            'usuario' => ['required', 'string'],
            'contrasena' => ['required', 'string'],
            'captcha' => ['required', 'integer'],
        ]);

        $captchaOk = ((int)$request->input('captcha') === (int)session('captcha_respuesta'));
        $this->refreshCaptcha();
        if (!$captchaOk) {
            return back()->withInput($request->only('usuario'))
                ->withErrors(['captcha' => 'La respuesta de la operación es incorrecta.']);
        }

        $usuario = trim((string)$request->input('usuario'));
        $contrasena = (string)$request->input('contrasena');

        // Admin fijo (compatibilidad con Certamen 1)
        if ($usuario === 'admin' && $contrasena === '1234') {
            $admin = User::firstOrCreate(
                ['usuario' => 'admin'],
                ['name' => 'Administrador', 'email' => 'admin@local.test', 'password' => Hash::make('1234'), 'rol' => 'admin', 'categoria' => 'admin']
            );
            if ($admin->rol !== 'admin') { $admin->rol = 'admin'; $admin->save(); }
            Auth::login($admin);
            $request->session()->regenerate();
            return redirect()->route('admin.dashboard');
        }

        $user = User::whereRaw('LOWER(usuario) = ?', [mb_strtolower($usuario)])->first();
        if (!$user || !Hash::check($contrasena, $user->password) || $user->rol !== 'comprador') {
            return back()->withInput($request->only('usuario'))
                ->withErrors(['login' => 'El usuario o la contraseña son incorrectos.']);
        }

        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->route('comprador.panel');
    }

    public function showRegister()
    {
        if (Auth::check()) return redirect()->route('home');
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'nombre' => ['required','string','max:100'],
            'apellido' => ['required','string','max:100'],
            'ciudad' => ['required','string','max:100'],
            'usuario' => ['required','string','min:3','max:20','regex:/^[a-zA-Z0-9_]+$/','unique:users,usuario'],
            'contrasena' => ['required','string','min:8','confirmed'],
        ], [
            'usuario.regex' => 'El usuario debe tener entre 3 y 20 caracteres, usando letras, números o guion bajo.',
            'contrasena.confirmed' => 'Las contraseñas no coinciden.',
        ]);

        User::create([
            'name' => $data['nombre'],
            'apellido' => $data['apellido'],
            'ciudad' => $data['ciudad'],
            'usuario' => $data['usuario'],
            'password' => Hash::make($data['contrasena']),
            'rol' => 'comprador',
            'categoria' => 'posible comprador',
        ]);

        return redirect()->route('login')->with('exito', '¡Tu cuenta se creó correctamente! Ya puedes iniciar sesión.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    private function ensureCaptcha(): void
    {
        if (!session()->has('captcha_respuesta')) $this->refreshCaptcha();
    }
    private function refreshCaptcha(): void
    {
        $a = random_int(1,9); $b = random_int(1,9);
        session(['captcha_respuesta' => $a + $b, 'captcha_pregunta' => "$a + $b"]);
    }
}
