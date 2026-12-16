@extends('layouts.app')

@section('titulo', 'Gremio de Héroes')
@section('descripcion', 'Tus personajes de D&D 5.5e: consulta, edita y exporta sus fichas.')

@push('head')
    @vite(['resources/css/pages/personajes.css', 'resources/js/pages/personajes.js'])
@endpush

@section('contenido')
<x-bg-media nombre="personajes-fondo" velo="0.66" :video="false" />

<div class="contenedor">

    <div class="barra-acciones">
        <p class="barra-acciones-info">
            @if ($personajes->isNotEmpty())
                {{ $personajes->count() }} {{ $personajes->count() === 1 ? 'héroe' : 'héroes' }} en tu gremio
            @else
                Tu gremio está vacío
            @endif
        </p>
        @if ($personajes->count() > 1)
            <div class="pj-vistas" role="group" aria-label="Vista de personajes" data-pj-vistas hidden>
                <button type="button" class="pj-vista-btn" data-pj-vista="carrusel" aria-pressed="true">Carrusel</button>
                <button type="button" class="pj-vista-btn" data-pj-vista="cuadricula" aria-pressed="false">Cuadrícula</button>
            </div>
        @endif
        <a href="{{ route('personajes.create') }}" class="btn btn-primario">
            @include('partials.icon', ['name' => 'plus', 'class' => 'icon-sm']) Crear personaje
        </a>
    </div>

    @if ($personajes->isNotEmpty())
        {{-- Carrusel: se muestra solo con JS y con 2+ personajes; sin JS queda la cuadrícula. --}}
        @if ($personajes->count() > 1)
            <section class="pj-carrusel" data-pj-carrusel hidden role="region" aria-roledescription="carrusel" aria-label="Tus personajes" tabindex="0">
                <div class="pj-escena">
                    @foreach ($personajes->values() as $i => $p)
                        <article class="pj-slide" data-pj-slide role="group" aria-roledescription="diapositiva" aria-label="{{ $i + 1 }} de {{ $personajes->count() }}: {{ $p->nombre }}">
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
                    @foreach ($personajes->values() as $i => $p)
                        <button type="button" class="pj-punto" data-pj-punto="{{ $i }}" aria-label="{{ $p->nombre }}"></button>
                    @endforeach
                </div>
                <p class="sr-only" aria-live="polite" data-pj-anuncio></p>
            </section>
        @endif

        <ul class="pj-grid" role="list" data-pj-grid>
            @foreach ($personajes as $p)
                <li class="pj-card">
                    <a class="pj-media" href="{{ route('personajes.show', $p) }}" tabindex="-1" aria-hidden="true">
                        <img src="{{ $p->avatar_url }}" alt="" width="400" height="500"
                             @if (! $loop->first) loading="lazy" @endif decoding="async">
                        <span class="pj-nivel">Nivel {{ $p->nivel }}</span>
                    </a>

                    <div class="pj-cuerpo">
                        <h3 class="pj-nombre">
                            <a href="{{ route('personajes.show', $p) }}">{{ $p->nombre }}</a>
                        </h3>
                        <p class="pj-meta">{{ $p->raza->nombre ?? 'Especie' }} · {{ $p->clase->nombre ?? 'Clase' }}</p>

                        <div class="pj-acciones">
                            <a href="{{ route('personajes.show', $p) }}" class="btn btn-primario btn-sm">
                                @include('partials.icon', ['name' => 'eye', 'class' => 'icon-sm']) Ver ficha
                            </a>
                            <a href="{{ route('personajes.edit', $p) }}" class="btn-icono" aria-label="Editar a {{ $p->nombre }}" title="Editar">
                                @include('partials.icon', ['name' => 'edit'])
                            </a>
                            @include('partials.publicar', ['tipo' => 'personaje', 'cosa' => $p, 'soloIcono' => true])
                            <form action="{{ route('personajes.destroy', $p) }}" method="POST"
                                  data-confirm="¿Eliminar a {{ $p->nombre }}? Esta acción no se puede deshacer.">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-icono btn-icono-peligro" aria-label="Eliminar a {{ $p->nombre }}" title="Eliminar">
                                    @include('partials.icon', ['name' => 'trash'])
                                </button>
                            </form>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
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
@endsection
