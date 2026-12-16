@extends('layouts.app')

@section('titulo', 'Combate')
@section('descripcion', 'Rastreador de combate: iniciativa, turnos, puntos de golpe y estados.')

@push('head')
    @vite(['resources/css/pages/combate.css', 'resources/js/pages/combate.js'])
@endpush

@section('contenido')
<x-bg-media nombre="bestiario-fondo" velo="0.72" :video="false" />
<div class="contenedor" id="combate" data-usuario="{{ auth()->id() }}">
    <div class="barra-acciones">
        <p class="barra-acciones-info" id="co-estado" role="status">Sin combatientes</p>
        <div class="co-botones">
            <button type="button" class="btn btn-secundario" data-accion="tirar">Tirar iniciativa</button>
            <button type="button" class="btn btn-primario" data-accion="turno">Empezar</button>
            <button type="button" class="btn btn-secundario" data-accion="vaciar">Vaciar</button>
        </div>
    </div>

    <section class="co-anadir" aria-label="Añadir combatientes">
        <form data-anadir="carpeta">
            <label for="co-carpeta">Carpeta</label>
            <select id="co-carpeta" class="control">
                @foreach ($carpetas as $carpeta)
                    <option value="{{ $carpeta->id }}" @selected((int) request('carpeta') === $carpeta->id)>{{ $carpeta->nombre }}</option>
                @endforeach
            </select>
            <button class="btn btn-secundario btn-sm" @disabled($carpetas->isEmpty())>Añadir carpeta</button>
        </form>
        <form data-anadir="enemigo">
            <label for="co-enemigo">Enemigo y cantidad</label>
            <select id="co-enemigo" class="control">
                @foreach ($enemigos as $e)
                    <option value="{{ $e['id'] }}">{{ $e['nombre'] }}</option>
                @endforeach
            </select>
            <input type="number" id="co-cantidad" class="control co-num" value="1" min="1" max="20" aria-label="Cantidad">
            <button class="btn btn-secundario btn-sm" @disabled($enemigos->isEmpty())>Añadir</button>
        </form>
        <form data-anadir="campana">
            <label for="co-campana">Personajes de campaña</label>
            <select id="co-campana" class="control">
                @foreach ($campanas as $c)
                    <option value="{{ $c['id'] }}">{{ $c['nombre'] }}</option>
                @endforeach
            </select>
            <button class="btn btn-secundario btn-sm" @disabled($campanas->isEmpty())>Añadir grupo</button>
        </form>
        <form data-anadir="manual">
            <label for="co-nombre">Otro combatiente</label>
            <input type="text" id="co-nombre" class="control" placeholder="Nombre" maxlength="80" required>
            <input type="number" id="co-pg" class="control co-num" placeholder="PG" min="1" aria-label="Puntos de golpe" required>
            <label class="check-inline"><input type="checkbox" id="co-jugador"> Es jugador</label>
            <button class="btn btn-secundario btn-sm">Añadir</button>
        </form>
    </section>

    <div class="co-orden" id="co-orden" aria-hidden="true"></div>
    <ol class="co-lista" id="co-lista"></ol>
    <p class="campo-ayuda">El combate se guarda solo en este navegador.</p>

    <script type="application/json" id="co-datos">{!! json_encode(compact('enemigos', 'campanas'), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) !!}</script>
</div>
@endsection
