@extends('layouts.app')
@section('title', 'Mi espacio | La Rifa')
@php $navHome = route('comprador.panel'); @endphp
@push('styles')
<style>
.opciones-panel{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:20px;margin:30px 0;}
.opcion-panel{display:flex;flex-direction:column;align-items:flex-start;gap:12px;}
.opcion-panel .btn{margin-top:auto;}
.premios-destacados{position:relative;margin:10px 0 34px;padding:0;border:0;background:transparent;box-shadow:none;}
.premios-cabecera{position:relative;z-index:1;display:flex;align-items:center;justify-content:space-between;gap:18px;flex-wrap:wrap;}
.premios-cabecera h1{margin:12px 0 6px;font-size:clamp(1.7rem,3.2vw,2.3rem);letter-spacing:-.03em;}
.premios-cabecera .texto-suave{margin:0;max-width:520px;}
.premios-brillo{display:grid;place-items:center;width:66px;height:66px;border-radius:50%;background:linear-gradient(135deg,#ffe9a8,#ffb35c);font-size:2rem;box-shadow:0 14px 30px rgba(255,153,64,.35);transform:rotate(-8deg);}
.premios-destacados-lista{position:relative;z-index:1;display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:22px;margin-top:24px;}
.premio-destacado{position:relative;overflow:hidden;padding:0;border:1px solid rgba(81,70,229,.12);border-radius:18px;background:#fff;box-shadow:0 14px 34px rgba(39,31,76,.10);transition:transform .25s ease,box-shadow .25s ease;}
.premio-destacado:hover{transform:translateY(-7px);box-shadow:0 24px 48px rgba(39,31,76,.18);}
.premio-destacado .premio-imagen{position:relative;display:grid;place-items:center;min-height:170px;background:transparent;}
.premio-foto{display:block;width:100%;height:170px;object-fit:contain;padding:14px;background:transparent;}
.premio-emoji{font-size:3.4rem;filter:drop-shadow(0 10px 18px rgba(39,31,76,.18));}
.premio-puesto{position:absolute;top:12px;left:12px;display:inline-flex;align-items:center;padding:5px 11px;border-radius:999px;background:linear-gradient(135deg,#ffe9a8,#ffb35c);color:#7a4a00;font-size:.78rem;font-weight:800;letter-spacing:.02em;box-shadow:0 6px 16px rgba(255,153,64,.35);}
.premio-puesto-2 .premio-puesto{background:linear-gradient(135deg,#eef1f7,#c9d3e3);color:#44506a;}
.premio-puesto-3 .premio-puesto{background:linear-gradient(135deg,#fbe3cf,#e8b088);color:#7a4520;}
.premio-destacado .premio-contenido{display:flex;flex-direction:column;gap:8px;padding:20px;}
.premio-destacado .premio-contenido h3{margin:0;font-size:1.18rem;}
.premio-destacado .premio-contenido p{margin:0;color:var(--texto-suave);font-size:.94rem;line-height:1.5;}
.premio-estado{align-self:flex-start;margin-top:4px;padding:4px 12px;border-radius:999px;background:#e9fbf3;color:#16865b;font-size:.8rem;font-weight:750;}
.premio-estado.entregado{background:#f1eff5;color:#77768a;}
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
    <div class="premios-cabecera">
        <div>
            <span class="etiqueta">🏆 Premios de la rifa</span>
            <h1>Conoce los premios</h1>
            <p class="texto-suave">Estos son los premios disponibles y su estado actual.</p>
        </div>
        <span class="premios-brillo" aria-hidden="true">🏆</span>
    </div>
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
                <article class="premio-destacado premio-puesto-{{ $i + 1 }}">
                    <div class="premio-imagen{{ $img ? ' premio-imagen-con-foto' : '' }}">
                        @if($img)
                            <img class="premio-foto" src="{{ asset($img) }}" alt="{{ $nombre }}">
                        @else
                            <span class="premio-emoji" aria-hidden="true">🏆</span>
                        @endif
                        <span class="premio-puesto">{{ $i + 1 }}° lugar</span>
                    </div>
                    <div class="premio-contenido">
                        <h3>{{ $nombre }}</h3>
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
