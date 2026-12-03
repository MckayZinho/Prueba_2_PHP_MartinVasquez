@extends('layouts.app')
@section('title', 'Crear cuenta | La Rifa')
@push('styles')
<style>
.registro-contenedor{width:100%;max-width:480px;margin:40px auto;padding:24px;}
.registro-formulario{display:flex;flex-direction:column;gap:16px;margin-top:24px;}
.registro-formulario label{display:block;margin-bottom:6px;}
.registro-formulario input{box-sizing:border-box;width:100%;padding:12px;border:1px solid #bbb;border-radius:8px;font:inherit;}
.registro-formulario button{width:100%;padding:13px;cursor:pointer;font:inherit;}
.registro-mensaje{padding:12px;margin-top:16px;border-radius:8px;overflow-wrap:anywhere;}
.registro-error{background:#ffe7e7;color:#8b1717;}
</style>
@endpush
@section('content')
<section class="registro-contenedor">
    <header style="text-align:center; margin-bottom:24px;">
        <a href="{{ route('home') }}" class="logo" style="justify-content:center; text-decoration:none;">
            <span class="logo-icono">R</span><span>La Rifa</span>
        </a>
        <p>Crea tu cuenta y prepárate para participar.</p>
    </header>

    <div class="tarjeta">
        <h1>Crear una cuenta</h1>
        <p>Ingresa tus datos para registrarte.</p>

        @if($errors->any())
            <div class="registro-mensaje registro-error" role="alert">{{ $errors->first() }}</div>
        @endif

        <form class="registro-formulario" method="POST" action="{{ route('register.post') }}">
            @csrf
            <div><label for="nombre">Nombre</label><input type="text" id="nombre" name="nombre" maxlength="100" value="{{ old('nombre') }}" required></div>
            <div><label for="apellido">Apellido</label><input type="text" id="apellido" name="apellido" maxlength="100" value="{{ old('apellido') }}" required></div>
            <div><label for="ciudad">Ciudad</label><input type="text" id="ciudad" name="ciudad" maxlength="100" value="{{ old('ciudad') }}" required></div>
            <div>
                <label for="usuario">Nombre de usuario</label>
                <input type="text" id="usuario" name="usuario" minlength="3" maxlength="20" pattern="[a-zA-Z0-9_]+" value="{{ old('usuario') }}" placeholder="Ejemplo: jugador123" required>
                <small>Entre 3 y 20 caracteres: letras, números o guion bajo.</small>
            </div>
            <div>
                <label for="contrasena">Contraseña</label>
                <input type="password" id="contrasena" name="contrasena" minlength="8" autocomplete="new-password" required>
                <small>Mínimo 8 caracteres.</small>
            </div>
            <div>
                <label for="contrasena_confirmation">Confirmar contraseña</label>
                <input type="password" id="contrasena_confirmation" name="contrasena_confirmation" minlength="8" autocomplete="new-password" required>
            </div>
            <button type="submit" class="btn btn-ancho">Crear mi cuenta</button>
        </form>
        <p class="registro-enlace" style="margin-top:20px;text-align:center;">¿Ya tienes cuenta? <a href="{{ route('login') }}">Inicia sesión</a></p>
    </div>
</section>
@endsection
