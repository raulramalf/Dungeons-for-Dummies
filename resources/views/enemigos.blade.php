@extends('layouts.app')

@section('titulo', 'Bestiario')
@section('descripcion', 'Tu bestiario de monstruos y enemigos para D&D: crea, busca y ordena por clase de desafío.')

@push('head')
    @vite(['resources/css/pages/enemigos.css', 'resources/js/pages/enemigos.js'])
@endpush

@section('contenido')
<x-bg-media nombre="bestiario-fondo" velo="0.72" :video="false" />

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
            <a class="btn btn-secundario" href="{{ route('combate') }}">
                @include('partials.icon', ['name' => 'swords', 'class' => 'icon-sm']) Combate
            </a>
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
                <button type="button" class="btn btn-secundario btn-sm" data-seleccionar aria-pressed="false">Seleccionar</button>
            </div>
        </div>

        <p class="en-sin-resultados" id="en-sin-resultados" role="status" hidden>Ningún enemigo coincide con la búsqueda.</p>

        {{-- VISTA RAÍZ: las carpetas y, debajo, lo que no está en ninguna --}}
        <ul class="en-carpetas" id="en-carpetas" role="list" @if ($carpetas->isEmpty()) hidden @endif>
            @foreach ($carpetas as $carpeta)
                <li class="en-fol {{ $carpeta->colorPropio() ? '' : 'en-fol--'.$carpeta->color }} {{ $carpeta->esOscura() ? 'en-fol--oscura' : '' }}" style="{{ $carpeta->estiloColor() }}" data-soltar="{{ $carpeta->id }}">
                    <a class="en-fol-enlace" href="#carpeta-{{ $carpeta->id }}" draggable="false">
                        <span class="en-fol-papeles" data-miniaturas="{{ $carpeta->id }}" aria-hidden="true"></span>
                        <span class="en-fol-tapa">
                            <span class="en-fol-nombre">{{ $carpeta->nombre }}</span>
                            <span class="en-fol-n"><span data-n="{{ $carpeta->id }}">{{ $enemigos->where('carpeta_id', $carpeta->id)->count() }}</span> dentro</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>

        <section class="en-vista en-vista--libre" data-vista="" data-soltar="">
            @if ($carpetas->isNotEmpty())
                <h2 class="en-vista-titulo">Sin carpeta</h2>
                <p class="en-carpeta-vacia" data-vacia hidden>Todo está guardado en carpetas. Arrastra aquí un enemigo para sacarlo.</p>
            @endif
            <ul class="en-grid" role="list">
                @foreach ($enemigos->whereNull('carpeta_id') as $enemigo)
                    @include('partials.enemigo-card', ['enemigo' => $enemigo])
                @endforeach
            </ul>
        </section>

        {{-- VISTA DE CADA CARPETA (js/pages/enemigos.js muestra la del #carpeta-ID) --}}
        @foreach ($carpetas as $carpeta)
            <section class="en-vista" data-vista="{{ $carpeta->id }}" data-soltar="{{ $carpeta->id }}" hidden>
                <nav class="en-destinos" aria-label="Volver o mover a otra carpeta">
                    <a class="btn btn-secundario btn-sm" href="#" data-soltar="" draggable="false">
                        @include('partials.icon', ['name' => 'arrow-left', 'class' => 'icon-sm']) Bestiario
                    </a>
                    @foreach ($carpetas->where('id', '!=', $carpeta->id) as $otra)
                        <a class="en-chip" href="#carpeta-{{ $otra->id }}" data-soltar="{{ $otra->id }}" draggable="false">
                            @include('partials.icon', ['name' => 'folder', 'class' => 'icon-sm']) {{ $otra->nombre }}
                        </a>
                    @endforeach
                </nav>
                <header class="en-vista-cab">
                    <h2 class="en-vista-titulo">{{ $carpeta->nombre }}</h2>
                    @if ($carpeta->boss)
                        <span class="en-boss en-boss--inline">Boss: {{ $carpeta->boss->nombre }}</span>
                    @endif
                    <div class="en-vista-acciones">
                        <button type="button" class="btn-icono" data-editar-carpeta
                                data-id="{{ $carpeta->id }}" data-nombre="{{ $carpeta->nombre }}" data-boss="{{ $carpeta->boss_id }}" data-color="{{ $carpeta->color }}"
                                aria-label="Editar la carpeta {{ $carpeta->nombre }}" title="Editar carpeta">@include('partials.icon', ['name' => 'edit'])</button>
                        <form method="POST" action="/enemigos/carpetas/{{ $carpeta->id }}"
                              data-confirm="¿Eliminar la carpeta «{{ $carpeta->nombre }}»? Sus enemigos no se borran: pasan a «Sin carpeta».">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn-icono btn-icono-peligro" aria-label="Eliminar la carpeta {{ $carpeta->nombre }}" title="Eliminar carpeta">@include('partials.icon', ['name' => 'trash'])</button>
                        </form>
                    </div>
                </header>
                <div class="en-carpeta-usar">
                    <a class="btn btn-primario btn-sm" href="{{ route('combate', ['carpeta' => $carpeta->id]) }}">
                        @include('partials.icon', ['name' => 'swords', 'class' => 'icon-sm']) Empezar combate
                    </a>
                    @if ($campanas->isNotEmpty())
                        <form method="POST" action="{{ route('carpetas.campana') }}">
                            @csrf
                            <input type="hidden" name="carpeta_id" value="{{ $carpeta->id }}">
                            <label class="sr-only" for="campana-{{ $carpeta->id }}">Campaña</label>
                            <select name="campana_id" id="campana-{{ $carpeta->id }}" class="control">
                                @foreach ($campanas as $cid => $cnombre)
                                    <option value="{{ $cid }}">{{ $cnombre }}</option>
                                @endforeach
                            </select>
                            <label class="check-inline"><input type="checkbox" name="visible_jugadores"> Visibles</label>
                            <button type="submit" class="btn btn-secundario btn-sm">Añadir a la campaña</button>
                        </form>
                    @endif
                </div>
                <p class="en-carpeta-vacia" data-vacia hidden>Carpeta vacía. Añade un enemigo aquí, o vuelve al bestiario y arrástralo encima de la carpeta.</p>
                <ul class="en-grid" role="list">
                    @foreach ($enemigos->where('carpeta_id', $carpeta->id) as $enemigo)
                        @include('partials.enemigo-card', ['enemigo' => $enemigo])
                    @endforeach
                </ul>
            </section>
        @endforeach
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
                <input type="text" name="nombre" id="{{ $pc }}-nombre" class="control" required maxlength="255" list="{{ $pc }}-campanas" placeholder="Nombre de la campaña, guarida de Strahd…">
                <datalist id="{{ $pc }}-campanas">
                    @foreach ($campanas as $campana)
                        <option value="{{ $campana }}"></option>
                    @endforeach
                </datalist>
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
            <fieldset class="campo en-colores">
                <legend class="campo-etiqueta">Color</legend>
                @foreach (\App\Models\CarpetaEnemigo::COLORES as $clave => $nombre)
                    <label class="en-color en-fol--{{ $clave }}" title="{{ $nombre }}">
                        <input type="radio" name="color" value="{{ $clave }}" class="sr-only" @checked($clave === '')>
                        <span aria-hidden="true"></span><span class="sr-only">{{ $nombre }}</span>
                    </label>
                @endforeach
                <div class="en-color-propio">
                    <label class="en-color-otro"><input type="radio" name="color" value="otro"> Otro</label>
                    <input type="color" value="#fbcb1c" data-color-selector aria-label="Elegir color">
                    <input type="text" name="color_hex" class="control" value="#fbcb1c" maxlength="7" pattern="#[0-9a-fA-F]{6}" placeholder="#rrggbb" spellcheck="false" data-color-hex aria-label="Código del color">
                </div>
            </fieldset>
        </div>
        <footer class="modal-pie">
            <button type="button" class="btn btn-secundario" data-modal-cerrar>Cancelar</button>
            <button type="submit" class="btn btn-primario">Guardar carpeta</button>
        </footer>
    </form>
</dialog>
@endforeach

{{-- MODAL: MOVER (alternativa a arrastrar, para táctil y teclado) --}}
<dialog class="modal" id="modal-mover" aria-labelledby="mover-t">
    <div class="modal-form">
        <header class="modal-cab">
            <h2 id="mover-t">Mover enemigo</h2>
            <button type="button" class="btn-icono" data-modal-cerrar aria-label="Cerrar">@include('partials.icon', ['name' => 'x'])</button>
        </header>
        <div class="modal-cuerpo en-mover-lista">
            <button type="button" class="btn btn-secundario" data-destino="">Sin carpeta</button>
            @foreach ($carpetas as $carpeta)
                <button type="button" class="btn btn-secundario" data-destino="{{ $carpeta->id }}">
                    @include('partials.icon', ['name' => 'folder', 'class' => 'icon-sm']) {{ $carpeta->nombre }}
                </button>
            @endforeach
        </div>
    </div>
</dialog>

{{-- BARRA DE SELECCIÓN MÚLTIPLE --}}
<div class="en-barra-seleccion" id="en-barra-seleccion" role="region" aria-label="Enemigos seleccionados" hidden>
    <span id="en-n-seleccion" role="status">0 seleccionados</span>
    <button type="button" class="btn btn-primario btn-sm" data-mover-seleccion>Mover a…</button>
    <button type="button" class="btn btn-secundario btn-sm" data-seleccionar>Cancelar</button>
</div>

<script type="application/json" id="plantillas">{!! json_encode(config('plantillas_monstruos'), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) !!}</script>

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
            <div class="campo">
                <label for="plantilla">Partir de una plantilla <small>(opcional)</small></label>
                <select id="plantilla" class="control">
                    <option value="">Formulario en blanco</option>
                    @foreach (config('plantillas_monstruos') as $i => $plantilla)
                        <option value="{{ $i }}">{{ $plantilla['nombre'] }}</option>
                    @endforeach
                </select>
                <p class="campo-ayuda">Rellena el formulario; revisa y cambia lo que quieras antes de crear.</p>
            </div>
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
