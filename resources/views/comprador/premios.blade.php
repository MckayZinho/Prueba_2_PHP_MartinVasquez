@extends('layouts.app')
@section('title', 'Premios | La Rifa')
@php $navHome = $volver; @endphp
@push('styles')
<style>
.premios-pagina{margin:40px auto;}
.premios-lista{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:22px;margin-top:24px;}
.premio-card{overflow:hidden;padding:0;transition:transform .2s ease,box-shadow .2s ease;}
.premio-card:hover{transform:translateY(-5px);box-shadow:0 18px 40px rgba(39,31,76,.12);}
.premio-card-imagen{display:grid;place-items:center;min-height:170px;background:#f1efff;}
.premio-card-imagen img{display:block;width:100%;height:170px;object-fit:contain;background:#fff;}
.premio-card-contenido{padding:20px;}
.premio-card-contenido h2{margin-top:0;}
</style>
@endpush
@section('content')
<section class="premios-pagina panel-cabecera">
    <span class="etiqueta">Premios de la rifa</span>
    <h1>Conoce los premios</h1>
    <p class="texto-suave">Estos son los premios disponibles y su estado actual.</p>
</section>

@if($premios->isEmpty())
    <section class="tarjeta"><h2>Todavía no hay premios registrados</h2><p class="texto-suave">Los premios aparecerán aquí cuando sean agregados al sistema.</p></section>
@else
    <section class="premios-lista">
        @foreach($premios as $premio)
            @php
                $nombre = trim($premio->nombre);
                $norm = mb_strtolower($nombre);
                $img = match($norm) { 'notebook'=>'img/premios/notebook.jpg','audifonos','audífonos'=>'img/premios/audifonos.jpg','gift card','giftcard'=>'img/premios/giftcard.png', default=>'' };
            @endphp
            <article class="tarjeta premio-card">
                <div class="premio-card-imagen">
                    @if($img)
                        <img src="{{ asset($img) }}" alt="{{ $nombre }}">
                    @else
                        <span aria-hidden="true" style="font-size:4rem;">🏆</span>
                    @endif
                </div>
                <div class="premio-card-contenido">
                    <h2>{{ $nombre }}</h2>
                    <p>{{ $premio->descripcion ?? 'Sin descripción' }}</p>
                    <span class="etiqueta">{{ $premio->estado }}</span>
                </div>
            </article>
        @endforeach
    </section>
@endif
<p style="margin-top:24px;"><a href="{{ $volver }}">← Volver</a></p>
@endsection
