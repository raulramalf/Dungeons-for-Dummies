@extends('layouts.app')

@section('titulo', 'Homebrew')
@section('descripcion', 'Tus razas, clases, subclases, hechizos, armas y objetos propios.')

@push('head')
    @vite(['resources/css/pages/homebrew.css', 'resources/js/pages/homebrew.js'])
@endpush

@php $nombres = ['raza' => 'Raza', 'clase' => 'Clase', 'subclase' => 'Subclase', 'conjuro' => 'Hechizo']; @endphp
@php $estados = ['borrador' => 'Borrador', 'privada' => 'Mía', 'pendiente' => 'Pendiente del máster', 'campana' => 'De campaña', 'global' => 'Global']; @endphp

@section('contenido')
<x-bg-media nombre="homebrew-fondo" velo="0.66" :video="false" />
<div class="contenedor hb">
    @if ($errors->any())
        <div class="alerta alerta-error" role="alert"><ul class="alerta-lista">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="hb-intro tarjeta">
        <p>Aquí creas tus propias razas, clases, subclases, hechizos y objetos. Lo que creas es solo tuyo hasta que lo compartas:</p>
        <ul>
            <li><strong>Usar en campaña:</strong> se lo envías al máster y, si lo aprueba, se puede usar en esa campaña.</li>
            <li><strong>Global:</strong> un administrador puede aceptarlo para que lo tenga toda la web. No hace falta que lo envíes.</li>
            <li><strong>Publicar:</strong> lo cuelga en el <a href="{{ route('tablon.index') }}">Tablón</a> para que otros lo vean y se guarden una copia, sin necesidad de que nadie lo apruebe.</li>
        </ul>
        <p>Los objetos no necesitan aprobación: si diriges una campaña, los añades tú.</p>
    </div>

    @if (collect($pendientes)->flatten(1)->isNotEmpty())
        <section class="tarjeta hb-form">
            <h2 class="form-subtitulo">Esperan tu aprobación</h2>
            @foreach ($pendientes as $tipo => $lista)
                @foreach ($lista as $x)
                    <details>
                        <summary>{{ $nombres[$tipo] }}: <strong>{{ $x->nombre }}</strong> · {{ $x->campana->nombre }}</summary>
                        @include('homebrew._detalle', ['tipo' => $tipo, 'x' => $x])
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

    @if (auth()->user()->esAdmin())
        <section class="tarjeta hb-form">
            <h2 class="form-subtitulo">Todo el homebrew (administración)</h2>
            <p class="campo-ayuda">Lo que marques como global le aparece a todo el mundo.</p>
            @php
                $deTodos = collect($todos)->flatMap(fn ($lista, $tipo) => $lista->map(fn ($x) => [$tipo, $x]));
                [$aceptado, $resto] = $deTodos->partition(fn ($par) => $par[1]->estado === 'global');
                [$copias, $sinAceptar] = $resto->partition(fn ($par) => $par[1]->copia_de_global ?? false);
            @endphp
            @foreach (['Sin aceptar' => $sinAceptar, 'Aceptado' => $aceptado, 'Copias de algo ya aceptado' => $copias] as $titulo => $grupo)
                <details class="hb-grupo">
                    <summary>{{ $titulo }} <span class="hb-estado">{{ $grupo->count() }}</span></summary>
                    <div class="hb-grupo-cuerpo">
                        @forelse ($grupo as [$tipo, $x])
                    <details>
                        <summary>{{ $nombres[$tipo] }}: <strong>{{ $x->nombre }}</strong> · {{ $autores[$x->creada_por] ?? 'sin autor' }} · {{ $estados[$x->estado] }}</summary>
                        @include('homebrew._detalle', ['tipo' => $tipo, 'x' => $x])
                        @if ($x->estado === 'global' || $x->creada_por === auth()->id())
                            <p><a class="btn btn-secundario btn-sm" href="{{ route('homebrew.edit', [$tipo, $x->id]) }}">@include('partials.icon', ['name' => 'edit', 'class' => 'icon-sm']) Editar{{ $tipo === 'raza' ? ' o poner imagen' : '' }}</a></p>
                        @endif
                        @if ($x->estado !== 'borrador')
                            <form class="hb-fila" method="POST" action="{{ route('homebrew.publicar', [$tipo, $x->id]) }}">
                                @csrf
                                @if ($x->estado === 'global')
                                    <button class="btn btn-secundario btn-sm" name="decision" value="quitar">Quitar de globales</button>
                                @else
                                    <button class="btn btn-primario btn-sm" name="decision" value="global">Aceptar como global</button>
                                @endif
                            </form>
                        @endif
                    </details>
                        @empty
                            <p class="campo-ayuda">No hay nada aquí.</p>
                        @endforelse
                    </div>
                </details>
            @endforeach
        </section>
    @endif

    @foreach ($grupos as $tipo => $lista)
        <section class="tarjeta hb-form">
            <div class="hb-fila">
                <h2 class="form-subtitulo">{{ ['raza' => 'Mis razas', 'clase' => 'Mis clases', 'subclase' => 'Mis subclases', 'conjuro' => 'Mis hechizos'][$tipo] }}</h2>
                <a class="btn btn-primario btn-sm" href="{{ route('homebrew.create', $tipo) }}">{{ $tipo === 'conjuro' ? 'Nuevo hechizo' : 'Nueva '.$tipo }}</a>
            </div>
            @forelse ($lista as $x)
                <div class="hb-fila" data-deshacer-item>
                    @if ($x->estado === 'global' && ! auth()->user()->esAdmin())
                        <strong>{{ $x->nombre }}</strong>
                    @else
                        <a href="{{ route('homebrew.edit', [$tipo, $x->id]) }}"><strong>{{ $x->nombre }}</strong></a>
                    @endif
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
                    @if ($x->estado !== 'global' || auth()->user()->esAdmin())
                        <a class="btn-icono" href="{{ route('homebrew.edit', [$tipo, $x->id]) }}" aria-label="Editar {{ $x->nombre }}" title="Editar">@include('partials.icon', ['name' => 'edit'])</a>
                    @endif
                    @include('partials.publicar', ['tipo' => $tipo, 'cosa' => $x])
                    @if ($x->estado !== 'global' || auth()->user()->esAdmin())
                        <form method="POST" action="{{ route('homebrew.destroy', [$tipo, $x->id]) }}" data-deshacer="{{ $x->nombre }}">
                            @csrf @method('DELETE')
                            <button class="btn-icono btn-icono-peligro" aria-label="Eliminar {{ $x->nombre }}">@include('partials.icon', ['name' => 'trash'])</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="campo-ayuda">Todavía no has creado {{ $tipo === 'conjuro' ? 'ninguno' : 'ninguna' }}.</p>
            @endforelse
        </section>
    @endforeach

    <section class="tarjeta hb-form">
        <div class="hb-fila">
            <h2 class="form-subtitulo">Mis objetos y armas</h2>
            <a class="btn btn-primario btn-sm" href="{{ route('objetos.create') }}">Nuevo objeto</a>
        </div>
        @forelse ($objetos as $o)
            <div class="hb-fila" data-deshacer-item>
                <span><a href="{{ route('objetos.edit', $o->id) }}"><strong>{{ $o->nombre }}</strong></a>
                    <small>{{ \App\Models\Objeto::TIPOS[$o->tipo] }}@if ($o->campanas->isNotEmpty()) · en {{ $o->campanas->pluck('nombre')->implode(', ') }}@endif</small></span>
                @php $libres = $dirijo->except($o->campanas->pluck('id')->all()); @endphp
                @if ($libres->isNotEmpty())
                    <form method="POST" data-campana-objeto action="{{ route('campana.objetos.anadir', $libres->keys()->first()) }}">
                        @csrf
                        <input type="hidden" name="objeto_id" value="{{ $o->id }}">
                        <select class="control" aria-label="Campaña" data-destino>@foreach ($libres as $cid => $c)<option value="{{ route('campana.objetos.anadir', $cid) }}">{{ $c }}</option>@endforeach</select>
                        <button class="btn btn-secundario btn-sm">Añadir a campaña</button>
                    </form>
                @endif
                <a class="btn-icono" href="{{ route('objetos.edit', $o->id) }}" aria-label="Editar {{ $o->nombre }}" title="Editar">@include('partials.icon', ['name' => 'edit'])</a>
                @include('partials.publicar', ['tipo' => 'objeto', 'cosa' => $o])
                <form method="POST" action="{{ route('objetos.destroy', $o->id) }}" data-deshacer="{{ $o->nombre }}">
                    @csrf @method('DELETE')
                    <button class="btn-icono btn-icono-peligro" aria-label="Eliminar {{ $o->nombre }}">@include('partials.icon', ['name' => 'trash'])</button>
                </form>
            </div>
        @empty
            <p class="campo-ayuda">Todavía no has creado ninguno. Si diriges una campaña, puedes añadirlos sin que nadie los apruebe.</p>
        @endforelse
    </section>
</div>
@endsection
