{{-- Ficha de una raza o clase homebrew, para revisarla. Parámetros: $tipo, $x --}}
@php
    // Las razas guardan cada rasgo como «Nombre: descripción»; las clases, como {nivel, nombre, descripcion}
    $rasgo = function ($r) {
        if (is_array($r)) {
            return ['nivel' => $r['nivel'] ?? 1, 'nombre' => $r['nombre'] ?? '', 'descripcion' => $r['descripcion'] ?? ''];
        }
        [$nombre, $descripcion] = array_pad(explode(': ', (string) $r, 2), 2, '');
        return ['nivel' => null, 'nombre' => $nombre, 'descripcion' => $descripcion];
    };
    $datos = $tipo === 'raza'
        ? [
            'Tamaño' => $x->{'tamaño'},
            'Velocidad' => str_replace('.', ',', (string) $x->velocidad).' m',
            'Idiomas' => implode(', ', $x->idiomas ?? []),
        ]
        : [
            'Dado de golpe' => $x->dado_golpe,
            'Salvaciones' => implode(', ', $x->tiradas_salvacion ?? []),
        ];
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
        <p class="hb-descripcion">{{ $x->descripcion }}</p>
    @endif

    @if (! empty($x->rasgos))
        <h3 class="hb-titulo">{{ $tipo === 'raza' ? 'Rasgos de raza' : 'Rasgos de clase' }}</h3>
        <ul class="hb-rasgos">
            @foreach ($x->rasgos as $r)
                @php $r = $rasgo($r); @endphp
                <li>
                    <strong>{{ $r['nivel'] ? 'Nivel '.$r['nivel'].' · ' : '' }}{{ $r['nombre'] }}</strong>
                    @if ($r['descripcion'])<p>{{ $r['descripcion'] }}</p>@endif
                </li>
            @endforeach
        </ul>
    @endif

    @if ($tipo === 'clase')
        @foreach ($x->subclases as $s)
            <h3 class="hb-titulo">Subclase: {{ $s->nombre }}</h3>
            <ul class="hb-rasgos">
                @foreach ($s->rasgos ?? [] as $r)
                    @php $r = $rasgo($r); @endphp
                    <li><strong>{{ $r['nombre'] }}</strong>@if ($r['descripcion'])<p>{{ $r['descripcion'] }}</p>@endif</li>
                @endforeach
            </ul>
        @endforeach
    @endif
</div>
