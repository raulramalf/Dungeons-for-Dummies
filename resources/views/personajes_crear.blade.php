@extends('layouts.app')

@section('titulo', 'Crear Personaje')
@section('descripcion', 'Asistente paso a paso para crear tu personaje de D&D 5.5e con la información de cada opción.')

@push('head')
    @vite(['resources/css/pages/personaje-crear.css', 'resources/js/pages/personaje-crear.js'])
@endpush

@section('contenido')
<x-bg-media nombre="personajes-fondo" velo="0.82" :video="false" />
@php
    $stats = ['fuerza' => 'FUE', 'destreza' => 'DES', 'constitucion' => 'CON', 'inteligencia' => 'INT', 'sabiduria' => 'SAB', 'carisma' => 'CAR'];
@endphp

<div class="pc" data-asistente>
    <h2 class="pc-titulo">@include('partials.icon', ['name' => 'swords']) Crear nuevo personaje</h2>

    {{-- Catálogo con la información de cada opción (lo lee js/pages/personaje-crear.js) --}}
    <script type="application/json" id="pc-catalogo">@json($catalogo)</script>

    @if ($errors->any())
        <div class="alerta alerta-error" role="alert">
            <ul class="alerta-lista">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <ol class="pc-pasos" data-pasos aria-label="Pasos de la creación">
        @foreach (['Concepto', 'Especie', 'Clase', 'Trasfondo', 'Características', 'Resumen'] as $i => $nombre)
            <li><button type="button" class="pc-paso-btn" data-ir="{{ $i }}"><span class="pc-paso-n">{{ $i + 1 }}</span><span class="pc-paso-t">{{ $nombre }}</span></button></li>
        @endforeach
    </ol>

    <div class="pc-layout">
        <form action="{{ route('personajes.store') }}" method="POST" class="pc-form" data-form novalidate>
            @csrf

            {{-- 1 · CONCEPTO --}}
            <section class="pc-seccion" data-paso="0" aria-labelledby="pc-h0">
                <h3 id="pc-h0">1 · ¿Quién es tu héroe?</h3>
                <p class="pc-ayuda">Empieza por lo básico. Podrás cambiarlo todo después en la ficha.</p>
                <div class="pc-fila">
                    <div class="campo">
                        <label for="pc-nombre">Nombre <span class="req">*</span></label>
                        <input id="pc-nombre" type="text" name="nombre" class="control" value="{{ old('nombre') }}" maxlength="255" required data-nombre>
                    </div>
                    <div class="campo pc-campo-corto">
                        <label for="pc-nivel">Nivel inicial <span class="req">*</span></label>
                        <input id="pc-nivel" type="number" name="nivel" class="control" value="{{ old('nivel', 1) }}" min="1" max="20" inputmode="numeric" required data-nivel>
                        <p class="pc-mini">Si empiezas una campaña nueva, nivel 1.</p>
                    </div>
                </div>
                <div class="campo">
                    <label for="pc-alineamiento">Alineamiento</label>
                    <select id="pc-alineamiento" name="alineamiento" class="control" data-alineamiento>
                        <option value="">Aún no lo sé</option>
                        @foreach ($alineamientos as $nombre => $desc)
                            <option value="{{ $nombre }}" data-desc="{{ $desc }}" @selected(old('alineamiento') === $nombre)>{{ $nombre }}</option>
                        @endforeach
                    </select>
                    <p class="pc-mini" data-alineamiento-desc>Cómo se comporta tu personaje ante la ley y la moral.</p>
                </div>
                <div class="campo">
                    <label for="pc-avatar">Retrato (URL de imagen)</label>
                    <input id="pc-avatar" type="url" name="avatar" class="control" placeholder="https://ejemplo.com/imagen.jpg" value="{{ old('avatar') }}" data-avatar>
                </div>
            </section>

            {{-- 2 · ESPECIE --}}
            <section class="pc-seccion" data-paso="1" aria-labelledby="pc-h1">
                <h3 id="pc-h1">2 · Elige su especie</h3>
                <p class="pc-ayuda">Define su tamaño, velocidad y rasgos innatos. Pulsa una opción para ver su información.</p>
                <div class="pc-opciones" role="radiogroup" aria-labelledby="pc-h1" data-opciones="razas" data-campo="raza_id"></div>
                <div class="pc-info" data-info="razas" aria-live="polite"><p class="pc-info-vacio">Selecciona una especie para ver sus detalles.</p></div>
                <input type="hidden" name="raza_id" value="{{ old('raza_id') }}" data-valor="raza_id">
            </section>

            {{-- 3 · CLASE --}}
            <section class="pc-seccion" data-paso="2" aria-labelledby="pc-h2">
                <h3 id="pc-h2">3 · Elige su clase</h3>
                <p class="pc-ayuda">Es lo que tu personaje sabe hacer: su dado de golpe, competencias y características clave.</p>
                <div class="pc-opciones" role="radiogroup" aria-labelledby="pc-h2" data-opciones="clases" data-campo="clase_id"></div>
                <div class="pc-info" data-info="clases" aria-live="polite"><p class="pc-info-vacio">Selecciona una clase para ver sus detalles.</p></div>
                <input type="hidden" name="clase_id" value="{{ old('clase_id') }}" data-valor="clase_id">

                <div class="campo pc-subclase" data-subclase-caja hidden>
                    <label for="pc-subclase">Subclase <small>(en 5.5e se elige al nivel 3; opcional ahora)</small></label>
                    <select id="pc-subclase" name="subclase_id" class="control" data-subclase></select>
                    <div class="pc-info pc-info--sub" data-info="subclases" aria-live="polite"></div>
                </div>
            </section>

            {{-- 4 · TRASFONDO --}}
            <section class="pc-seccion" data-paso="3" aria-labelledby="pc-h3">
                <h3 id="pc-h3">4 · Elige su trasfondo</h3>
                <p class="pc-ayuda">Lo que hacía antes de ser aventurero: da competencias, una dote de origen y mejoras de característica.</p>
                <div class="pc-opciones" role="radiogroup" aria-labelledby="pc-h3" data-opciones="trasfondos" data-campo="trasfondo_id"></div>
                <div class="pc-info" data-info="trasfondos" aria-live="polite"><p class="pc-info-vacio">Selecciona un trasfondo para ver sus detalles (es opcional).</p></div>
                <input type="hidden" name="trasfondo_id" value="{{ old('trasfondo_id') }}" data-valor="trasfondo_id">
            </section>

            {{-- 5 · CARACTERÍSTICAS --}}
            <section class="pc-seccion" data-paso="4" aria-labelledby="pc-h4">
                <h3 id="pc-h4">5 · Reparte sus características</h3>
                <p class="pc-ayuda">El modificador es lo que se suma a tus tiradas: <code>(valor − 10) ÷ 2</code>, redondeado hacia abajo.</p>

                <div class="pc-metodos" role="radiogroup" aria-label="Método de reparto">
                    <label class="pc-metodo"><input type="radio" name="_metodo" value="estandar" checked> <span><strong>Conjunto estándar</strong><small>15, 14, 13, 12, 10 y 8, uno en cada característica</small></span></label>
                    <label class="pc-metodo"><input type="radio" name="_metodo" value="compra"> <span><strong>Compra de puntos</strong><small>27 puntos, entre 8 y 15</small></span></label>
                    <label class="pc-metodo"><input type="radio" name="_metodo" value="tiradas"> <span><strong>Tiradas (4d6)</strong><small>Tira 4d6 y descarta el menor, 6 veces</small></span></label>
                </div>
                <div class="pc-metodo-barra">
                    <button type="button" class="btn btn-secundario btn-sm" data-recomendar>@include('partials.icon', ['name' => 'wand', 'class' => 'icon-sm']) Sugerir para mi clase</button>
                    <button type="button" class="btn btn-secundario btn-sm" data-tirar hidden>@include('partials.icon', ['name' => 'dice', 'class' => 'icon-sm']) Tirar los dados</button>
                    <span class="pc-puntos" data-puntos hidden></span>
                </div>
                <p class="pc-aviso" data-recomendacion hidden></p>

                <div class="pc-stats">
                    @foreach ($stats as $campo => $abrev)
                        <div class="pc-stat" data-stat="{{ $campo }}">
                            <label for="pc-base-{{ $campo }}">{{ $abrev }}</label>
                            <div class="pc-stat-control">
                                <button type="button" class="pc-mas-menos" data-menos aria-label="Bajar {{ $campo }}" hidden>−</button>
                                <select id="pc-base-{{ $campo }}" class="control pc-stat-sel" data-base></select>
                                <button type="button" class="pc-mas-menos" data-mas aria-label="Subir {{ $campo }}" hidden>+</button>
                            </div>
                            <p class="pc-stat-bono" data-bono></p>
                            <p class="pc-stat-final"><strong data-final>10</strong> <span data-mod>+0</span></p>
                            <input type="hidden" name="{{ $campo }}" value="{{ old($campo, 10) }}" data-final-input>
                        </div>
                    @endforeach
                </div>

                <div class="pc-bonos" data-bonos-caja hidden>
                    <h4>Mejora de característica de tu trasfondo</h4>
                    <p class="pc-mini" data-bonos-ayuda></p>
                    <div class="pc-bonos-modo" role="radiogroup" aria-label="Reparto de la mejora">
                        <label><input type="radio" name="_bono_modo" value="21" checked> +2 y +1</label>
                        <label><input type="radio" name="_bono_modo" value="111"> +1, +1 y +1</label>
                    </div>
                    <div class="pc-bonos-sel">
                        <label>+2 en <select class="control" data-bono-dos></select></label>
                        <label>+1 en <select class="control" data-bono-uno></select></label>
                    </div>
                </div>
            </section>

            {{-- 6 · RESUMEN --}}
            <section class="pc-seccion" data-paso="5" aria-labelledby="pc-h5">
                <h3 id="pc-h5">6 · Revisa y dale una historia</h3>
                <div class="pc-resumen" data-resumen></div>
                <div class="campo">
                    <label for="pc-historia">Historia del personaje</label>
                    <textarea id="pc-historia" name="historia" class="control" rows="5" placeholder="¿De dónde viene? ¿Qué busca? ¿Qué le atormenta?">{{ old('historia') }}</textarea>
                    <details class="pc-ideas">
                        <summary>¿Sin ideas? Algunas preguntas para empezar</summary>
                        <ul>
                            <li>¿Qué hecho de su pasado le cambió la vida?</li>
                            <li>¿A quién protege o a quién quiere vengar?</li>
                            <li>¿Qué teme perder? ¿Qué secreto guarda?</li>
                            <li>¿Por qué se unió a un grupo de aventureros?</li>
                        </ul>
                    </details>
                </div>
            </section>

            <p class="pc-error" data-error role="alert" hidden></p>

            <p class="pc-borrador" data-borrador role="status" aria-live="polite" hidden>
                <span data-borrador-texto></span>
                <button type="button" class="pc-borrador-descartar" data-borrador-descartar>Empezar de cero</button>
            </p>

            <div class="pc-nav">
                <a href="{{ route('personajes.index') }}" class="btn btn-secundario" data-cancelar>@include('partials.icon', ['name' => 'x', 'class' => 'icon-sm']) Cancelar</a>
                <span class="pc-nav-grupo">
                    <button type="button" class="btn btn-secundario" data-atras hidden>@include('partials.icon', ['name' => 'arrow-left', 'class' => 'icon-sm']) Atrás</button>
                    <button type="button" class="btn btn-primario" data-adelante hidden>Siguiente @include('partials.icon', ['name' => 'arrow-right', 'class' => 'icon-sm'])</button>
                    <button type="submit" class="btn btn-primario" data-crear>@include('partials.icon', ['name' => 'sword', 'class' => 'icon-sm']) Crear personaje</button>
                </span>
            </div>
        </form>

        {{-- FICHA EN VIVO --}}
        <aside class="pc-vivo" aria-label="Vista previa de tu personaje" data-vivo>
            <div class="pc-vivo-retrato"><img data-vivo-img alt="" width="96" height="96"></div>
            <h4 class="pc-vivo-nombre" data-vivo-nombre>Sin nombre</h4>
            <p class="pc-vivo-sub" data-vivo-sub>Elige especie y clase</p>
            <dl class="pc-vivo-stats" data-vivo-stats></dl>
            <dl class="pc-vivo-datos" data-vivo-datos></dl>
        </aside>
    </div>
</div>
@endsection
