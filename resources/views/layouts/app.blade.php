<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'La Rifa')</title>
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}">
    @stack('styles')
</head>
<body>
<header class="navbar">
    <div class="contenedor navbar-interior">
        <a href="{{ $navHome ?? route('home') }}" class="logo">
            <span class="logo-icono">R</span>
            <span>La Rifa</span>
        </a>
        @auth
            <form method="POST" action="{{ route('logout') }}" style="margin:0">
                @csrf
                <button type="submit" class="btn cerrar-sesion">Cerrar sesión</button>
            </form>
        @endauth
    </div>
</header>

<main class="contenedor">
    @if(session('mensaje'))
        <div class="mensaje {{ session('tipoMensaje', 'mensaje-exito') }}" role="status">{{ session('mensaje') }}</div>
    @endif
    @if(session('error'))
        <div class="mensaje mensaje-error" role="alert">{{ session('error') }}</div>
    @endif
    @yield('content')
</main>

<footer class="footer">
    <div class="contenedor"><p>@yield('footer', 'La Rifa · Sistema de rifas')</p></div>
</footer>
@stack('scripts')
</body>
</html>
