@extends('layouts.app')
@section('title', 'Mis solicitudes | La Rifa')
@php $navHome = route('comprador.panel'); @endphp
@push('styles')
<style>
.solicitudes-cabecera{padding:38px 0 24px;}
.solicitud-lista{display:grid;gap:20px;}
.solicitud-detalle{display:grid;gap:10px;}
.solicitud-detalle p{margin:0;}
.estado-solicitud{display:inline-block;width:fit-content;padding:6px 12px;border-radius:999px;font-weight:750;}
.estado-aprobada{background:#edfff6;color:#16865b;}
.estado-rechazada{background:#fff1f2;color:#c03948;}
.estado-pendiente{background:#fff0e9;color:#b84e31;}
.numeros-solicitud{display:flex;flex-wrap:wrap;gap:8px;}
.numero-solicitud{padding:5px 10px;border-radius:8px;background:#f1efff;color:var(--primario);font-weight:750;}
</style>
@endpush
@section('content')
<section class="solicitudes-cabecera">
    <span class="etiqueta">Área de participante</span>
    <h1>Mis solicitudes</h1>
    <p class="texto-suave">Consulta el estado de tus solicitudes de participación.</p>
</section>

@if($solicitudes->isEmpty())
    <section class="tarjeta">
        <h2>Aún no tienes solicitudes</h2>
        <p class="texto-suave">Cuando realices una compra, aparecerá aquí.</p>
        <a class="btn" href="{{ route('comprador.compra') }}">Comprar números</a>
    </section>
@else
    <section class="solicitud-lista">
        @foreach($solicitudes as $solicitud)
            @php
                $estado = $solicitud->estado ?? 'pendiente';
                $nums = is_array($solicitud->numeros) ? $solicitud->numeros : [];
                $clase = match(strtolower($estado)) { 'aprobada'=>'estado-aprobada','rechazada'=>'estado-rechazada', default=>'estado-pendiente' };
            @endphp
            <article class="tarjeta solicitud-detalle">
                <h2>Solicitud #{{ $solicitud->id }}</h2>
                <span class="estado-solicitud {{ $clase }}">{{ ucfirst($estado) }}</span>
                <p><strong>Fecha:</strong> {{ $solicitud->created_at?->format('Y-m-d H:i:s') }}</p>
                <p><strong>Cantidad:</strong> {{ $solicitud->cantidad }}</p>
                <p><strong>Total:</strong> ${{ number_format($solicitud->total, 0, ',', '.') }}</p>
                <div>
                    <strong>Números seleccionados:</strong>
                    @if(empty($nums))
                        <span class="texto-suave">Pendientes de selección.</span>
                    @else
                        <div class="numeros-solicitud">
                            @foreach($nums as $n)
                                <span class="numero-solicitud">{{ (int)$n }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>
                @if($solicitud->comprobante)
                    <p><a href="{{ route('comprobante.ver', ['archivo' => basename($solicitud->comprobante)]) }}" target="_blank" rel="noopener">Ver comprobante</a></p>
                @endif
            </article>
        @endforeach
    </section>
@endif
@endsection
