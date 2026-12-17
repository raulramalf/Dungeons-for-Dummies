@extends('layouts.app')

@section('titulo', 'El Tablón')
@section('descripcion', 'Razas, clases, subclases, hechizos, objetos, enemigos y personajes que comparte la comunidad.')

@push('head')
    @vite(['resources/css/pages/homebrew.css', 'resources/css/pages/tablon.css', 'resources/js/pages/tablon.js'])
@endpush

@section('contenido')
<x-bg-media nombre="tablon-fondo" velo="0.7" :video="false" />

<div class="contenedor tb">
    <x-cuenta-atras-invierno />
    <p class="tb-intro">Lo que otros aventureros han clavado en el tablón. Guárdate una copia o publica lo tuyo desde Homebrew, el Bestiario o tus personajes.</p>

    <nav class="tb-filtros" aria-label="Filtrar por tipo">
        @foreach (['' => 'Todo', 'raza' => 'Razas', 'clase' => 'Clases', 'subclase' => 'Subclases', 'conjuro' => 'Hechizos', 'objeto' => 'Objetos', 'enemigo' => 'Enemigos', 'personaje' => 'Personajes'] as $clave => $texto)
            <a class="btn btn-sm {{ (string) $tipo === $clave ? 'btn-primario' : 'btn-secundario' }}"
               href="{{ route('tablon.index', $clave === '' ? [] : ['tipo' => $clave]) }}"
               @if ((string) $tipo === $clave) aria-current="page" @endif>{{ $texto }}</a>
        @endforeach
    </nav>

    @if ($publicaciones->isEmpty())
        <p class="tarjeta tb-vacio">Todavía no hay nada clavado aquí.</p>
    @else
        <ul class="tb-grid {{ in_array($tipo, ['clase', 'subclase', 'conjuro']) ? 'tb-grid--muro' : '' }}" role="list">
            @foreach ($publicaciones as $p)
                @include('partials.tablon-card')
            @endforeach
        </ul>
        {{ $publicaciones->links() }}
    @endif
</div>
@endsection
