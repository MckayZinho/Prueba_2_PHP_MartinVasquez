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
.numero{width:100%;min-height:44px;border:1px solid #ddd;border-radius:10px;background:white;color:#24243a;cursor:pointer;font-weight:600;transition:background-color .15s ease,color .15s ease,border-color .15s ease,transform .1s ease;}
.numero:not(.ocupado):hover{border-color:#5146e5;}
.numero:not(.ocupado):active{transform:scale(.94);}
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
    <p class="texto-suave" id="contador-seleccionados">Llevas {{ count($seleccionados) }} de {{ $solicitud->cantidad }} números seleccionados.</p>
    <p class="texto-suave">Estado de tu solicitud: <strong>{{ $solicitud->estado }}</strong></p>
</section>

<section class="tarjeta">
    <div class="leyenda">
        <span><i class="color-numero" style="background:#fff"></i> Disponible</span>
        <span><i class="color-numero" style="background:#5146e5"></i> Seleccionado por ti</span>
        <span><i class="color-numero" style="background:#e5e5e5"></i> Reservado oficialmente</span>
    </div>

    <div id="mensaje-rifa" class="mensaje mensaje-error" role="status" hidden></div>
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
                <button type="submit" class="{{ $clase }}" data-numero="{{ $numero }}" aria-pressed="{{ $sel ? 'true' : 'false' }}" {{ $ocup ? 'disabled' : '' }} aria-label="Número {{ $numero }}">{{ $numero }}</button>
            </form>
        @endfor
    </div>

    <p><strong>Números seleccionados:</strong> <span id="lista-seleccionados">{{ count($seleccionados) ? implode(', ', $seleccionados) : 'Todavía no has seleccionado números.' }}</span></p>

    <form method="POST" action="{{ route('comprador.rifa.guardar') }}">
        @csrf
        <button type="submit" id="btn-guardar-numeros" class="btn btn-ancho" {{ count($seleccionados) !== (int)$solicitud->cantidad ? 'disabled' : '' }}>Guardar mis números para revisión</button>
    </form>

    <div class="mensaje" style="margin-top:20px;">
        Precio por número: <strong>${{ number_format($solicitud->precio_unitario,0,',','.') }}</strong>
        · Total a pagar: <strong>${{ number_format($solicitud->total,0,',','.') }}</strong>
    </div>
    <p style="margin-top:20px;"><a href="{{ route('comprador.panel') }}">← Volver al panel</a></p>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var grid = document.querySelector('.numero-grid');
    if (!grid) return;

    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrf = csrfMeta ? csrfMeta.content : '';
    var contador = document.getElementById('contador-seleccionados');
    var lista = document.getElementById('lista-seleccionados');
    var guardar = document.getElementById('btn-guardar-numeros');
    var aviso = document.getElementById('mensaje-rifa');
    var botones = function () {
        return Array.prototype.slice.call(grid.querySelectorAll('button.numero'));
    };

    function mostrarAviso(texto) {
        if (!aviso) return;
        aviso.textContent = texto;
        aviso.className = 'mensaje mensaje-error';
        aviso.hidden = false;
    }

    function pintarSeleccion(seleccionados, cantidad) {
        var elegidos = seleccionados.map(Number);
        var conjunto = new Set(elegidos);

        botones().forEach(function (boton) {
            var numero = Number(boton.dataset.numero);
            var seleccionado = conjunto.has(numero);
            boton.classList.toggle('seleccionado', seleccionado);
            boton.setAttribute('aria-pressed', seleccionado ? 'true' : 'false');
        });

        if (contador) {
            contador.textContent = 'Llevas ' + elegidos.length + ' de ' + cantidad + ' números seleccionados.';
        }
        if (lista) {
            lista.textContent = elegidos.length
                ? elegidos.slice().sort(function (a, b) { return a - b; }).join(', ')
                : 'Todavía no has seleccionado números.';
        }
        if (guardar) {
            guardar.disabled = elegidos.length !== Number(cantidad);
        }
    }

    function marcarOcupados(ocupados) {
        var reservados = new Set(ocupados.map(Number));
        botones().forEach(function (boton) {
            if (reservados.has(Number(boton.dataset.numero))) {
                boton.classList.add('ocupado');
                boton.classList.remove('seleccionado');
                boton.disabled = true;
            }
        });
    }

    grid.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', async function (evento) {
            evento.preventDefault();

            var boton = form.querySelector('button.numero');
            if (!boton || boton.disabled) return;

            boton.disabled = true;

            try {
                var respuesta = await fetch(form.action, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf
                    },
                    body: new URLSearchParams(new FormData(form))
                });

                var datos = await respuesta.json().catch(function () { return {}; });

                if (!respuesta.ok) {
                    mostrarAviso(datos.error || 'No se pudo actualizar el número. Intenta nuevamente.');
                }

                if (Array.isArray(datos.seleccionados)) {
                    pintarSeleccion(datos.seleccionados, datos.cantidad);
                }
                if (Array.isArray(datos.ocupados)) {
                    marcarOcupados(datos.ocupados);
                }
            } catch (error) {
                mostrarAviso('No se pudo conectar con el servidor. Revisa tu conexión e intenta nuevamente.');
            } finally {
                if (!boton.classList.contains('ocupado')) {
                    boton.disabled = false;
                }
            }
        });
    });
});
</script>
@endpush
