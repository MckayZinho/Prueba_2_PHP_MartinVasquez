@extends('layouts.app')
@section('title', 'Compra de números | La Rifa')
@php $navHome = route('comprador.panel'); @endphp
@section('content')
<section class="panel-cabecera">
    <span class="etiqueta">🎟️ Primer paso</span>
    <h1>Compra tus números</h1>
    <p class="texto-suave">Elige cuántos números quieres y adjunta tu comprobante para continuar a la selección.</p>
</section>

<section class="tarjeta">
    <h2>1. ¿Cuántos números quieres?</h2>
    <form class="formulario" method="POST" action="{{ route('comprador.compra.post') }}" enctype="multipart/form-data">
        @csrf
        <div class="campo">
            <label for="cantidad">Cantidad de números (1 a 100)</label>
            <input type="number" id="cantidad" name="cantidad" min="1" max="100" value="{{ old('cantidad', 1) }}" required>
            <span class="ayuda-campo">Cada número cuesta $2.000.</span>
        </div>
        <div class="campo">
            <label for="comprobante">2. Adjunta tu comprobante</label>
            <input type="file" id="comprobante" name="comprobante" accept=".jpg,.jpeg,.png,.webp,.gif,image/*" required>
            <span class="ayuda-campo">JPG, PNG, WEBP o GIF. Máximo 5 MB.</span>
        </div>
        @if($errors->any() || session('error'))
            <div class="mensaje mensaje-error" role="alert">{{ session('error') ?? $errors->first() }}</div>
        @endif
        <div class="tarjeta" style="background:#fffaf3;">
            <p class="texto-suave">Precio por número</p>
            <h3>$2.000</h3>
            <p class="texto-suave">Ejemplo: 3 números = $6.000.</p>
            <p class="texto-suave">Tu comprobante quedará pendiente de revisión.</p>
        </div>
        <button type="submit" class="btn btn-ancho">Enviar comprobante y elegir números →</button>
    </form>
    <p class="texto-suave" style="margin-top:18px;">El envío del comprobante no confirma por sí solo el pago. El administrador deberá revisarlo.</p>
</section>
<p style="margin:25px 0;"><a href="{{ route('comprador.panel') }}">← Volver al panel</a></p>
@endsection
