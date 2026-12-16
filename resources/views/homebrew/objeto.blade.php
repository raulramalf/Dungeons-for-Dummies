@extends('layouts.app')

@section('titulo', $objeto->exists ? 'Editar objeto' : 'Nuevo objeto')
@section('descripcion', 'Crea armas y objetos propios.')

@push('head')
    @vite(['resources/css/pages/homebrew.css'])
@endpush

@section('contenido')
<x-bg-media nombre="homebrew-fondo" velo="0.66" :video="false" />
<div class="contenedor hb">
    <p><a href="{{ route('homebrew.index') }}">← Mi homebrew</a></p>

    @if ($errors->any())
        <div class="alerta alerta-error" role="alert"><ul class="alerta-lista">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form class="tarjeta hb-form" method="POST" enctype="multipart/form-data" action="{{ $objeto->exists ? route('objetos.update', $objeto->id) : route('objetos.store') }}">
        @csrf
        @if ($objeto->exists) @method('PUT') @endif

        <div class="campo">
            <label for="nombre">Nombre <span class="req">*</span></label>
            <input id="nombre" name="nombre" class="control" required maxlength="100" value="{{ old('nombre', $objeto->nombre) }}">
        </div>
        <div class="hb-dos">
            <div class="campo">
                <label for="tipo">Tipo</label>
                <select id="tipo" name="tipo" class="control">
                    @foreach (\App\Models\Objeto::TIPOS as $clave => $texto)<option value="{{ $clave }}" @selected(old('tipo', $objeto->tipo) === $clave)>{{ $texto }}</option>@endforeach
                </select>
            </div>
            <div class="campo">
                <label for="rareza">Rareza</label>
                <select id="rareza" name="rareza" class="control">
                    @foreach (\App\Models\Objeto::RAREZAS as $clave => $texto)<option value="{{ $clave }}" @selected(old('rareza', $objeto->rareza) === $clave)>{{ $texto }}</option>@endforeach
                </select>
            </div>
            <div class="campo">
                <label for="dano">Daño (armas)</label>
                <input id="dano" name="dano" class="control" maxlength="30" placeholder="1d8 + 1" value="{{ old('dano', $objeto->dano) }}">
            </div>
            <div class="campo">
                <label for="tipo_dano">Tipo de daño</label>
                <input id="tipo_dano" name="tipo_dano" class="control" maxlength="30" placeholder="cortante, fuego…" value="{{ old('tipo_dano', $objeto->tipo_dano) }}">
            </div>
            <div class="campo">
                <label for="clase_armadura">CA (armaduras y escudos)</label>
                <input id="clase_armadura" name="clase_armadura" class="control" maxlength="30" placeholder="14, +2…" value="{{ old('clase_armadura', $objeto->clase_armadura) }}">
            </div>
            <div class="campo">
                <label for="valor_po">Valor (piezas de oro)</label>
                <input id="valor_po" type="number" min="0" name="valor_po" class="control" value="{{ old('valor_po', $objeto->valor_po) }}">
            </div>
        </div>
        <div class="campo">
            <label for="propiedades">Propiedades</label>
            <input id="propiedades" name="propiedades" class="control" maxlength="300" placeholder="Ligera, sutil, arrojadiza (6/18 m)…" value="{{ old('propiedades', $objeto->propiedades) }}">
        </div>
        <div class="hb-checks">
            <label class="check-inline"><input type="checkbox" name="magico" value="1" @checked(old('magico', $objeto->magico))> Mágico</label>
            <label class="check-inline"><input type="checkbox" name="requiere_sintonizacion" value="1" @checked(old('requiere_sintonizacion', $objeto->requiere_sintonizacion))> Requiere sintonización</label>
        </div>
        <div class="campo">
            <label for="imagen">Foto</label>
            @if ($objeto->imagen)
                <img class="hb-imagen" src="{{ Storage::disk('public')->url($objeto->imagen) }}" alt="Foto actual de {{ $objeto->nombre }}">
                <label class="check-inline"><input type="checkbox" name="quitar_imagen" value="1"> Quitar la foto</label>
            @endif
            <input id="imagen" type="file" name="imagen" class="control" accept="image/*">
        </div>
        <div class="campo">
            <label for="descripcion">Descripción</label>
            <textarea id="descripcion" name="descripcion" class="control" rows="4" maxlength="5000">{{ old('descripcion', $objeto->descripcion) }}</textarea>
        </div>
        @if (! $objeto->exists && $campanas->isNotEmpty())
            <div class="campo">
                <label for="campana_id">Añadirlo ya a una campaña que diriges</label>
                <select id="campana_id" name="campana_id" class="control">
                    <option value="">Ahora no</option>
                    @foreach ($campanas as $cid => $c)<option value="{{ $cid }}">{{ $c }}</option>@endforeach
                </select>
            </div>
        @endif

        <button type="submit" class="btn btn-primario">Guardar</button>
    </form>
</div>
@endsection
