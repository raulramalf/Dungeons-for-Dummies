@extends('layouts.app')

@section('titulo', 'Bestiario')
@section('descripcion', 'Tu bestiario de monstruos y enemigos para D&D: crea, busca y ordena por clase de desafío.')

@push('head')
    @vite(['resources/css/pages/enemigos.css', 'resources/js/pages/enemigos.js'])
@endpush

@section('contenido')
<div class="contenedor">

    @if ($errors->any())
        <div class="alerta alerta-error" role="alert">
            <ul class="alerta-lista">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="barra-acciones">
        <p class="barra-acciones-info">{{ $enemigos->count() }} {{ $enemigos->count() === 1 ? 'enemigo creado' : 'enemigos creados' }}</p>
        <div class="barra-acciones-botones">
            <button type="button" class="btn btn-secundario" data-modal-abrir="modal-carpeta">
                @include('partials.icon', ['name' => 'folder', 'class' => 'icon-sm']) Nueva carpeta
            </button>
            <button type="button" class="btn btn-primario" data-modal-abrir="modal-enemigo">
                @include('partials.icon', ['name' => 'plus', 'class' => 'icon-sm']) Añadir enemigo
            </button>
        </div>
    </div>

    @if ($enemigos->isNotEmpty() || $carpetas->isNotEmpty())
        {{-- BUSCADOR Y FILTROS --}}
        <div class="en-filtros" role="search" aria-label="Buscar y filtrar enemigos">
            <label class="sr-only" for="buscador">Buscar enemigo por nombre</label>
            <input type="search" id="buscador" class="control" placeholder="Buscar enemigo…" autocomplete="off">
            <div class="en-filtros-botones">
                <button type="button" class="btn btn-secundario btn-sm" data-orden="cr" aria-pressed="false">CR <span data-flecha>↕</span></button>
                <button type="button" class="btn btn-secundario btn-sm" data-orden="nombre" aria-pressed="false">Nombre <span data-flecha>↕</span></button>
                <button type="button" class="btn btn-secundario btn-sm" data-solo-boss aria-pressed="false">Solo boss</button>
            </div>
        </div>

        <p class="en-sin-resultados" id="en-sin-resultados" role="status" hidden>Ningún enemigo coincide con la búsqueda.</p>

        {{-- LISTA, AGRUPADA EN CARPETAS --}}
        @php $sinCarpeta = $enemigos->whereNull('carpeta_id'); @endphp

        @foreach ($carpetas as $carpeta)
            @php $dentro = $enemigos->where('carpeta_id', $carpeta->id); @endphp
            <details class="en-carpeta" data-carpeta open>
                <summary class="en-carpeta-cab">
                    @include('partials.icon', ['name' => 'folder', 'class' => 'icon-sm'])
                    <span class="en-carpeta-nombre">{{ $carpeta->nombre }}</span>
                    @if ($carpeta->boss)
                        <span class="en-boss en-boss--inline">Boss: {{ $carpeta->boss->nombre }}</span>
                    @endif
                    <span class="en-carpeta-n">{{ $dentro->count() }}</span>
                </summary>
                <div class="en-carpeta-acciones">
                    <button type="button" class="btn-icono" data-editar-carpeta
                            data-id="{{ $carpeta->id }}" data-nombre="{{ $carpeta->nombre }}" data-boss="{{ $carpeta->boss_id }}"
                            aria-label="Editar la carpeta {{ $carpeta->nombre }}" title="Editar carpeta">@include('partials.icon', ['name' => 'edit'])</button>
                    <form method="POST" action="/enemigos/carpetas/{{ $carpeta->id }}"
                          data-confirm="¿Eliminar la carpeta «{{ $carpeta->nombre }}»? Sus enemigos no se borran: pasan a «Sin carpeta».">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-icono btn-icono-peligro" aria-label="Eliminar la carpeta {{ $carpeta->nombre }}" title="Eliminar carpeta">@include('partials.icon', ['name' => 'trash'])</button>
                    </form>
                </div>
                @if ($dentro->isEmpty())
                    <p class="en-carpeta-vacia">Carpeta vacía. Abre un enemigo y elige esta carpeta para guardarlo aquí.</p>
                @endif
                <ul class="en-grid" role="list">
                    @foreach ($dentro as $enemigo)
                        @include('partials.enemigo-card', ['enemigo' => $enemigo])
                    @endforeach
                </ul>
            </details>
        @endforeach

        @if ($sinCarpeta->isNotEmpty())
            <details class="en-carpeta en-carpeta--libre" data-carpeta open>
                @if ($carpetas->isNotEmpty())
                    <summary class="en-carpeta-cab">
                        @include('partials.icon', ['name' => 'skull', 'class' => 'icon-sm'])
                        <span class="en-carpeta-nombre">Sin carpeta</span>
                        <span class="en-carpeta-n">{{ $sinCarpeta->count() }}</span>
                    </summary>
                @endif
                <ul class="en-grid" role="list">
                    @foreach ($sinCarpeta as $enemigo)
                        @include('partials.enemigo-card', ['enemigo' => $enemigo])
                    @endforeach
                </ul>
            </details>
        @endif
    @else
        <div class="vacio">
            @include('partials.icon', ['name' => 'skull', 'class' => 'icon-xl'])
            <h3>Bestiario vacío</h3>
            <p>Aún no has registrado ningún enemigo. ¡Crea el primero!</p>
            <button type="button" class="btn btn-primario" data-modal-abrir="modal-enemigo">
                @include('partials.icon', ['name' => 'plus', 'class' => 'icon-sm']) Añadir primer enemigo
            </button>
        </div>
    @endif
</div>

{{-- MODALES: CARPETAS (nueva / editar; js/pages/enemigos.js rellena la de editar) --}}
@php $bosses = $enemigos->where('es_boss', true); @endphp
@foreach ([['modal-carpeta', 'nc', 'Nueva carpeta', '/enemigos/carpetas', false], ['modal-editar-carpeta', 'ec', 'Editar carpeta', '', true]] as [$mid, $pc, $tit, $accion, $edita])
<dialog class="modal" id="{{ $mid }}" aria-labelledby="{{ $mid }}-t">
    <form class="modal-form" method="POST" action="{{ $accion }}" @if ($edita) id="form-editar-carpeta" @endif>
        @csrf
        @if ($edita) @method('PATCH') @endif
        <header class="modal-cab">
            <h2 id="{{ $mid }}-t">{{ $tit }}</h2>
            <button type="button" class="btn-icono" data-modal-cerrar aria-label="Cerrar">@include('partials.icon', ['name' => 'x'])</button>
        </header>
        <div class="modal-cuerpo">
            <div class="campo">
                <label for="{{ $pc }}-nombre">Nombre <span class="req">*</span></label>
                <input type="text" name="nombre" id="{{ $pc }}-nombre" class="control" required maxlength="255" placeholder="Guarida de Strahd…">
            </div>
            <div class="campo">
                <label for="{{ $pc }}-boss">Boss de la carpeta <small>(opcional)</small></label>
                <select name="boss_id" id="{{ $pc }}-boss" class="control">
                    <option value="">Sin boss asociado</option>
                    @foreach ($bosses as $b)
                        <option value="{{ $b->id }}">{{ $b->nombre }}</option>
                    @endforeach
                </select>
                @if ($bosses->isEmpty())
                    <p class="campo-ayuda">Marca a un enemigo como «Es un boss» para poder asociarlo aquí.</p>
                @endif
            </div>
        </div>
        <footer class="modal-pie">
            <button type="button" class="btn btn-secundario" data-modal-cerrar>Cancelar</button>
            <button type="submit" class="btn btn-primario">Guardar carpeta</button>
        </footer>
    </form>
</dialog>
@endforeach

{{-- MODAL: NUEVO ENEMIGO --}}
<dialog class="modal modal--ancho" id="modal-enemigo" aria-labelledby="titulo-nuevo-enemigo" @if (old('_modal') === 'nuevo') data-abrir-al-cargar @endif>
    <form class="modal-form" method="POST" action="/enemigos" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="_modal" value="nuevo">
        <header class="modal-cab">
            <h2 id="titulo-nuevo-enemigo">Nuevo enemigo</h2>
            <button type="button" class="btn-icono" data-modal-cerrar aria-label="Cerrar">@include('partials.icon', ['name' => 'x'])</button>
        </header>
        <div class="modal-cuerpo">
            @include('partials.enemigo-form', ['p' => 'nuevo', 'nuevo' => true])
        </div>
        <footer class="modal-pie">
            <button type="button" class="btn btn-secundario" data-modal-cerrar>Cancelar</button>
            <button type="submit" class="btn btn-primario">Crear enemigo</button>
        </footer>
    </form>
</dialog>

{{-- MODAL: VER / EDITAR ENEMIGO (lo rellena js/pages/enemigos.js) --}}
<dialog class="modal modal--ancho" id="modal-ver-enemigo" aria-labelledby="ver-titulo">
    <form class="modal-form" id="form-editar-enemigo" method="POST" enctype="multipart/form-data">
        @csrf
        <header class="modal-cab">
            <h2 id="ver-titulo">Enemigo</h2>
            <button type="button" class="btn-icono" data-modal-cerrar aria-label="Cerrar">@include('partials.icon', ['name' => 'x'])</button>
        </header>
        <div class="modal-cuerpo">
            @include('partials.enemigo-form', ['p' => 'ver', 'nuevo' => false])
        </div>
        <footer class="modal-pie">
            <button type="button" class="btn btn-secundario" data-modal-cerrar>Cancelar</button>
            <button type="submit" class="btn btn-primario">Guardar cambios</button>
        </footer>
    </form>
</dialog>
@endsection
