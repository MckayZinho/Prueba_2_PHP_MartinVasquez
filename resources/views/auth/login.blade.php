@extends('layouts.app')
@section('title', 'Iniciar sesión | La Rifa')
@section('content')
<section class="tarjeta" style="max-width:480px; margin:60px auto;">
    <span class="etiqueta">Bienvenido</span>
    <h1>Iniciar sesión</h1>
    <p class="texto-suave">Ingresa con tu cuenta para continuar.</p>

    @if($errors->any())
        <div class="mensaje mensaje-error" role="alert">{{ $errors->first() }}</div>
    @endif
    @if(session('exito'))
        <div class="mensaje mensaje-exito" role="status">{{ session('exito') }}</div>
    @endif

    <form class="formulario" method="POST" action="{{ route('login.post') }}">
        @csrf
        <div class="campo">
            <label for="usuario">Usuario</label>
            <input type="text" id="usuario" name="usuario" value="{{ old('usuario') }}" autocomplete="username" required>
        </div>
        <div class="campo">
            <label for="contrasena">Contraseña</label>
            <input type="password" id="contrasena" name="contrasena" autocomplete="current-password" required>
        </div>
        <div class="campo">
            <label for="captcha">Resuelve esta operación: {{ $captcha }}</label>
            <input type="number" id="captcha" name="captcha" inputmode="numeric" required>
        </div>
        <button type="submit" class="btn btn-ancho">Iniciar sesión</button>
    </form>

    <p style="text-align:center; margin-top:20px;">
        ¿No tienes cuenta? <a href="{{ route('register') }}">Regístrate aquí</a>
    </p>
</section>
@endsection
