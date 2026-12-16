@extends('layouts.app')

@php $editando = $clase->exists; @endphp
@section('titulo', $editando ? 'Editar clase' : 'Nueva clase')
@section('descripcion', 'Crear o editar una clase personalizada.')

@push('head')
    @vite('resources/css/pages/admin-clases.css')
@endpush

@section('contenido')
<x-bg-media nombre="homebrew-fondo" velo="0.66" :video="false" />
<div class="contenedor">
    <form class="tarjeta ac-form" method="POST"
          action="{{ $editando ? route('admin.clases.update', $clase) : route('admin.clases.store') }}">
        @csrf
        @if ($editando) @method('PUT') @endif

        @if ($errors->any())
            <div class="alerta alerta-error" role="alert">
                <ul class="alerta-lista">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="campo">
            <label for="ac-nombre">Nombre <span class="req">*</span></label>
            <input id="ac-nombre" type="text" name="nombre" class="control" maxlength="100" required value="{{ old('nombre', $clase->nombre) }}">
        </div>
        <div class="campo">
            <label for="ac-desc">Descripción</label>
            <textarea id="ac-desc" name="descripcion" class="control" rows="4" placeholder="Qué hace especial a esta clase y cómo se juega.">{{ old('descripcion', $clase->descripcion) }}</textarea>
        </div>

        <div class="campos-grid">
            <div class="campo">
                <label for="ac-dado">Dado de golpe <span class="req">*</span></label>
                <select id="ac-dado" name="dado_golpe" class="control" required>
                    @foreach ($datos['dados'] as $d)
                        <option value="{{ $d }}" @selected(old('dado_golpe', $clase->dado_golpe ?: 'd8') === $d)>{{ $d }}</option>
                    @endforeach
                </select>
            </div>
            <div class="campo">
                <label for="ac-hab">Característica principal <span class="req">*</span></label>
                <select id="ac-hab" name="habilidad_principal" class="control" required>
                    @foreach ($datos['atributos'] as $a)
                        <option value="{{ $a }}" @selected(old('habilidad_principal', $clase->habilidad_principal) === $a)>{{ $a === 'Constitucion' ? 'Constitución' : ($a === 'Sabiduria' ? 'Sabiduría' : $a) }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @php
            $sel = old('tiradas_salvacion', $clase->tiradas_salvacion ?? []);
            $arm = old('competencias_armadura', $clase->competencias_armadura ?? []);
        @endphp
        <fieldset class="campo ac-fieldset">
            <legend>Tiradas de salvación (máx. 2)</legend>
            <div class="check-grid">
                @foreach ($datos['atributos'] as $a)
                    <label class="check-inline"><input type="checkbox" name="tiradas_salvacion[]" value="{{ $a }}" @checked(in_array($a, $sel))> {{ $a === 'Constitucion' ? 'Constitución' : ($a === 'Sabiduria' ? 'Sabiduría' : $a) }}</label>
                @endforeach
            </div>
        </fieldset>
        <fieldset class="campo ac-fieldset">
            <legend>Competencia con armaduras</legend>
            <div class="check-grid">
                @foreach ($datos['armaduras'] as $a)
                    <label class="check-inline"><input type="checkbox" name="competencias_armadura[]" value="{{ $a }}" @checked(in_array($a, $arm))> {{ $a }}</label>
                @endforeach
            </div>
        </fieldset>

        <div class="campo">
            <label for="ac-armas">Competencia con armas <small>(separadas por comas)</small></label>
            <input id="ac-armas" type="text" name="competencias_armas" class="control" maxlength="500" placeholder="Armas simples, Armas marciales" value="{{ old('competencias_armas', implode(', ', $clase->competencias_armas ?? [])) }}">
        </div>
        <div class="campo">
            <label for="ac-herr">Competencia con herramientas <small>(separadas por comas)</small></label>
            <input id="ac-herr" type="text" name="competencias_herramientas" class="control" maxlength="500" value="{{ old('competencias_herramientas', implode(', ', $clase->competencias_herramientas ?? [])) }}">
        </div>

        <div class="ac-pie">
            <a href="{{ route('admin.clases.index') }}" class="btn btn-secundario">Cancelar</a>
            <button type="submit" class="btn btn-primario">{{ $editando ? 'Guardar cambios' : 'Crear clase' }}</button>
        </div>
    </form>
</div>
@endsection
