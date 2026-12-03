@extends('layouts.app')
@section('title', 'Mi espacio | La Rifa')
@php $navHome = route('comprador.panel'); @endphp
@push('styles')
<style>
.opciones-panel{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:20px;margin:30px 0;}
.opcion-panel{display:flex;flex-direction:column;align-items:flex-start;gap:12px;}
.opcion-panel .btn{margin-top:auto;}
.premios-destacados{margin:10px 0 34px;}
.premios-destacados-lista{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:20px;}
.premio-destacado{overflow:hidden;padding:0;}
.premio-destacado .premio-imagen{min-height:150px;}
.premio-foto{display:block;width:100%;height:150px;object-fit:contain;background:#fff;}
.premio-destacado .premio-contenido{padding:20px;}
.numeros-panel{margin:0 0 34px;}
.numeros-panel-cabecera{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;}
.numeros-panel-grid{display:grid;grid-template-columns:repeat(10,minmax(0,1fr));gap:8px;margin-top:18px;}
.numero-panel{display:grid;place-items:center;min-height:42px;border:1px solid #bcebd6;border-radius:9px;background:#edfff6;color:#16865b;font-weight:750;}
.numero-panel.ocupado{border-color:#f3c8cd;background:#fff1f2;color:#c03948;}
.leyenda-numeros{display:flex;gap:14px;flex-wrap:wrap;color:var(--texto-suave);font-size:.9rem;}
.leyenda-numeros span::before{content:'';display:inline-block;width:11px;height:11px;margin-right:5px;border-radius:3px;vertical-align:-1px;}
.leyenda-disponible::before{background:#edfff6;border:1px solid #bcebd6;}
.leyenda-ocupado::before{background:#fff1f2;border:1px solid #f3c8cd;}
@media (max-width:520px){.numeros-panel-grid{grid-template-columns:repeat(5,minmax(0,1fr));}}
</style>
@endpush
@section('content')
<section class="tarjeta premios-destacados">
    <span class="etiqueta">🏆 Premios de la rifa</span>
    <h1>Conoce los premios</h1>
    <p class="texto-suave">Estos son los premios disponibles y su estado actual.</p>
    @if($premios->isEmpty())
        <p>No hay premios registrados por el momento.</p>
    @else
        <div class="premios-destacados-lista">
            @foreach($premios as $i => $premio)
                @php
                    $nombre = trim($premio->nombre);
                    $norm = mb_strtolower($nombre);
                    $img = match($norm) { 'notebook' => 'img/premios/notebook.jpg', 'audifonos','audífonos' => 'img/premios/audifonos.jpg', 'gift card','giftcard' => 'img/premios/giftcard.png', default => '' };
                    $entregado = mb_strtolower(trim($premio->estado)) === 'entregado';
                @endphp
                <article class="tarjeta premio-tarjeta premio-destacado">
                    <div class="premio-imagen{{ $img ? ' premio-imagen-con-foto' : '' }}">
                        @if($img)
                            <img class="premio-foto" src="{{ asset($img) }}" alt="{{ $nombre }}">
                        @else
                            <span class="premio-numero">{{ $i+1 }}°</span>🏆
                        @endif
                    </div>
                    <div class="premio-contenido">
                        <h2>{{ $nombre }}</h2>
                        <p>{{ $premio->descripcion ?? 'Sin descripción' }}</p>
                        <span class="premio-estado {{ $entregado ? 'entregado' : '' }}">{{ $entregado ? '✓ Entregado' : $premio->estado }}</span>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>

<section class="panel-cabecera">
    <span class="etiqueta">Área de participante</span>
    <h1>¡Bienvenido, {{ auth()->user()->usuario }}!</h1>
    <p class="texto-suave">Desde aquí puedes comprar números, consultar las solicitudes y conocer los premios de La Rifa.</p>
</section>

<section class="opciones-panel">
    <article class="tarjeta opcion-panel">
        <h2>🎟️ Comprar números</h2>
        <p class="texto-suave">Indica cuántos números deseas comprar, sigue las instrucciones y continúa con la selección de números.</p>
        <a href="{{ route('comprador.compra') }}" class="btn">Comprar números →</a>
    </article>
    <article class="tarjeta opcion-panel">
        <h2>📋 Mis solicitudes</h2>
        <p class="texto-suave">Consulta el estado de tus solicitudes de participación.</p>
        <a href="{{ route('comprador.solicitudes') }}" class="btn">Ver mis solicitudes →</a>
    </article>
</section>

<section class="tarjeta numeros-panel">
    <div class="numeros-panel-cabecera">
        <div>
            <h2>Números de la rifa</h2>
            <p class="texto-suave">Estado actualizado de los números reservados.</p>
        </div>
        <div class="leyenda-numeros" aria-label="Leyenda de números">
            <span class="leyenda-disponible">Disponible</span>
            <span class="leyenda-ocupado">Reservado</span>
        </div>
    </div>
    <div class="numeros-panel-grid">
        @for($n=1; $n<=100; $n++)
            <span class="numero-panel {{ isset($ocupadosMap[$n]) ? 'ocupado' : '' }}">{{ $n }}</span>
        @endfor
    </div>
</section>
@endsection
