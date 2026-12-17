@extends('layouts.app')

@section('titulo', 'Gremio de Héroes')
@section('descripcion', 'Tus personajes de D&D 5.5e: consulta, edita y exporta sus fichas.')

@push('head')
    @vite(['resources/css/pages/personajes.css', 'resources/js/pages/personajes.js'])
@endpush

@section('contenido')
<x-bg-media nombre="personajes-fondo" velo="0.66" :video="false" />

<div class="contenedor">
    @php
        $hayCarpetas = $carpetas->isNotEmpty();
        // Lo guardado en una carpeta solo se ve dentro de ella
        $sueltos = $personajes->whereNull('carpeta_id')->values();
        $conVistas = $personajes->count() > 1 && $sueltos->isNotEmpty();
    @endphp

    <div class="barra-acciones">
        <p class="barra-acciones-info">
            @if ($personajes->isNotEmpty())
                {{ $personajes->count() }} {{ $personajes->count() === 1 ? 'héroe' : 'héroes' }} en tu gremio
            @else
                Tu gremio está vacío
            @endif
        </p>
        @if ($conVistas)
            <div class="pj-vistas" role="group" aria-label="Vista de personajes" data-pj-vistas hidden>
                <button type="button" class="pj-vista-btn" data-pj-vista="carrusel" aria-pressed="true">Carrusel</button>
                <button type="button" class="pj-vista-btn" data-pj-vista="cuadricula" aria-pressed="false">Cuadrícula</button>
            </div>
        @endif
        <div class="barra-acciones-botones">
            @if ($hayCarpetas && $personajes->isNotEmpty())
                <button type="button" class="btn btn-secundario" data-seleccionar aria-pressed="false">Seleccionar</button>
            @endif
            <button type="button" class="btn btn-secundario" data-modal-abrir="modal-carpeta">
                @include('partials.icon', ['name' => 'folder', 'class' => 'icon-sm']) Nueva carpeta
            </button>
            <a href="{{ route('personajes.create') }}" class="btn btn-primario">
                @include('partials.icon', ['name' => 'plus', 'class' => 'icon-sm']) Crear personaje
            </a>
        </div>
    </div>

    @if ($personajes->isNotEmpty() || $hayCarpetas)
        {{-- VISTA PRINCIPAL: los personajes sin carpeta; las carpetas van debajo del carrusel o encima de la cuadrícula --}}
        <section class="pj-vista pj-libre" data-vista="">
        @if ($hayCarpetas)
            <div class="pj-carpetas" id="pj-carpetas">
            <h2 class="en-vista-titulo">Carpetas</h2>
            <ul class="en-carpetas" role="list">
                @foreach ($carpetas as $carpeta)
                    @php $dentro = $personajes->where('carpeta_id', $carpeta->id); @endphp
                    <li class="en-fol {{ $carpeta->colorPropio() ? '' : 'en-fol--'.$carpeta->color }} {{ $carpeta->esOscura() ? 'en-fol--oscura' : '' }}" style="{{ $carpeta->estiloColor() }}" data-soltar="{{ $carpeta->id }}">
                        <a class="en-fol-enlace" href="#carpeta-{{ $carpeta->id }}" draggable="false">
                            <span class="en-fol-papeles" aria-hidden="true">
                                @foreach ($dentro->take(3) as $p)
                                    <span style="background-image:url('{{ str_replace(["'", '\\'], ['%27', '%5C'], $p->avatar_url) }}')"></span>
                                @endforeach
                            </span>
                            <span class="en-fol-tapa">
                                <span class="en-fol-nombre">{{ $carpeta->nombre }}</span>
                                <span class="en-fol-n">{{ $dentro->count() }} dentro</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
            </div>
        @endif

        {{-- Carrusel: se muestra solo con JS y con 2+ personajes; sin JS queda la cuadrícula. --}}
        @if ($conVistas)
            <section class="pj-carrusel" data-pj-carrusel hidden role="region" aria-roledescription="carrusel" aria-label="Tus personajes" tabindex="0">
                <div class="pj-escena">
                    @foreach ($sueltos->values() as $i => $p)
                        <article class="pj-slide" data-pj-slide role="group" aria-roledescription="diapositiva" aria-label="{{ $i + 1 }} de {{ $sueltos->count() }}: {{ $p->nombre }}">
                            <img src="{{ $p->avatar_url }}" alt="" width="400" height="500" decoding="async" draggable="false"
                                 @if ($i > 2) loading="lazy" @endif>
                            <div class="pj-slide-velo"></div>
                            <p class="pj-slide-lateral">{{ $p->nombre }}</p>
                            <div class="pj-slide-info">
                                <span class="pj-slide-nivel">Nivel {{ $p->nivel }}</span>
                                <h3 class="pj-slide-nombre">{{ $p->nombre }}</h3>
                                <p class="pj-slide-meta">{{ $p->raza->nombre ?? 'Especie' }} · {{ $p->clase->nombre ?? 'Clase' }}</p>
                                <div class="pj-slide-acciones">
                                    <a href="{{ route('personajes.show', $p) }}" class="pj-sb pj-sb-ver">
                                        @include('partials.icon', ['name' => 'eye', 'class' => 'icon-sm']) Ver ficha
                                    </a>
                                    <a href="{{ route('personajes.edit', $p) }}" class="pj-sb pj-sb-edit">
                                        @include('partials.icon', ['name' => 'edit', 'class' => 'icon-sm']) Editar
                                    </a>
                                    @if ($hayCarpetas)
                                        <button type="button" class="pj-sb pj-sb-pub" data-mover="{{ $p->id }}" aria-label="Mover a {{ $p->nombre }} de carpeta" title="Mover a carpeta">@include('partials.icon', ['name' => 'folder', 'class' => 'icon-sm'])</button>
                                    @endif
                                    @include('partials.publicar', ['tipo' => 'personaje', 'cosa' => $p, 'soloIcono' => true, 'clase' => 'pj-sb pj-sb-pub'])
                                    <form action="{{ route('personajes.destroy', $p) }}" method="POST"
                                          data-confirm="¿Eliminar a {{ $p->nombre }}? Esta acción no se puede deshacer.">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="pj-sb pj-sb-del" aria-label="Eliminar a {{ $p->nombre }}" title="Eliminar">
                                            @include('partials.icon', ['name' => 'trash', 'class' => 'icon-sm'])
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
                <button type="button" class="pj-nav pj-nav-prev" data-pj-nav="-1" aria-label="Personaje anterior">
                    @include('partials.icon', ['name' => 'chevron-left'])
                </button>
                <button type="button" class="pj-nav pj-nav-next" data-pj-nav="1" aria-label="Personaje siguiente">
                    @include('partials.icon', ['name' => 'chevron-right'])
                </button>
                <div class="pj-puntos" role="group" aria-label="Elegir personaje">
                    @foreach ($sueltos->values() as $i => $p)
                        <button type="button" class="pj-punto" data-pj-punto="{{ $i }}" aria-label="{{ $p->nombre }}"></button>
                    @endforeach
                </div>
                {{-- WCAG 2.2.2: el avance automático se puede detener (también en móvil, donde no hay :hover) --}}
                <button type="button" class="btn btn-secundario btn-sm pj-pausa" data-pj-pausa aria-pressed="false">Pausar el carrusel</button>
                <p class="sr-only" aria-live="polite" data-pj-anuncio></p>
            </section>
        @endif

        @if ($sueltos->isEmpty())
            <p class="en-carpeta-vacia">Todos tus personajes están guardados en carpetas.</p>
        @endif

        <ul class="pj-grid" role="list" data-pj-grid>
            @foreach ($sueltos as $p)
                @include('partials.personaje-card')
            @endforeach
        </ul>
        </section>

        {{-- Cada carpeta (js/pages/personajes-carpetas.js muestra la del #carpeta-ID) --}}
        @foreach ($carpetas as $carpeta)
            @php $dentro = $personajes->where('carpeta_id', $carpeta->id); @endphp
            <section class="pj-vista en-vista" data-vista="{{ $carpeta->id }}" data-soltar="{{ $carpeta->id }}" hidden>
                <nav class="en-destinos" aria-label="Volver o mover a otra carpeta">
                    <a class="btn btn-secundario btn-sm" href="#" data-soltar="" draggable="false">
                        @include('partials.icon', ['name' => 'arrow-left', 'class' => 'icon-sm']) Gremio
                    </a>
                    @foreach ($carpetas->where('id', '!=', $carpeta->id) as $otra)
                        <a class="en-chip" href="#carpeta-{{ $otra->id }}" data-soltar="{{ $otra->id }}" draggable="false">
                            @include('partials.icon', ['name' => 'folder', 'class' => 'icon-sm']) {{ $otra->nombre }}
                        </a>
                    @endforeach
                </nav>
                <header class="en-vista-cab">
                    <h2 class="en-vista-titulo">{{ $carpeta->nombre }}</h2>
                    <div class="en-vista-acciones">
                        <button type="button" class="btn-icono" data-editar-carpeta
                                data-id="{{ $carpeta->id }}" data-nombre="{{ $carpeta->nombre }}" data-color="{{ $carpeta->color }}"
                                aria-label="Editar la carpeta {{ $carpeta->nombre }}" title="Editar carpeta">@include('partials.icon', ['name' => 'edit'])</button>
                        <form method="POST" action="{{ route('personajes.carpetas.destroy', $carpeta->id) }}"
                              data-confirm="¿Eliminar la carpeta «{{ $carpeta->nombre }}»? Sus personajes no se borran: pasan a «Sin carpeta».">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn-icono btn-icono-peligro" aria-label="Eliminar la carpeta {{ $carpeta->nombre }}" title="Eliminar carpeta">@include('partials.icon', ['name' => 'trash'])</button>
                        </form>
                    </div>
                </header>
                @if ($dentro->isEmpty())
                    <p class="en-carpeta-vacia">Carpeta vacía. Vuelve al gremio y arrastra un personaje encima de la carpeta.</p>
                @endif
                <ul class="pj-grid" role="list">
                    @foreach ($dentro as $p)
                        @include('partials.personaje-card')
                    @endforeach
                </ul>
            </section>
        @endforeach
    @else
        <div class="vacio">
            @include('partials.icon', ['name' => 'shield', 'class' => 'icon-xl'])
            <h3>No hay personajes aún</h3>
            <p>¡Crea tu primer héroe y comienza tu aventura!</p>
            <a href="{{ route('personajes.create') }}" class="btn btn-primario">
                @include('partials.icon', ['name' => 'sword', 'class' => 'icon-sm']) Crear mi primer personaje
            </a>
        </div>
    @endif

</div>
{{-- MODALES: CARPETAS --}}
@foreach ([['modal-carpeta', 'nc', 'Nueva carpeta', route('personajes.carpetas.store'), false], ['modal-editar-carpeta', 'ec', 'Editar carpeta', '', true]] as [$mid, $pc, $tit, $accion, $edita])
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
                <input type="text" name="nombre" id="{{ $pc }}-nombre" class="control" required maxlength="255">
            </div>
            @include('partials.carpeta-colores')
        </div>
        <footer class="modal-pie">
            <button type="button" class="btn btn-secundario" data-modal-cerrar>Cancelar</button>
            <button type="submit" class="btn btn-primario">Guardar carpeta</button>
        </footer>
    </form>
</dialog>
@endforeach

@if ($hayCarpetas)
    <dialog class="modal" id="modal-mover" aria-labelledby="mover-t">
        <div class="modal-form">
            <header class="modal-cab">
                <h2 id="mover-t">Mover personaje</h2>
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

    <form id="form-mover" method="POST" action="{{ route('personajes.carpetas.mover') }}" hidden>
        @csrf @method('PATCH')
        <input type="hidden" name="carpeta_id">
    </form>

    <div class="en-barra-seleccion" id="pj-barra-seleccion" role="region" aria-label="Personajes seleccionados" hidden>
        <span id="pj-n-seleccion" role="status">0 seleccionados</span>
        <button type="button" class="btn btn-primario btn-sm" data-mover-seleccion>Mover a…</button>
        <button type="button" class="btn btn-secundario btn-sm" data-seleccionar>Cancelar</button>
    </div>
@endif
@endsection
