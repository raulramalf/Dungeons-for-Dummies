@extends('layouts.app')

@section('titulo', 'Inicio')
@section('descripcion', 'Lleva tus personajes de D&D 5.5e, organiza tus campañas y cuenta lo que pasó en partida.')

@push('head')
    @vite(['resources/css/pages/inicio.css', 'resources/js/pages/inicio.js'])
@endpush

@section('contenido')
@include('partials.d20-button')

<x-bg-media nombre="inicio-fondo" velo="0.66" :video="false" />

<div class="contenedor">

    {{-- HERO --}}
    <section class="hero">
        <h2 class="hero-titulo">Forja tu Leyenda</h2>
        <p class="hero-sub">
            Lleva tus personajes, organiza tus campañas y cuenta lo que pasó en partida.
        </p>
        <div class="hero-acciones">
            @auth
                <a href="{{ route('personajes.create') }}" class="btn btn-primario">
                    Crear personaje
                </a>
                <a href="{{ route('tablon.index') }}" class="btn btn-secundario">Ver el Tablón</a>
            @else
                <a href="{{ route('register') }}" class="btn btn-primario">Comenzar la aventura</a>
                <a href="{{ route('login') }}" class="btn btn-secundario">Iniciar sesión</a>
            @endauth
        </div>
    </section>

    @guest
        {{-- QUÉ PUEDES HACER --}}
        <section class="bloque" aria-labelledby="titulo-funciones">
            <h2 class="seccion-titulo" id="titulo-funciones">Todo para tu mesa</h2>
            <div class="funciones">
                <article class="funcion">
                    @include('partials.icon', ['name' => 'sword', 'class' => 'icon-lg'])
                    <h3>Fichas de personaje</h3>
                    <p>Crea y sube de nivel héroes con las reglas 5.5e: especies, clases, subclases, dotes y conjuros. Exporta la ficha en PDF.</p>
                </article>
                <article class="funcion">
                    @include('partials.icon', ['name' => 'scroll', 'class' => 'icon-lg'])
                    <h3>Campañas</h3>
                    <p>Invita a tu grupo con un código, planifica sesiones en el calendario y guarda las notas del máster.</p>
                </article>
                <article class="funcion">
                    @include('partials.icon', ['name' => 'feed', 'class' => 'icon-lg'])
                    <h3>El Tablón</h3>
                    <p>Comparte tus razas, clases, objetos, enemigos y personajes, y guárdate los de otros aventureros.</p>
                </article>
            </div>
        </section>
    @endguest

    @auth
        {{-- TU PRÓXIMA SESIÓN --}}
        @if ($proximaSesion)
            <section class="bloque" aria-label="Tu próxima sesión">
                <a class="proxima-sesion" href="{{ url('/campanyas/'.$proximaSesion->campana_id) }}">
                    <div class="proxima-sesion-icono">
                        @include('partials.icon', ['name' => 'scroll', 'class' => 'icon-lg'])
                    </div>
                    <div class="proxima-sesion-cuerpo">
                        <span class="proxima-sesion-eyebrow">Tu próxima mesa</span>
                        <h3>{{ $proximaSesion->campana->nombre }} — {{ $proximaSesion->titulo }}</h3>
                        <p>
                            {{ $proximaSesion->fecha_sesion->translatedFormat('l d \d\e F, H:i') }}
                            · DM: {{ $proximaSesion->campana->dungeonMaster->nombre ?? 'Desconocido' }}
                        </p>
                    </div>
                    @include('partials.icon', ['name' => 'chevron-right', 'class' => 'proxima-sesion-flecha'])
                </a>
            </section>
        @endif

        {{-- CALENDARIO DE SESIONES --}}
        <section class="bloque" aria-labelledby="titulo-calendario">
            <h2 class="seccion-titulo" id="titulo-calendario">Tu calendario</h2>
            <p class="seccion-subtitulo">Sesiones de tus campañas. Pulsa un día para ver sus sesiones o asignarlo a una campaña; las ya celebradas aparecen como finalizadas.</p>

            <div class="calendario-wrap" data-calendario
                 data-sesiones="{{ json_encode($sesionesCalendario->groupBy('fecha'), JSON_UNESCAPED_UNICODE) }}">
                <div class="calendario-header">
                    <button type="button" class="cal-nav" data-cal-prev aria-label="Mes anterior">
                        @include('partials.icon', ['name' => 'chevron-left'])
                    </button>
                    <h3 data-cal-titulo aria-live="polite"></h3>
                    <button type="button" class="cal-nav" data-cal-next aria-label="Mes siguiente">
                        @include('partials.icon', ['name' => 'chevron-right'])
                    </button>
                </div>
                <div class="calendario-dias-semana" aria-hidden="true">
                    <span>Lun</span><span>Mar</span><span>Mié</span><span>Jue</span><span>Vie</span><span>Sáb</span><span>Dom</span>
                </div>
                <div class="calendario-grid" data-cal-grid></div>
                <button type="button" class="cal-hoy-btn" data-cal-hoy>Ir a hoy</button>
            </div>
            <div class="cal-sesiones-dia" data-cal-detalle aria-live="polite"></div>

            {{-- Formulario "asignar este día" (js/calendario.js lo clona al elegir un día) --}}
            <template data-cal-plantilla-asignar>
                <div class="cal-asignar">
                    @if ($campanasDM->isNotEmpty())
                        <form method="POST" action="{{ route('calendario.asignar') }}" class="cal-asignar-form">
                            @csrf
                            <input type="hidden" name="fecha">
                            <p class="cal-asignar-titulo">Asignar este día a una campaña</p>
                            <div class="cal-asignar-campos">
                                <div class="campo">
                                    <label for="asignar-campana">Campaña</label>
                                    <select id="asignar-campana" name="campana_id" class="control" required>
                                        @foreach ($campanasDM as $c)
                                            <option value="{{ $c->id }}">{{ $c->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="campo">
                                    <label for="asignar-hora">Hora <small>(opcional)</small></label>
                                    <input id="asignar-hora" type="time" name="hora" class="control">
                                </div>
                                <div class="campo">
                                    <label for="asignar-titulo">Título <small>(opcional)</small></label>
                                    <input id="asignar-titulo" type="text" name="titulo" class="control" maxlength="255" placeholder="Se numera sola">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primario btn-sm">
                                @include('partials.icon', ['name' => 'plus', 'class' => 'icon-sm']) Asignar día
                            </button>
                        </form>
                    @else
                        <p class="cal-dia-vacio">Solo el Dungeon Master de una campaña puede asignarle días. <a href="{{ url('/campanyas') }}">Crea una campaña</a> para empezar.</p>
                    @endif
                </div>
            </template>
        </section>
    @endauth

</div>
@endsection
