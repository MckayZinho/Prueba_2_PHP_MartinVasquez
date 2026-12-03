@extends('layouts.app')
@section('title', 'Elegir números | La Rifa')
@php $navHome = route('comprador.panel'); @endphp
@push('styles')
<style>
.leyenda{display:flex;flex-wrap:wrap;gap:16px;margin:20px 0;}
.leyenda span{display:inline-flex;align-items:center;gap:7px;}
.color-numero{width:15px;height:15px;display:inline-block;border-radius:4px;border:1px solid #ddd;}
.numero-grid{display:grid;grid-template-columns:repeat(10,minmax(0,1fr));gap:8px;margin:24px 0;}
.numero-grid form{margin:0;}
.numero{width:100%;min-height:44px;border:1px solid #ddd;border-radius:10px;background:white;color:#24243a;cursor:pointer;font-weight:600;}
.numero.seleccionado{background:#5146e5;color:white;border-color:#5146e5;}
.numero.ocupado{background:#e5e5e5;color:#777;cursor:not-allowed;}
.numero:disabled{opacity:1;}
@media (max-width:600px){.numero-grid{grid-template-columns:repeat(5,minmax(0,1fr));}}
</style>
@endpush
@section('content')
<section class="panel-cabecera">
    <span class="etiqueta">🎟️ Selección de números</span>
    <h1>Elige tus números</h1>
    <p class="texto-suave">Compraste {{ $solicitud->cantidad }} {{ $solicitud->cantidad == 1 ? 'número' : 'números' }}. Selecciona exactamente esa cantidad.</p>
    <p class="texto-suave">Llevas {{ count($seleccionados) }} de {{ $solicitud->cantidad }} números seleccionados.</p>
    <p class="texto-suave">Estado de tu solicitud: <strong>{{ $solicitud->estado }}</strong></p>
</section>

<section class="tarjeta">
    <div class="leyenda">
        <span><i class="color-numero" style="background:#fff"></i> Disponible</span>
        <span><i class="color-numero" style="background:#5146e5"></i> Seleccionado por ti</span>
        <span><i class="color-numero" style="background:#e5e5e5"></i> Reservado oficialmente</span>
    </div>

    @if($mensaje)
        <div class="mensaje {{ $tipoMensaje }}">{{ $mensaje }}</div>
    @endif
    <div class="mensaje">Los números que elijas no quedarán reservados oficialmente hasta que el administrador apruebe tu comprobante.</div>

    <div class="numero-grid">
        @for($numero=1; $numero<=100; $numero++)
            @php
                $sel = in_array($numero, $seleccionados, true);
                $ocup = isset($ocupados[$numero]);
                $clase = 'numero' . ($sel ? ' seleccionado' : ($ocup ? ' ocupado' : ''));
            @endphp
            <form method="POST" action="{{ route('comprador.rifa.seleccionar') }}">
                @csrf
                <input type="hidden" name="numero" value="{{ $numero }}">
                <button type="submit" class="{{ $clase }}" {{ $ocup ? 'disabled' : '' }} aria-label="Número {{ $numero }}">{{ $numero }}</button>
            </form>
        @endfor
    </div>

    <p><strong>Números seleccionados:</strong> {{ count($seleccionados) ? implode(', ', $seleccionados) : 'Todavía no has seleccionado números.' }}</p>

    <form method="POST" action="{{ route('comprador.rifa.guardar') }}">
        @csrf
        <button type="submit" class="btn btn-ancho" {{ count($seleccionados) !== (int)$solicitud->cantidad ? 'disabled' : '' }}>Guardar mis números para revisión</button>
    </form>

    <div class="mensaje" style="margin-top:20px;">
        Precio por número: <strong>${{ number_format($solicitud->precio_unitario,0,',','.') }}</strong>
        · Total a pagar: <strong>${{ number_format($solicitud->total,0,',','.') }}</strong>
    </div>
    <p style="margin-top:20px;"><a href="{{ route('comprador.panel') }}">← Volver al panel</a></p>
</section>
@endsection
