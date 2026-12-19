@extends('layouts.app')

@section('titulo', 'Clases')
@section('descripcion', 'Administración de clases personalizadas.')

@push('head')
    @vite('resources/css/pages/admin-clases.css')
@endpush

@section('contenido')
<x-bg-media nombre="homebrew-fondo" velo="0.66" :video="false" />
<div class="contenedor">
    @if ($errors->any())
        <div class="alerta alerta-error" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="barra-acciones">
        @php $comunidad = $clases->filter(fn ($c) => $c->personalizada || $c->estado === 'global')->count(); @endphp
        <p class="barra-acciones-info">{{ $comunidad }} de la comunidad · {{ $clases->count() - $comunidad }} oficiales</p>
        <a href="{{ route('admin.clases.create') }}" class="btn btn-primario">
            @include('partials.icon', ['name' => 'plus', 'class' => 'icon-sm']) Nueva clase
        </a>
    </div>

    <ul class="ac-lista" role="list">
        @foreach ($clases as $clase)
            <li class="ac-item tarjeta {{ $clase->personalizada || $clase->estado === 'global' ? 'ac-item--propia' : '' }}">
                <div class="ac-cuerpo">
                    <h3>{{ $clase->nombre }}
                        @if ($clase->personalizada || $clase->estado === 'global')<span class="ac-badge">Comunidad</span>@endif
                    </h3>
                    <p class="ac-meta">{{ $clase->dado_golpe }} · Característica principal: {{ $clase->habilidad_principal ?? '—' }} · {{ $clase->personajes_count }} {{ $clase->personajes_count === 1 ? 'personaje' : 'personajes' }}</p>
                    @if ($clase->descripcion)<p class="ac-desc">{{ \App\Support\HtmlSeguro::texto($clase->descripcion, 140) }}</p>@endif
                </div>
                @if ($clase->estado === 'global')
                    <div class="ac-acciones">
                        <a href="{{ route('homebrew.edit', ['clase', $clase->id]) }}" class="btn-icono" aria-label="Editar {{ $clase->nombre }}" title="Editar">@include('partials.icon', ['name' => 'edit'])</a>
                    </div>
                @elseif ($clase->personalizada)
                    <div class="ac-acciones">
                        <a href="{{ route('admin.clases.edit', $clase) }}" class="btn-icono" aria-label="Editar {{ $clase->nombre }}" title="Editar">@include('partials.icon', ['name' => 'edit'])</a>
                        <form method="POST" action="{{ route('admin.clases.destroy', $clase) }}" data-confirm="¿Eliminar la clase «{{ $clase->nombre }}»?">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn-icono btn-icono-peligro" aria-label="Eliminar {{ $clase->nombre }}" title="Eliminar">@include('partials.icon', ['name' => 'trash'])</button>
                        </form>
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
</div>
@endsection
