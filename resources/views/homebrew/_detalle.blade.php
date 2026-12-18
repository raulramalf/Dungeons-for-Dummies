{{-- Ficha de algo homebrew, para revisarla. Parámetros: $tipo, $x --}}
@php
    // Las razas guardan cada rasgo como «Nombre: descripción»; las clases, como {nivel, nombre, descripcion}
    $rasgo = function ($r) {
        if (is_array($r)) {
            return ['nivel' => $r['nivel'] ?? 1, 'nombre' => $r['nombre'] ?? '', 'descripcion' => $r['descripcion'] ?? ''];
        }
        [$nombre, $descripcion] = array_pad(explode(': ', (string) $r, 2), 2, '');
        return ['nivel' => null, 'nombre' => $nombre, 'descripcion' => $descripcion];
    };
    $datos = match ($tipo) {
        'raza' => [
            'Tamaño' => $x->{'tamaño'},
            'Velocidad' => str_replace('.', ',', (string) $x->velocidad).' m',
            'Idiomas' => implode(', ', $x->idiomas ?? []),
        ],
        'clase' => [
            'Dado de golpe' => $x->dado_golpe,
            'Salvaciones' => implode(', ', $x->tiradas_salvacion ?? []),
        ],
        'subclase' => [
            'Clase' => $x->clase?->nombre,
            'Se elige en el nivel' => $x->nivel_disponible,
        ],
        'conjuro' => [
            'Nivel' => $x->nivel ?: 'Truco',
            'Escuela' => $x->escuela,
            'Lanzamiento' => $x->tiempo_lanzamiento,
            'Alcance' => $x->alcance,
            'Componentes' => implode(', ', $x->componentes ?? []).($x->material ? " ({$x->material})" : ''),
            'Duración' => $x->duracion.($x->concentracion ? ' (concentración)' : ''),
            'Ritual' => $x->ritual ? 'Sí' : '',
            'Clases' => implode(', ', array_map(fn ($c) => \App\Http\Controllers\HomebrewController::LANZADORES[$c] ?? $c, $x->clases ?? [])),
        ],
    };
@endphp
<div class="hb-detalle">
    @if ($tipo === 'raza' && $x->imagen && empty($sinImagen))
        <img class="hb-imagen" src="{{ Storage::disk('public')->url($x->imagen) }}" alt="" loading="lazy">
    @endif
    <dl class="hb-datos">
        @foreach (array_filter($datos) as $etiqueta => $valor)
            <div><dt>{{ $etiqueta }}</dt><dd>{{ $valor }}</dd></div>
        @endforeach
    </dl>

    @if ($x->descripcion)
        <div class="hb-descripcion hb-rico">{!! \App\Support\HtmlSeguro::limpiar($x->descripcion) !!}</div>
    @endif
    @if ($tipo === 'conjuro' && $x->a_niveles_superiores)
        <p class="hb-descripcion"><strong>A niveles superiores:</strong> {{ $x->a_niveles_superiores }}</p>
    @endif

    @if (! empty($x->rasgos))
        <h3 class="hb-titulo">{{ ['raza' => 'Rasgos de raza', 'clase' => 'Rasgos de clase', 'subclase' => 'Rasgos de subclase'][$tipo] }}</h3>
        <ul class="hb-rasgos">
            @foreach ($x->rasgos as $r)
                @php $r = $rasgo($r); @endphp
                <li>
                    <strong>{{ $r['nivel'] ? 'Nivel '.$r['nivel'].' · ' : '' }}{{ $r['nombre'] }}</strong>
                    @if ($r['descripcion'])<div class="hb-rico">{!! \App\Support\HtmlSeguro::limpiar($r['descripcion']) !!}</div>@endif
                </li>
            @endforeach
        </ul>
    @endif

    @if ($tipo === 'clase')
        @foreach ($x->subclases->whereNull('estado') as $s)
            <h3 class="hb-titulo">Subclase: {{ $s->nombre }}</h3>
            <ul class="hb-rasgos">
                @foreach ($s->rasgos ?? [] as $r)
                    @php $r = $rasgo($r); @endphp
                    <li><strong>{{ $r['nombre'] }}</strong>@if ($r['descripcion'])<div class="hb-rico">{!! \App\Support\HtmlSeguro::limpiar($r['descripcion']) !!}</div>@endif</li>
                @endforeach
            </ul>
        @endforeach
    @endif
</div>
