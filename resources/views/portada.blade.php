@extends('layouts.portada')

@section('titulo', 'Grimorio')
@section('descripcion', 'Dungeons for Dummies: tu grimorio de D&D 5.5e en español.')

@push('head')
    @vite('resources/css/pages/portada.css')
@endpush

@section('contenido')
@php
    $usuario = auth()->user();
    $destino = $usuario ? url('/inicio') : route('login');
@endphp

<main class="escena" id="contenido">
    <div class="polvo" aria-hidden="true">@for ($i = 0; $i < 16; $i++)<i></i>@endfor</div>

    <h1 class="sr-only">Dungeons for Dummies, grimorio de D&amp;D 5.5e</h1>

    <section class="libro-cerrado" aria-label="Cubierta del grimorio">
        {{-- Grosor del libro: tapa trasera y bloque de páginas --}}
        <div class="lc-trasera" aria-hidden="true"></div>
        <div class="lc-paginas" aria-hidden="true"></div>

        <div class="tapa">
            <div class="tapa-lomo" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
            <div class="tapa-cuerpo">
                <span class="tapa-bisagra" aria-hidden="true"></span>

                <div class="tapa-marco" aria-hidden="true">
                    <span class="florete florete--si"></span><span class="florete florete--sd"></span>
                    <span class="florete florete--ii"></span><span class="florete florete--id"></span>
                </div>

                <div class="tapa-contenido" aria-hidden="true">
                    <p class="tapa-sup foil">· Compendio de aventuras ·</p>
                    <div class="tapa-medallon"><span class="foil-emblema"></span></div>
                    <p class="tapa-titulo foil">Dungeons</p>
                    <p class="tapa-titulo2 foil">for Dummies</p>
                    <span class="tapa-orn"></span>
                    <p class="tapa-sub foil">
                        @if ($usuario) Grimorio de {{ $usuario->nombre }} @else D&amp;D 5.5e en español @endif
                    </p>
                </div>

                <span class="esq esq--si" aria-hidden="true"></span><span class="esq esq--sd" aria-hidden="true"></span>
                <span class="esq esq--ii" aria-hidden="true"></span><span class="esq esq--id" aria-hidden="true"></span>

                <span class="correa" aria-hidden="true"></span>
                <a href="{{ $destino }}" class="cierre" data-sin-hoja data-abre aria-label="{{ $usuario ? 'Abrir el grimorio' : 'Abrir el grimorio: iniciar sesión' }}">
                    <span class="cierre-placa">@include('partials.icon', ['name' => 'lock'])</span>
                    <span class="cierre-texto">{{ $usuario ? 'Abrir' : 'Entrar' }}</span>
                </a>
            </div>
        </div>
    </section>

    <p class="portada-pie">
        @if ($usuario)
            Pulsa el cierre para abrir el grimorio
        @else
            Pulsa el cierre para entrar · <a href="{{ route('register') }}" data-sin-hoja>Crear mi grimorio</a>
        @endif
    </p>
</main>
@endsection
