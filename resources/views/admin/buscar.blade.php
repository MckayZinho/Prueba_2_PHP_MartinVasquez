@extends('layouts.app')
@section('title', 'Buscar participantes | La Rifa')
@php $navHome = route('admin.dashboard'); @endphp
@section('content')
<section class="panel-cabecera">
    <span class="etiqueta">Participantes</span>
    <h1>Buscar participantes</h1>
    <p class="texto-suave">Busca por nombre, apellido, ciudad y categoría.</p>
</section>

<form class="formulario tarjeta" method="GET" action="{{ route('admin.buscar') }}">
    <div class="campo"><label for="nombre">Nombre</label><input id="nombre" name="nombre" value="{{ $nombre }}"></div>
    <div class="campo"><label for="apellido">Apellido</label><input id="apellido" name="apellido" value="{{ $apellido }}"></div>
    <div class="campo"><label for="ciudad">Ciudad</label><input id="ciudad" name="ciudad" value="{{ $ciudad }}"></div>
    <div class="campo"><label for="categoria">Categoría</label><input id="categoria" name="categoria" value="{{ $categoria }}"></div>
    <button class="btn" type="submit">Buscar</button>
</form>

@if($nombre !== '' || $apellido !== '' || $ciudad !== '' || $categoria !== '')
    <section class="tarjeta" style="margin-top:20px">
        @if($resultados->isEmpty())
            <p>Participante no encontrado</p>
        @else
            <h2>Participante encontrado</h2>
            <div class="tabla-contenedor">
                <table class="tabla">
                    <thead><tr><th>Nombre</th><th>Apellido</th><th>Ciudad</th><th>Categoría</th><th>Número</th></tr></thead>
                    <tbody>
                    @foreach($resultados as $p)
                        <tr>
                            <td>{{ $p->nombre }}</td>
                            <td>{{ $p->apellido }}</td>
                            <td>{{ $p->ciudad }}</td>
                            <td>{{ $p->categoria ?? 'Sin categoría' }}</td>
                            <td>{{ $p->numero_rifa === null ? 'Pendiente' : $p->numero_rifa }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endif
@endsection
