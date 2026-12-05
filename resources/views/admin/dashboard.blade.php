@extends('layouts.app')
@section('title', 'Administración | La Rifa')
@php $navHome = route('admin.dashboard'); @endphp
@section('footer', 'La Rifa · Administración')
@push('styles')
<style>
.solicitud-admin{border:1px solid #d7dce2;border-radius:10px;margin:10px 0;overflow:hidden;background:#fff;}
.estadisticas-admin{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:16px;margin:0 0 28px;}
.estadistica-admin{padding:18px;border:1px solid var(--borde);border-radius:16px;background:#fff;box-shadow:var(--sombra);}
.estadistica-admin span{display:block;color:var(--texto-suave);font-size:.88rem;}
.estadistica-admin strong{display:block;margin-top:5px;color:var(--primario);font-size:1.65rem;}
.resumen-solicitud{display:flex;align-items:center;flex-wrap:wrap;gap:12px;padding:15px;cursor:pointer;list-style:none;}
.resumen-solicitud::-webkit-details-marker{display:none;}
.resumen-solicitud:hover{background:#f5f7fa;}
.indicador-abrir{margin-left:auto;color:#555;}
.contenido-solicitud{padding:15px;border-top:1px solid #e5e7eb;overflow-wrap:anywhere;}
.comprobante-admin{display:block;max-width:100%;max-height:350px;object-fit:contain;margin:12px 0;border:1px solid #ddd;border-radius:8px;}
.estado-pendiente{color:#8a5700;font-weight:bold;}.estado-aprobada{color:#187044;font-weight:bold;}.estado-rechazada{color:#b42318;font-weight:bold;}
.acciones-admin{display:flex;flex-wrap:wrap;gap:10px;margin-top:15px;}
.btn-rechazar{background:#b42318;color:white;}
.mensaje{padding:12px 15px;margin:15px 0;border-radius:8px;}
.mensaje-exito{background:#e7f7ed;color:#17663a;}.mensaje-error{background:#fdebea;color:#a11b1b;}
.resumen-numeros{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin:20px 0;}
.resumen-numero{border:1px solid #eeeaf2;border-radius:14px;padding:16px;background:#fff;}
.resumen-numero strong{display:block;font-size:1.8rem;margin-top:5px;}
.leyenda-numeros{display:flex;flex-wrap:wrap;gap:16px;margin:20px 0;}
.leyenda-item{display:inline-flex;align-items:center;gap:8px;}
.punto-leyenda{width:14px;height:14px;border-radius:4px;display:inline-block;}
.punto-disponible{background:#dcfce7;border:1px solid #16a34a;}.punto-ocupado{background:#fee2e2;border:1px solid #dc2626;}
.cuadricula-numeros{display:grid;grid-template-columns:repeat(10,minmax(0,1fr));gap:8px;margin:20px 0;}
.numero-rifa{min-width:0;aspect-ratio:1;display:flex;flex-direction:column;align-items:center;justify-content:center;border-radius:10px;font-size:clamp(.75rem,2vw,1rem);font-weight:700;border:1px solid transparent;overflow:hidden;}
.numero-disponible{background:#dcfce7;color:#166534;border-color:#86efac;}.numero-ocupado{background:#fee2e2;color:#991b1b;border-color:#fca5a5;}
.numero-rifa small{font-size:.65rem;font-weight:500;margin-top:3px;}
.tarjetas-admin{display:flex;justify-content:center;align-items:stretch;gap:24px;flex-wrap:wrap;margin:30px auto;max-width:1100px;}
.tarjeta-admin-enlace{flex:1;min-width:240px;max-width:350px;}
.tarjeta-participantes{flex:1;min-width:240px;max-width:350px;}
.tarjeta-participantes[open]{flex-basis:100%;max-width:100%;}
.tarjeta-participantes>summary{cursor:pointer;list-style:none;}.tarjeta-participantes>summary::-webkit-details-marker{display:none;}
.lista-participantes{margin-top:20px;overflow-x:auto;}
.tabla-participantes{width:100%;min-width:700px;border-collapse:collapse;}
.tabla-participantes th,.tabla-participantes td{padding:12px;border-bottom:1px solid #e5e7eb;text-align:left;vertical-align:middle;}
.tabla-participantes th{background:#f5f7fa;}
.formulario-participante{display:flex;align-items:center;flex-wrap:wrap;gap:8px;}
.formulario-participante input{box-sizing:border-box;width:145px;max-width:100%;padding:9px;border:1px solid #d1d5db;border-radius:6px;}
.resultado-participante{margin-top:12px;font-weight:bold;}.resultado-participante.exito{color:#187044;}.resultado-participante.fallo{color:#b42318;}
@media (max-width:520px){.cuadricula-numeros{gap:4px;}.numero-rifa{border-radius:6px;}.numero-rifa small{font-size:.55rem;}}
</style>
@endpush
@section('content')
<section class="panel-cabecera">
    <span class="etiqueta">Área privada</span>
    <h1>Panel de administración</h1>
    <p class="texto-suave">Bienvenido, {{ auth()->user()->usuario }}.</p>
</section>

@if(session('mensaje'))<div class="mensaje mensaje-exito" role="status">{{ session('mensaje') }}</div>@endif
@if(session('error'))<div class="mensaje mensaje-error" role="alert">{{ session('error') }}</div>@endif

<section class="estadisticas-admin" aria-label="Resumen estadístico">
    <div class="estadistica-admin"><span>Usuarios registrados</span><strong>{{ $usuarios->count() }}</strong></div>
    <div class="estadistica-admin"><span>Participantes</span><strong>{{ $participantes->count() }}</strong></div>
    <div class="estadistica-admin"><span>Solicitudes pendientes</span><strong>{{ $stats['pendientes'] }}</strong></div>
    <div class="estadistica-admin"><span>Solicitudes aprobadas</span><strong>{{ $stats['aprobadas'] }}</strong></div>
    <div class="estadistica-admin"><span>Solicitudes rechazadas</span><strong>{{ $stats['rechazadas'] }}</strong></div>
    <div class="estadistica-admin"><span>Números reservados</span><strong>{{ $stats['ocupados'] }}/100</strong></div>
    <div class="estadistica-admin"><span>Total aprobado</span><strong>${{ number_format($stats['montoAprobado'],0,',','.') }}</strong></div>
</section>

@if($seccion === 'reservas')
    <section class="tarjeta">
        <h2>🎟️ Estado de los números</h2>
        <p class="texto-suave">Consulta los 100 números y revisa cuáles están ocupados o disponibles.</p>
        <div class="resumen-numeros">
            <div class="resumen-numero"><span>🔢 Total de números</span><strong>100</strong></div>
            <div class="resumen-numero"><span>🔴 Ocupados</span><strong>{{ $stats['ocupados'] }}</strong></div>
            <div class="resumen-numero"><span>🟢 Disponibles</span><strong>{{ $stats['disponibles'] }}</strong></div>
        </div>
        <div class="leyenda-numeros">
            <span class="leyenda-item"><span class="punto-leyenda punto-disponible"></span>Disponible</span>
            <span class="leyenda-item"><span class="punto-leyenda punto-ocupado"></span>Ocupado</span>
        </div>
        <div class="cuadricula-numeros">
            @for($n=1;$n<=100;$n++)
                @php $ocup = isset($numerosOcupados[$n]); @endphp
                <div class="numero-rifa {{ $ocup ? 'numero-ocupado' : 'numero-disponible' }}" title="Número {{ $n }}: {{ $ocup ? 'ocupado' : 'disponible' }}">
                    <span>{{ $n }}</span><small>{{ $ocup ? 'Ocupado' : 'Libre' }}</small>
                </div>
            @endfor
        </div>
        <a href="{{ route('admin.dashboard') }}" class="btn">← Volver al panel</a>
    </section>
@else
    <section class="tarjeta" id="comprobantes">
        <h2>📁 Comprobantes y solicitudes</h2>
        <p class="texto-suave">Pulsa una solicitud para abrirla y revisar sus detalles.</p>
        @if($solicitudes->isEmpty())
            <p>No hay solicitudes registradas todavía.</p>
        @else
            @foreach($solicitudes as $solicitud)
                @php
                    $estado = $solicitud->estado ?? 'pendiente';
                    $claseEstado = match($estado){'aprobada'=>'estado-aprobada','rechazada'=>'estado-rechazada',default=>'estado-pendiente'};
                    $nums = is_array($solicitud->numeros) ? $solicitud->numeros : [];
                    $nombreCompleto = trim(($solicitud->nombre ?? '') . ' ' . ($solicitud->apellido ?? ''));
                    $archivo = basename((string)($solicitud->comprobante ?? ''));
                @endphp
                <details class="solicitud-admin">
                    <summary class="resumen-solicitud">
                        <strong>Solicitud #{{ $solicitud->id }} — {{ $nombreCompleto !== '' ? $nombreCompleto : $solicitud->usuario }}</strong>
                        <span class="{{ $claseEstado }}">{{ ucfirst($estado) }}</span>
                        <span class="indicador-abrir">Ver detalles ▾</span>
                    </summary>
                    <div class="contenido-solicitud">
                        <p><strong>Nombre:</strong> {{ $solicitud->nombre }}</p>
                        <p><strong>Apellido:</strong> {{ $solicitud->apellido }}</p>
                        <p><strong>Usuario:</strong> {{ $solicitud->usuario }}</p>
                        <p><strong>Cantidad:</strong> {{ $solicitud->cantidad }} número(s)</p>
                        <p><strong>Monto:</strong> ${{ number_format($solicitud->total,0,',','.') }}</p>
                        <p><strong>Fecha:</strong> {{ $solicitud->created_at?->format('Y-m-d H:i:s') }}</p>
                        <p><strong>Números seleccionados:</strong>
                            @if(count($nums)) {{ implode(', ', $nums) }} @else Todavía no selecciona sus números. @endif
                        </p>
                        <h4>Comprobante de pago</h4>
                        @if($archivo !== '')
                            <a href="{{ route('comprobante.ver', ['archivo'=>$archivo]) }}" target="_blank" rel="noopener noreferrer">
                                <img class="comprobante-admin" src="{{ route('comprobante.ver', ['archivo'=>$archivo]) }}" alt="Comprobante de pago" loading="lazy">
                            </a>
                        @else
                            <p>No se encontró el archivo del comprobante.</p>
                        @endif

                        @if($estado === 'pendiente')
                            <div class="acciones-admin">
                                <form method="POST" action="{{ route('admin.solicitud') }}" onsubmit="return confirm('¿Confirmas la aprobación de esta solicitud?');">
                                    @csrf
                                    <input type="hidden" name="accion" value="aprobar">
                                    <input type="hidden" name="solicitud_id" value="{{ $solicitud->id }}">
                                    <button type="submit" class="btn">Aprobar solicitud</button>
                                </form>
                                <form method="POST" action="{{ route('admin.solicitud') }}" onsubmit="return confirm('¿Seguro que quieres rechazar esta solicitud?');">
                                    @csrf
                                    <input type="hidden" name="accion" value="rechazar">
                                    <input type="hidden" name="solicitud_id" value="{{ $solicitud->id }}">
                                    <button type="submit" class="btn btn-rechazar">Rechazar solicitud</button>
                                </form>
                            </div>
                        @elseif($solicitud->fecha_revision)
                            <p><strong>Fecha de revisión:</strong> {{ $solicitud->fecha_revision }}</p>
                        @endif
                    </div>
                </details>
            @endforeach
        @endif
    </section>

    <section class="tarjetas-admin">
        <article class="tarjeta tarjeta-admin-enlace">
            <h2>🎟️ Reservas</h2>
            <p class="texto-suave">Revisa la cuadrícula de números ocupados y disponibles.</p>
            <a href="{{ route('admin.dashboard', ['seccion'=>'reservas']) }}" class="btn">Ver números</a>
        </article>
        <article class="tarjeta tarjeta-admin-enlace">
            <h2>Buscar participantes</h2>
            <p class="texto-suave">Busca participantes por nombre, apellido y ciudad.</p>
            <a href="{{ route('admin.buscar') }}" class="btn">Buscar participantes</a>
        </article>
        <details class="tarjeta tarjeta-participantes">
            <summary>
                <h2>👥 Actualizar participantes</h2>
                <p class="texto-suave">Consulta a las personas inscritas y modifica sus datos.</p>
                <span class="btn">Abrir / cerrar listado</span>
            </summary>
            <div class="lista-participantes">
                <h3>Listado de participantes</h3>
                <p class="texto-suave">Total de registros: {{ $participantes->count() }}. Puedes modificar el nombre y apellido de cada participante.</p>
                <div id="mensaje-participantes" class="resultado-participante" role="status" aria-live="polite"></div>
                @if($participantes->isEmpty())
                    <p>Todavía no hay participantes registrados. Cuando se aprueben solicitudes, aparecerán aquí.</p>
                @else
                    <table class="tabla-participantes">
                        <thead><tr><th>ID</th><th>Número de rifa</th><th>Categoría</th><th>Nombre, apellido y ciudad</th></tr></thead>
                        <tbody>
                        @foreach($participantes as $p)
                            <tr>
                                <td>#{{ $p->id }}</td>
                                <td>{{ $p->numero_rifa }}</td>
                                <td>{{ $p->categoria }}</td>
                                <td>
                                    <form class="formulario-participante" data-formulario-participante>
                                        <input type="hidden" name="id" value="{{ $p->id }}">
                                        <input type="text" name="nombre" value="{{ $p->nombre }}" maxlength="100" placeholder="Nombre" required>
                                        <input type="text" name="apellido" value="{{ $p->apellido }}" maxlength="100" placeholder="Apellido" required>
                                        <input type="text" name="ciudad" value="{{ $p->ciudad }}" maxlength="100" placeholder="Ciudad" required>
                                        <button type="submit" class="btn">Guardar</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </details>
    </section>
@endif
@endsection
@push('scripts')
<script>
document.querySelectorAll('[data-formulario-participante]').forEach(function (formulario) {
    formulario.addEventListener('submit', async function (evento) {
        evento.preventDefault();
        const boton = formulario.querySelector('button[type="submit"]');
        const mensaje = document.getElementById('mensaje-participantes');
        const datos = new FormData(formulario);
        boton.disabled = true; boton.textContent = 'Guardando...';
        mensaje.textContent = ''; mensaje.className = 'resultado-participante';
        try {
            const respuesta = await fetch('{{ route("admin.participantes.actualizar") }}', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                body: datos,
                credentials: 'same-origin'
            });
            const resultado = await respuesta.json();
            if (!respuesta.ok) throw new Error(resultado.error || 'No se pudieron guardar los cambios.');
            mensaje.textContent = '✓ ' + (resultado.mensaje || 'Participante actualizado correctamente.');
            mensaje.className = 'resultado-participante exito';
        } catch (error) {
            mensaje.textContent = 'Error: ' + error.message;
            mensaje.className = 'resultado-participante fallo';
        } finally {
            boton.disabled = false; boton.textContent = 'Guardar';
        }
    });
});
</script>
@endpush
