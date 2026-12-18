<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Ficha de {{ $personaje->nombre }}</title>
@php
    $f = \App\Support\FichaDatos::para($personaje, $tipo ?? 'completa');
    $est = $f['est'];
    $resumen = $f['resumen'];
    $p = ['fondo' => '#1c0a0f', 'caja' => '#2a1117', 'borde' => '#b8923f', 'titulo' => '#e6c473', 'texto' => '#f1e5d1',
          'suave' => '#a99278', 'linea' => '#4d2a2f', 'cabbg' => '#701a28', 'cabfg' => '#fbeed8', 'alt' => '#331820', 'acento' => '#d9a441'];
@endphp
<style>
    /* Clásica oscura: fondo granate casi negro con filos dorados; características, habilidades y combate en tres columnas */
    @include('personajes.ficha._estilos', ['p' => $p])
    html { background: #1c0a0f; }

    table.cab { width: 100%; border-collapse: separate; border-spacing: 0; border: 1.6px solid #b8923f; border-radius: 6px; background: #2a1117; margin-bottom: 9px; }
    table.cab td { vertical-align: middle; padding: 9px 14px; }
    .cab-marca { font-size: 7.4px; letter-spacing: 0.34em; text-transform: uppercase; color: #a99278; }
    .cab-nombre { font-size: 24px; font-weight: bold; color: #e6c473; letter-spacing: 0.03em; line-height: 1.15; }
    .cab-sub { font-size: 9.2px; color: #f1e5d1; margin-top: 2px; }
    .cab-sub i { color: #a99278; font-style: normal; }
    .cab-nivel { text-align: center; border-left: 1px solid #4d2a2f; width: 16%; }
    .cab-nivel b { display: block; font-size: 26px; color: #e6c473; line-height: 1.1; }
    .cab-nivel span { font-size: 6.6px; text-transform: uppercase; letter-spacing: 0.12em; color: #a99278; }

    table.cols { width: 100%; border-collapse: separate; border-spacing: 0; }
    table.cols > tbody > tr > td { vertical-align: top; }
    .c1 { width: 19%; padding-right: 8px; }
    .c2 { width: 30%; padding-right: 8px; }

    .car { border: 1.4px solid #b8923f; border-radius: 6px; background: #2a1117; text-align: center; padding: 5px 3px 6px; margin-bottom: 6px; }
    .car-n { font-size: 7px; text-transform: uppercase; letter-spacing: 0.12em; color: #a99278; }
    .car-m { font-size: 24px; font-weight: bold; color: #e6c473; line-height: 1.15; }
    .car-v { display: inline-block; border: 1px solid #b8923f; border-radius: 9px; padding: 0 9px; font-size: 8.6px; color: #f1e5d1; background: #331820; }

    table.lista { width: 100%; border-collapse: collapse; }
    table.lista td { font-size: 8.1px; padding: 1.7px 0; border-bottom: 1px solid #3d2025; }
    table.lista td.b { text-align: right; font-weight: bold; width: 24px; color: #e6c473; }
    table.lista tr.on td { font-weight: bold; color: #ffe4a4; }
    .lista-g { font-size: 6.8px; text-transform: uppercase; letter-spacing: 0.12em; color: #d9a441; font-weight: bold; padding-top: 5px; }
    .f-punto { border-color: #b8923f; } .f-punto.lleno { background: #e6c473; }

    table.tiles { width: 100%; border-collapse: separate; border-spacing: 4px 0; margin: 0 -4px 8px; width: calc(100% + 8px); }
    table.tiles td { width: 25%; vertical-align: top; }
    .tile { border: 1.4px solid #b8923f; border-radius: 6px; background: #2a1117; text-align: center; padding: 4px 2px 5px; }
    .tile-l { font-size: 6.2px; text-transform: uppercase; letter-spacing: 0.08em; color: #a99278; }
    .tile-v { font-size: 15px; font-weight: bold; color: #e6c473; line-height: 1.2; }
    .comp { font-size: 8.2px; margin-bottom: 3px; }
    .comp b { color: #e6c473; }
    .marca { display: inline-block; width: 6px; height: 6px; border: 1px solid #b8923f; margin: 0 2px 0 6px; }
    .marca.on { background: #e6c473; }
    .mag td { text-align: center; }
    .f-muerte { border-color: #b8923f; } .f-muerte.lleno { background: #e6c473; }
    .f-tabla tr:nth-child(even) td { background: #331820; }
    .f-chip { color: #f1e5d1; }
</style>
</head>
<body>

<table class="cab"><tr>
    <td>
        <div class="cab-marca">Dungeons for Dummies</div>
        <div class="cab-nombre">{{ $personaje->nombre }}</div>
        <div class="cab-sub">
            {{ $personaje->clase->nombre ?? '—' }}@if($personaje->subclase) <i>({{ $personaje->subclase->nombre }})</i>@endif
            <i>·</i> {{ $personaje->raza->nombre ?? '—' }} <i>·</i> {{ $personaje->trasfondo->nombre ?? '—' }}
            @if($personaje->divinidad) <i>·</i> {{ $personaje->divinidad }}@endif
        </div>
    </td>
    <td class="cab-nivel"><b>{{ $personaje->nivel }}</b><span>Nivel @if($personaje->experiencia) · {{ number_format($personaje->experiencia) }} PX @endif</span></td>
</tr></table>

@unless($resumen)
<table class="cols"><tr>
{{-- COLUMNA 1: CARACTERÍSTICAS --}}
<td class="c1">
    @foreach($f['caracteristicas'] as $c)
        <div class="car">
            <div class="car-n">{{ $c['nombre'] }}</div>
            <div class="car-m">{{ $c['mod'] }}</div>
            <div class="car-v">{{ $c['valor'] }}</div>
        </div>
    @endforeach
</td>

{{-- COLUMNA 2: SALVACIONES Y HABILIDADES --}}
<td class="c2">
    <div class="f-caja">
        <div class="f-titulo">Salvaciones</div>
        <table class="lista">
            @foreach($f['caracteristicas'] as $c)
                <tr class="{{ $c['salvacion']['competente'] ? 'on' : '' }}"><td><span class="f-punto {{ $c['salvacion']['competente'] ? 'lleno' : '' }}"></span>{{ $c['nombre'] }}</td><td class="b">{{ $c['salvacion']['bono'] }}</td></tr>
            @endforeach
        </table>
    </div>
    <div class="f-caja" style="page-break-inside:auto">
        <div class="f-titulo">Habilidades</div>
        <table class="lista">
            @foreach($f['caracteristicas'] as $c)
                @continue(empty($c['habilidades']))
                <tr><td colspan="2" class="lista-g">{{ $c['nombre'] }}</td></tr>
                @foreach($c['habilidades'] as $h)
                    <tr class="{{ $h['competente'] ? 'on' : '' }}"><td><span class="f-punto {{ $h['competente'] ? 'lleno' : '' }}"></span>{{ $h['nombre'] }}</td><td class="b">{{ $h['bono'] }}</td></tr>
                @endforeach
            @endforeach
        </table>
    </div>
</td>

{{-- COLUMNA 3: COMBATE --}}
<td>
@endunless

    <table class="tiles"><tr>
        <td><div class="tile"><div class="tile-l">Armadura</div><div class="tile-v">{{ $est->clase_de_armadura ?? '—' }}</div></div></td>
        <td><div class="tile"><div class="tile-l">Puntos de golpe</div><div class="tile-v">{{ $est->pg_actuales ?? '?' }}/{{ $est->pg_maximos ?? '?' }}</div></div></td>
        <td><div class="tile"><div class="tile-l">Iniciativa</div><div class="tile-v">{{ $f['iniciativa'] }}</div></div></td>
        <td><div class="tile"><div class="tile-l">Velocidad</div><div class="tile-v" style="font-size:12px;padding-top:2px">{{ $f['velocidad'] }}</div></div></td>
    </tr></table>
@unless($resumen)
    <table class="tiles"><tr>
        <td><div class="tile"><div class="tile-l">Competencia</div><div class="tile-v">{{ $f['bonoStr'] }}</div></div></td>
        <td><div class="tile"><div class="tile-l">Dados de golpe</div><div class="tile-v">{{ $est->dados_golpe_disponibles ?? '—' }}</div></div></td>
        <td><div class="tile"><div class="tile-l">Percepción pasiva</div><div class="tile-v">{{ $f['percepcionPasiva'] }}</div></div></td>
        <td><div class="tile"><div class="tile-l">Tamaño</div><div class="tile-v" style="font-size:9px;padding-top:4px">{{ $f['tamano'] }}</div></div></td>
    </tr></table>
    <div class="f-caja">
        <div class="comp" style="margin:0">Salvaciones contra muerte &nbsp;· éxitos @for($i = 1; $i <= 3; $i++)<span class="f-muerte {{ $i <= ($est->exitos_muerte ?? 0) ? 'lleno' : '' }}"></span>@endfor &nbsp; fallos @for($i = 1; $i <= 3; $i++)<span class="f-muerte {{ $i <= ($est->fallos_muerte ?? 0) ? 'lleno' : '' }}"></span>@endfor</div>
    </div>
@endunless

    @include('personajes.ficha._ataques')

@unless($resumen)
    @if($f['aptitud'])
    <div class="f-caja">
        <div class="f-titulo">Aptitud mágica</div>
        <table class="f-tabla mag" style="margin:0"><tr>
            <th style="text-align:center">Característica</th><th style="text-align:center">Mod.</th><th style="text-align:center">CD salv.</th><th style="text-align:center">Ataque</th>
        </tr><tr>
            <td><b>{{ $f['aptitud']['nombre'] }}</b></td><td><b>{{ $f['aptitud']['mod'] }}</b></td><td><b>{{ $f['aptitud']['cd'] }}</b></td><td><b>{{ $f['aptitud']['ataque'] }}</b></td>
        </tr></table>
    </div>
    @endif

    @include('personajes.ficha._rasgos_nombres')

    @if($personaje->dotes->isNotEmpty())
    <div class="f-caja">
        <div class="f-titulo">Dotes</div>
        <div class="f-chips">@foreach($personaje->dotes as $d)<span class="f-chip">{{ $d->nombre }}</span> @endforeach</div>
    </div>
    @endif

    <div class="f-caja">
        <div class="f-titulo">Entrenamiento y competencias</div>
        <div class="comp"><b>Armaduras</b>
            @foreach(['Ligeras', 'Medias', 'Pesadas', 'Escudos'] as $a)<span class="marca {{ in_array($a, $f['armaduras']) ? 'on' : '' }}"></span>{{ $a }}@endforeach
        </div>
        <div class="comp"><b>Armas</b> {{ $f['armas'] ?: '—' }}</div>
        <div class="comp"><b>Herramientas</b> {{ $f['herramientas'] ?: '—' }}</div>
    </div>
</td></tr></table>
@endunless

<div class="{{ $resumen ? '' : 'f-pagina-2' }}">
    @include('personajes.ficha._conjuros')
    @include('personajes.ficha._dotes')
    @include('personajes.ficha._equipo')
    @unless($resumen)
        @include('personajes.ficha._historia')
        @include('personajes.ficha._rasgos_descripcion')
    @endunless
    <div class="f-pie">Dungeons for Dummies · {{ $personaje->nombre }} · {{ $f['fecha'] }}</div>
</div>

</body>
</html>
