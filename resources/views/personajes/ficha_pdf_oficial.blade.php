<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Ficha de {{ $personaje->nombre }}</title>
@php
    $f = \App\Support\FichaDatos::para($personaje, $tipo ?? 'completa');
    $est = $f['est'];
    $resumen = $f['resumen'];
    $p = ['fondo' => '#f6eed8', 'caja' => '#fbf6e8', 'borde' => '#8a1c1c', 'titulo' => '#8a1c1c', 'texto' => '#241008',
          'suave' => '#8a7752', 'linea' => '#e2d1aa', 'cabbg' => '#8a1c1c', 'cabfg' => '#fdf3e3', 'alt' => '#f6ecd2', 'acento' => '#b8862b'];
@endphp
<style>
    /* Estilo Oficial 2024: la disposición clásica de una hoja de 5e (cajas, características a la izquierda), en pergamino y granate */
    @include('personajes.ficha._estilos', ['p' => $p])

    .banda { text-align: center; font-weight: bold; letter-spacing: 0.24em; font-size: 12px; text-transform: uppercase; color: #8a1c1c; border-bottom: 2px solid #8a1c1c; padding-bottom: 5px; margin-bottom: 9px; }
    table.fila { width: 100%; border-collapse: separate; border-spacing: 5px 0; margin: 0 -5px 8px; width: calc(100% + 10px); }
    table.fila td { vertical-align: top; }
    .ident { border: 1.4px solid #8a1c1c; border-radius: 6px; background: #fbf6e8; padding: 7px 11px; }
    .ident-n { font-size: 19px; font-weight: bold; color: #6e0f0f; line-height: 1.1; }
    .ident-s { font-size: 8.6px; color: #4a3520; margin-top: 3px; }
    .ident-s b { color: #8a1c1c; text-transform: uppercase; font-size: 7px; letter-spacing: 0.05em; }
    .tile { border: 1.4px solid #8a1c1c; border-radius: 6px; background: #fbf6e8; text-align: center; padding: 5px 3px 6px; }
    .tile-l { font-size: 6.4px; text-transform: uppercase; letter-spacing: 0.06em; color: #8a1c1c; font-weight: bold; }
    .tile-v { font-size: 18px; font-weight: bold; color: #3a1c08; line-height: 1.15; }
    .tile-s { font-size: 6.8px; color: #8a7752; }
    .tile-v.txt { font-size: 11px; padding: 3px 0; }

    table.cols { width: 100%; border-collapse: separate; border-spacing: 0; }
    table.cols > tbody > tr > td { vertical-align: top; }
    .izq { width: 24%; padding-right: 9px; }

    .car { border: 1.4px solid #8a1c1c; border-radius: 6px; background: #fbf6e8; padding: 5px 7px 6px; margin-bottom: 7px; page-break-inside: avoid; }
    .car-cab { width: 100%; border-collapse: collapse; margin-bottom: 3px; border-bottom: 1px solid #e2d1aa; }
    .car-cab td { vertical-align: middle; padding-bottom: 3px; }
    .car-n { font-size: 8.4px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.05em; color: #6e0f0f; }
    .car-s { font-size: 6.8px; color: #8a7752; }
    .car-m { font-size: 19px; font-weight: bold; color: #3a1c08; text-align: right; }
    table.hab { width: 100%; border-collapse: collapse; }
    table.hab td { font-size: 7.8px; padding: 0.9px 0; }
    table.hab td.b { text-align: right; font-weight: bold; width: 24px; }
    table.hab tr.on td { color: #6e0f0f; font-weight: bold; }
    table.hab tr.salv td { border-bottom: 1px dotted #e2d1aa; padding-bottom: 2px; }

    .comp { font-size: 8.2px; margin-bottom: 3px; }
    .comp b { color: #8a1c1c; }
    .marca { display: inline-block; width: 6px; height: 6px; border: 1px solid #8a1c1c; margin: 0 2px 0 6px; }
    .marca.on { background: #8a1c1c; }
    .mag td { text-align: center; }
</style>
</head>
<body>

<div class="banda">Hoja de personaje · Dungeons for Dummies</div>

{{-- CABECERA --}}
<table class="fila"><tr>
    <td style="width:35%">
        <div class="ident">
            <div class="ident-n">{{ $personaje->nombre }}</div>
            <div class="ident-s"><b>Clase</b> {{ $personaje->clase->nombre ?? '—' }}@if($personaje->subclase) · {{ $personaje->subclase->nombre }}@endif</div>
            <div class="ident-s"><b>Especie</b> {{ $personaje->raza->nombre ?? '—' }} &nbsp; <b>Trasfondo</b> {{ $personaje->trasfondo->nombre ?? '—' }}</div>
            @if($personaje->divinidad)<div class="ident-s"><b>Divinidad</b> {{ $personaje->divinidad }}</div>@endif
        </div>
    </td>
    <td style="width:9%"><div class="tile"><div class="tile-l">Nivel</div><div class="tile-v">{{ $personaje->nivel }}</div>@if($personaje->experiencia)<div class="tile-s">{{ number_format($personaje->experiencia) }} PX</div>@endif</div></td>
    <td style="width:11%"><div class="tile"><div class="tile-l">Armadura</div><div class="tile-v">{{ $est->clase_de_armadura ?? '—' }}</div><div class="tile-s">CA</div></div></td>
    <td style="width:15%"><div class="tile"><div class="tile-l">Puntos de golpe</div><div class="tile-v">{{ $est->pg_actuales ?? '?' }} / {{ $est->pg_maximos ?? '?' }}</div><div class="tile-s">Temporales {{ $est->pg_temporales ?? 0 }}</div></div></td>
    <td style="width:11%"><div class="tile"><div class="tile-l">Dados de golpe</div><div class="tile-v">{{ $est->dados_golpe_disponibles ?? '—' }}</div><div class="tile-s">disponibles</div></div></td>
    <td style="width:19%"><div class="tile"><div class="tile-l">Salvaciones contra muerte</div>
        <div class="tile-s" style="margin-top:3px">Éxitos @for($i = 1; $i <= 3; $i++)<span class="f-muerte {{ $i <= ($est->exitos_muerte ?? 0) ? 'lleno' : '' }}"></span>@endfor</div>
        <div class="tile-s" style="margin-top:3px">Fallos &nbsp;@for($i = 1; $i <= 3; $i++)<span class="f-muerte {{ $i <= ($est->fallos_muerte ?? 0) ? 'lleno' : '' }}"></span>@endfor</div></div></td>
</tr></table>

@unless($resumen)
<table class="fila"><tr>
    <td style="width:20%"><div class="tile"><div class="tile-l">Bono de competencia</div><div class="tile-v">{{ $f['bonoStr'] }}</div></div></td>
    <td style="width:20%"><div class="tile"><div class="tile-l">Iniciativa</div><div class="tile-v">{{ $f['iniciativa'] }}</div></div></td>
    <td style="width:20%"><div class="tile"><div class="tile-l">Velocidad</div><div class="tile-v">{{ $f['velocidad'] }}</div></div></td>
    <td style="width:20%"><div class="tile"><div class="tile-l">Tamaño</div><div class="tile-v txt">{{ $f['tamano'] }}</div></div></td>
    <td style="width:20%"><div class="tile"><div class="tile-l">Percepción pasiva</div><div class="tile-v">{{ $f['percepcionPasiva'] }}</div></div></td>
</tr></table>

<table class="cols"><tr>
<td class="izq">
    @foreach($f['caracteristicas'] as $c)
        <div class="car">
            <table class="car-cab"><tr>
                <td><div class="car-n">{{ $c['nombre'] }}</div><div class="car-s">Puntuación {{ $c['valor'] }}</div></td>
                <td class="car-m">{{ $c['mod'] }}</td>
            </tr></table>
            <table class="hab">
                <tr class="salv {{ $c['salvacion']['competente'] ? 'on' : '' }}"><td><span class="f-punto {{ $c['salvacion']['competente'] ? 'lleno' : '' }}"></span>Salvación</td><td class="b">{{ $c['salvacion']['bono'] }}</td></tr>
                @foreach($c['habilidades'] as $h)
                    <tr class="{{ $h['competente'] ? 'on' : '' }}"><td><span class="f-punto {{ $h['competente'] ? 'lleno' : '' }}"></span>{{ $h['nombre'] }}</td><td class="b">{{ $h['bono'] }}</td></tr>
                @endforeach
            </table>
        </div>
    @endforeach
</td>
<td>
@endunless

    @include('personajes.ficha._ataques')

@unless($resumen)
    @if($f['aptitud'])
    <div class="f-caja">
        <div class="f-titulo">Aptitud mágica</div>
        <table class="f-tabla mag" style="margin:0"><tr>
            <th style="text-align:center">Característica</th><th style="text-align:center">Modificador</th><th style="text-align:center">CD de salvación</th><th style="text-align:center">Ataque de conjuro</th>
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

<div class="f-pie">Dungeons for Dummies · Ficha generada el {{ $f['fecha'] }}</div>

{{-- SEGUNDA PÁGINA: conjuros, dotes, equipo, historia y descripción de rasgos --}}
<div class="{{ $resumen ? '' : 'f-pagina-2' }}">
    @include('personajes.ficha._conjuros')
    @include('personajes.ficha._dotes')
    @include('personajes.ficha._equipo')
    @unless($resumen)
        @include('personajes.ficha._historia')
        @include('personajes.ficha._rasgos_descripcion')
    @endunless
    <div class="f-pie">Dungeons for Dummies · {{ $personaje->nombre }}</div>
</div>

</body>
</html>
