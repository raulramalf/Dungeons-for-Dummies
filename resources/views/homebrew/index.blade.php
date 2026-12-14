@extends('layouts.app')

@section('titulo', 'Homebrew')
@section('descripcion', 'Tus razas y clases propias para usarlas en tus personajes y campañas.')

@push('head')
    @vite(['resources/css/pages/homebrew.css', 'resources/js/pages/homebrew.js'])
@endpush

@php $estados = ['borrador' => 'Borrador', 'privada' => 'Mía', 'pendiente' => 'Pendiente del máster', 'campana' => 'De campaña']; @endphp

@section('contenido')
<div class="contenedor hb">
    @if ($errors->any())
        <div class="alerta alerta-error" role="alert"><ul class="alerta-lista">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    @if ($pendientes['raza']->isNotEmpty() || $pendientes['clase']->isNotEmpty())
        <section class="tarjeta hb-form">
            <h2 class="form-subtitulo">Esperan tu aprobación</h2>
            @foreach ($pendientes as $tipo => $lista)
                @foreach ($lista as $x)
                    <details>
                        <summary>{{ ucfirst($tipo) }}: <strong>{{ $x->nombre }}</strong> · {{ $x->campana->nombre }}</summary>
                        <p>{{ $tipo === 'raza' ? $x->{'tamaño'}.' · '.$x->velocidad.' pies' : $x->dado_golpe.' · '.implode(', ', $x->tiradas_salvacion ?? []) }}</p>
                        <p>{{ $x->descripcion }}</p>
                        <ul>@foreach ($x->rasgos ?? [] as $r)<li>{{ is_array($r) ? 'Nivel '.($r['nivel'] ?? 1).' · '.($r['nombre'] ?? '').': '.($r['descripcion'] ?? '') : $r }}</li>@endforeach</ul>
                        @if ($tipo === 'clase')
                            @foreach ($x->subclases as $s)
                                <p><strong>Subclase {{ $s->nombre }}</strong>: {{ collect($s->rasgos)->map(fn ($r) => ($r['nombre'] ?? '').' ('.($r['descripcion'] ?? '').')')->implode('; ') }}</p>
                            @endforeach
                        @endif
                    </details>
                    <form class="hb-fila" method="POST" action="{{ route('homebrew.resolver', [$tipo, $x->id]) }}">
                        @csrf
                        <button class="btn btn-primario btn-sm" name="decision" value="aprobar">Aprobar</button>
                        <button class="btn btn-secundario btn-sm" name="decision" value="rechazar">Rechazar</button>
                    </form>
                @endforeach
            @endforeach
        </section>
    @endif

    @foreach ($grupos as $tipo => $lista)
        <section class="tarjeta hb-form">
            <div class="hb-fila">
                <h2 class="form-subtitulo">{{ $tipo === 'raza' ? 'Mis razas' : 'Mis clases' }}</h2>
                <a class="btn btn-primario btn-sm" href="{{ route('homebrew.create', $tipo) }}">Nueva {{ $tipo }}</a>
            </div>
            @forelse ($lista as $x)
                <div class="hb-fila">
                    <a href="{{ route('homebrew.edit', [$tipo, $x->id]) }}"><strong>{{ $x->nombre }}</strong></a>
                    <span class="hb-estado hb-estado--{{ $x->estado }}">{{ $estados[$x->estado] }}{{ $x->campana ? ' · '.$x->campana->nombre : '' }}</span>
                    @if ($x->estado === 'privada' && $campanas->isNotEmpty())
                        <form method="POST" action="{{ route('homebrew.proponer', [$tipo, $x->id]) }}">
                            @csrf
                            <select name="campana_id" class="control" aria-label="Campaña">@foreach ($campanas as $cid => $c)<option value="{{ $cid }}">{{ $c }}</option>@endforeach</select>
                            <button class="btn btn-secundario btn-sm">Usar en campaña</button>
                        </form>
                    @elseif (in_array($x->estado, ['pendiente', 'campana']))
                        <form method="POST" action="{{ route('homebrew.retirar', [$tipo, $x->id]) }}">@csrf<button class="btn btn-secundario btn-sm">Retirar</button></form>
                    @endif
                    <form method="POST" action="{{ route('homebrew.destroy', [$tipo, $x->id]) }}" data-confirm="¿Eliminar {{ $x->nombre }}?">
                        @csrf @method('DELETE')
                        <button class="btn-icono btn-icono-peligro" aria-label="Eliminar {{ $x->nombre }}">@include('partials.icon', ['name' => 'trash'])</button>
                    </form>
                </div>
            @empty
                <p class="campo-ayuda">Todavía no has creado ninguna.</p>
            @endforelse
        </section>
    @endforeach
</div>
@endsection
