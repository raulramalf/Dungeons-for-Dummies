@extends('layouts.app')

@php
    $esRaza = $tipo === 'raza';
    $titulo = ($item->exists ? 'Editar ' : ($tipo === 'conjuro' ? 'Nuevo ' : 'Nueva ')) . ($tipo === 'conjuro' ? 'hechizo' : $tipo);
    $filas = old('rasgos') ?? collect($item->rasgos ?? [])->map(function ($r) {
        if (is_array($r)) {
            return $r + ['nombre' => $r['name'] ?? ''];
        }
        [$n, $d] = array_pad(explode(': ', (string) $r, 2), 2, '');
        return ['nombre' => $n, 'descripcion' => $d];
    })->all();
@endphp

@section('titulo', $titulo)
@section('descripcion', 'Crea tu propio contenido.')

@push('head')
    @vite(['resources/css/pages/homebrew.css', 'resources/js/pages/homebrew.js'])
@endpush

@section('contenido')
<x-bg-media nombre="homebrew-fondo" velo="0.66" :video="false" />
<div class="contenedor hb">
    <p><a href="{{ route('homebrew.index') }}">← Mi homebrew</a></p>

    @if ($errors->any())
        <div class="alerta alerta-error" role="alert"><ul class="alerta-lista">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    @if ($bases->isNotEmpty())
        <form class="hb-base" method="GET">
            <label for="desde">Partir de una existente</label>
            <select id="desde" name="desde" class="control">
                @foreach ($bases as $bid => $bnombre)<option value="{{ $bid }}" @selected(request('desde') == $bid)>{{ $bnombre }}</option>@endforeach
            </select>
            <button class="btn btn-secundario btn-sm">Copiar</button>
        </form>
    @endif

    <form class="tarjeta hb-form" method="POST" enctype="multipart/form-data" action="{{ $item->exists ? route('homebrew.update', [$tipo, $item->id]) : route('homebrew.store', $tipo) }}">
        @csrf
        @if ($item->exists) @method('PUT') @endif
        <p class="campo-ayuda">Con lo marcado con * ya se puede jugar. Si falta algo, se guarda como borrador y solo la ves tú.</p>

        <div class="campo">
            <label for="nombre">Nombre <span class="req">*</span></label>
            <input id="nombre" name="nombre" class="control" required maxlength="100" value="{{ old('nombre', $item->nombre) }}">
        </div>

        @if ($tipo === 'subclase')
            <div class="hb-dos">
                <div class="campo">
                    <label for="clase">Clase <span class="req">*</span></label>
                    <select id="clase" name="clase_id" class="control" required>
                        @foreach ($clasesBase as $cid => $cnombre)<option value="{{ $cid }}" @selected(old('clase_id', $item->clase_id) == $cid)>{{ $cnombre }}</option>@endforeach
                    </select>
                </div>
                <div class="campo">
                    <label for="nivel-sub">Se elige en el nivel</label>
                    <input id="nivel-sub" type="number" name="nivel_disponible" class="control" min="1" max="20" required value="{{ old('nivel_disponible', $item->nivel_disponible ?? 3) }}">
                </div>
            </div>
            <p class="campo-ayuda">Además pon una descripción o al menos un rasgo.</p>
        @elseif ($tipo === 'conjuro')
            <div class="hb-dos">
                <div class="campo">
                    <label for="nivel">Nivel <span class="req">*</span></label>
                    <select id="nivel" name="nivel" class="control">
                        @foreach (range(0, 9) as $n)<option value="{{ $n }}" @selected((int) old('nivel', $item->nivel) === $n)>{{ $n ? 'Nivel '.$n : 'Truco' }}</option>@endforeach
                    </select>
                </div>
                <div class="campo">
                    <label for="escuela">Escuela <span class="req">*</span></label>
                    <select id="escuela" name="escuela" class="control">
                        <option value="">Sin decidir</option>
                        @foreach (\App\Http\Controllers\HomebrewController::ESCUELAS as $e)<option @selected(old('escuela', $item->escuela) === $e)>{{ $e }}</option>@endforeach
                    </select>
                </div>
                @foreach (['tiempo_lanzamiento' => ['Tiempo de lanzamiento', 'Acción'], 'alcance' => ['Alcance', '18 metros'], 'duracion' => ['Duración', 'Instantáneo']] as $campo => [$etiqueta, $ejemplo])
                    <div class="campo">
                        <label for="{{ $campo }}">{{ $etiqueta }}</label>
                        <input id="{{ $campo }}" name="{{ $campo }}" class="control" maxlength="100" placeholder="{{ $ejemplo }}" value="{{ old($campo, $item->$campo) }}">
                    </div>
                @endforeach
                <div class="campo">
                    <label for="material">Componente material</label>
                    <input id="material" name="material" class="control" maxlength="500" value="{{ old('material', $item->material) }}">
                </div>
            </div>
            <fieldset class="campo hb-checks">
                <legend>Componentes</legend>
                @foreach (['V' => 'Verbal', 'S' => 'Somático', 'M' => 'Material'] as $v => $etiqueta)
                    <label class="check-inline"><input type="checkbox" name="componentes[]" value="{{ $v }}" @checked(in_array($v, old('componentes', $item->componentes ?? [])))> {{ $etiqueta }}</label>
                @endforeach
                <label class="check-inline"><input type="checkbox" name="concentracion" value="1" @checked(old('concentracion', $item->concentracion))> Concentración</label>
                <label class="check-inline"><input type="checkbox" name="ritual" value="1" @checked(old('ritual', $item->ritual))> Ritual</label>
            </fieldset>
            <fieldset class="campo hb-checks">
                <legend>Clases que lo lanzan</legend>
                @foreach ($lanzadores as $v => $etiqueta)
                    <label class="check-inline"><input type="checkbox" name="clases[]" value="{{ $v }}" @checked(in_array($v, old('clases', $item->clases ?? [])))> {{ $etiqueta }}</label>
                @endforeach
            </fieldset>
        @elseif ($esRaza)
            <div class="hb-dos">
                <div class="campo">
                    <label for="tamano">Tamaño <span class="req">*</span></label>
                    <select id="tamano" name="tamano" class="control">
                        <option value="">Sin decidir</option>
                        @foreach (['Pequeño', 'Mediano', 'Grande'] as $t)<option @selected(old('tamano', $item->{'tamaño'}) === $t)>{{ $t }}</option>@endforeach
                    </select>
                </div>
                <div class="campo">
                    <label for="velocidad">Velocidad en metros <span class="req">*</span></label>
                    <input id="velocidad" type="number" name="velocidad" class="control" min="0" max="60" step="0.5" value="{{ old('velocidad', $item->exists ? ($item->velocidad ?: '') : ($item->velocidad ?? 9)) }}">
                </div>
            </div>
        @else
            <div class="hb-dos">
                <div class="campo">
                    <label for="dado">Dado de golpe <span class="req">*</span></label>
                    <select id="dado" name="dado_golpe" class="control">
                        <option value="">Sin decidir</option>
                        @foreach (['d6', 'd8', 'd10', 'd12'] as $d)<option @selected(old('dado_golpe', $item->dado_golpe) === $d)>{{ $d }}</option>@endforeach
                    </select>
                </div>
                <div class="campo">
                    <label for="principal">Característica principal</label>
                    <select id="principal" name="habilidad_principal" class="control">
                        <option value="">—</option>
                        @foreach (array_keys($siglas) as $a)<option @selected(old('habilidad_principal', $item->habilidad_principal) === $a)>{{ $a }}</option>@endforeach
                    </select>
                </div>
            </div>
            <fieldset class="campo hb-checks">
                <legend>Salvaciones (hasta 2) <span class="req">*</span></legend>
                @foreach (array_keys($siglas) as $a)
                    <label class="check-inline"><input type="checkbox" name="tiradas_salvacion[]" value="{{ $a }}" @checked(in_array($a, old('tiradas_salvacion', $item->tiradas_salvacion ?? [])))> {{ $a }}</label>
                @endforeach
            </fieldset>
        @endif

        <h2 class="form-subtitulo">{{ $tipo === 'conjuro' ? 'Qué hace' : 'Opcional: cuando quieras' }}</h2>
        <div class="campo">
            <label for="descripcion">Descripción @if ($tipo === 'conjuro')<span class="req">*</span>@endif</label>
            <textarea id="descripcion" name="descripcion" class="control" data-rico rows="6" maxlength="20000">{{ old('descripcion', $item->descripcion) }}</textarea>
        </div>
        @if ($esRaza)
            <div class="campo">
                <label for="imagen">Ilustración</label>
                @if ($item->imagen)
                    <img class="hb-imagen" src="{{ Storage::disk('public')->url($item->imagen) }}" alt="Ilustración actual de {{ $item->nombre }}">
                    <label class="check-inline"><input type="checkbox" name="quitar_imagen" value="1"> Quitar la imagen</label>
                @endif
                <input id="imagen" type="file" name="imagen" class="control" accept="image/*">
            </div>
            <div class="campo">
                <label for="idiomas">Idiomas (separados por comas)</label>
                <input id="idiomas" name="idiomas" class="control" maxlength="300" value="{{ old('idiomas', implode(', ', $item->idiomas ?? [])) }}">
            </div>
        @endif
        @if ($tipo === 'conjuro')
            <div class="campo">
                <label for="superiores">A niveles superiores</label>
                <textarea id="superiores" name="a_niveles_superiores" class="control" rows="2" maxlength="3000">{{ old('a_niveles_superiores', $item->a_niveles_superiores) }}</textarea>
            </div>
        @else
            <p class="campo-etiqueta">{{ $esRaza ? 'Rasgos' : 'Rasgos por nivel' }}</p>
            @include('homebrew._rasgos', ['filas' => $filas, 'conNivel' => ! $esRaza])
        @endif

        <button type="submit" class="btn btn-primario">Guardar</button>
    </form>

    @if ($tipo === 'clase' && $item->exists)
        <section class="tarjeta hb-form" id="subclases">
            <h2 class="form-subtitulo">Subclases</h2>
            @foreach ($subclases as $s)
                <div class="hb-fila">
                    <span>{{ $s->nombre }} · nivel {{ $s->nivel_disponible }}</span>
                    <a class="btn btn-secundario btn-sm" href="{{ route('homebrew.edit', [$tipo, $item->id, 'subclase' => $s->id]) }}#subclases">Editar</a>
                    <form method="POST" action="{{ route('homebrew.subclase.borrar', [$item->id, $s->id]) }}" data-confirm="¿Eliminar la subclase {{ $s->nombre }}?">
                        @csrf @method('DELETE')
                        <button class="btn btn-secundario btn-sm">Eliminar</button>
                    </form>
                </div>
            @endforeach

            <form method="POST" action="{{ route('homebrew.subclase', $item->id) }}">
                @csrf
                <input type="hidden" name="subclase_id" value="{{ $subclase?->id }}">
                <p class="campo-etiqueta">{{ $subclase ? 'Editar subclase' : 'Nueva subclase' }}</p>
                <div class="hb-dos">
                    <div class="campo"><label for="sub-nombre">Nombre <span class="req">*</span></label><input id="sub-nombre" name="sub_nombre" class="control" required maxlength="100" value="{{ $subclase?->nombre }}"></div>
                    <div class="campo"><label for="sub-nivel">Se elige en el nivel</label><input id="sub-nivel" type="number" name="sub_nivel" class="control" min="1" max="20" value="{{ $subclase->nivel_disponible ?? 3 }}"></div>
                </div>
                <div class="campo"><label for="sub-desc">Descripción</label><textarea id="sub-desc" name="sub_descripcion" class="control" data-rico rows="5" maxlength="20000">{{ $subclase?->descripcion }}</textarea></div>
                @include('homebrew._rasgos', ['filas' => $subclase->rasgos ?? [], 'conNivel' => true])
                <button class="btn btn-primario">Guardar subclase</button>
            </form>
        </section>
    @endif
</div>
@endsection
