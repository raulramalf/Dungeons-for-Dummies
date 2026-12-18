<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Ficha de {{ $personaje->nombre }}</title>
@php
    $f = \App\Support\FichaDatos::para($personaje, $tipo ?? 'completa');
    $est = $f['est'];
    $resumen = $f['resumen'];
    $p = ['fondo' => '#f3eefa', 'caja' => '#ffffff', 'borde' => '#6b45a8', 'titulo' => '#4a2b82', 'texto' => '#261a3d',
          'suave' => '#7d6e9c', 'linea' => '#ddd2ee', 'cabbg' => '#4a2b82', 'cabfg' => '#f3eaff', 'alt' => '#f4effb', 'acento' => '#b8902f'];
@endphp
<style>
    /* Mística: cabecera violeta con filo dorado, las seis características como gemas y el resto en dos columnas */
    @include('personajes.ficha._estilos', ['p' => $p])
    body { padding: 0 0 18px; }
    .pag { padding: 0 28px; }

    .cabecera { background: #35205f; color: #f4ecff; text-align: center; padding: 16px 28px 14px; border-bottom: 4px solid #d4af37; margin-bottom: 14px; }
    .cab-marca { font-size: 8px; letter-spacing: 0.38em; text-transform: uppercase; color: #d4af37; }
    .cab-nombre { font-size: 27px; font-weight: bold; letter-spacing: 0.04em; margin: 4px 0 3px; color: #ffffff; }
    .cab-sub { font-size: 9.4px; color: #d9c9f5; letter-spacing: 0.06em; }
    .cab-sub b { color: #d4af37; font-weight: normal; }

    table.gemas { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 0 -6px 9px; width: calc(100% + 12px); }
    table.gemas td { width: 16.66%; text-align: center; vertical-align: top; }
    .gema { border: 1.6px solid #6b45a8; border-radius: 8px; background: #ffffff; padding: 5px 2px 6px; }
    .gema-a { font-size: 8px; letter-spacing: 0.16em; font-weight: bold; color: #b8902f; }
    .gema-m { font-size: 22px; font-weight: bold; color: #35205f; line-height: 1.1; }
    .gema-v { display: inline-block; border: 1px solid #6b45a8; border-radius: 9px; padding: 0 8px; font-size: 8.4px; color: #4a2b82; background: #f4effb; margin-top: 1px; }
    .gema-n { font-size: 6.4px; text-transform: uppercase; letter-spacing: 0.06em; color: #7d6e9c; }

    table.fila { border-collapse: separate; border-spacing: 5px 0; margin: 0 -5px 9px; width: calc(100% + 10px); }
    table.fila td { width: 16.66%; vertical-align: top; }
    .tile { border: 1.4px solid #6b45a8; border-radius: 6px; background: #ffffff; text-align: center; padding: 5px 2px 6px; }
    .tile-l { font-size: 6.4px; text-transform: uppercase; letter-spacing: 0.07em; color: #7d6e9c; font-weight: bold; }
    .tile-v { font-size: 15px; font-weight: bold; color: #35205f; line-height: 1.2; }
    .tile-v.oro { color: #8a6a1c; }

    table.cols { width: 100%; border-collapse: separate; border-spacing: 0; }
    table.cols > tbody > tr > td { vertical-align: top; }
    .izq { width: 36%; padding-right: 9px; }

    table.lista { width: 100%; border-collapse: collapse; }
    table.lista td { font-size: 8.2px; padding: 1.8px 0; border-bottom: 1px dotted #ddd2ee; }
    table.lista td.b { text-align: right; font-weight: bold; width: 26px; color: #35205f; }
    table.lista tr.on td { font-weight: bold; color: #4a2b82; }
    .lista-g { font-size: 7px; text-transform: uppercase; letter-spacing: 0.1em; color: #b8902f; font-weight: bold; padding-top: 5px; }
    .comp { font-size: 8.2px; margin-bottom: 3px; }
    .comp b { color: #4a2b82; }
    .marca { display: inline-block; width: 6px; height: 6px; border: 1px solid #6b45a8; margin: 0 2px 0 6px; }
    .marca.on { background: #6b45a8; }
    .mag td { text-align: center; }
    .muertes { font-size: 7.4px; color: #7d6e9c; }
</style>
</head>
<body>

<div class="cabecera">
    <div class="cab-marca">Dungeons for Dummies</div>
    <div class="cab-nombre">{{ $personaje->nombre }}</div>
    <div class="cab-sub">
        <b>Nivel</b> {{ $personaje->nivel }} &nbsp;·&nbsp; {{ $personaje->clase->nombre ?? '—' }}@if($personaje->subclase) ({{ $personaje->subclase->nombre }})@endif
        &nbsp;·&nbsp; {{ $personaje->raza->nombre ?? '—' }} &nbsp;·&nbsp; {{ $personaje->trasfondo->nombre ?? '—' }}
        @if($personaje->divinidad) &nbsp;·&nbsp; <b>Divinidad</b> {{ $personaje->divinidad }}@endif
    </div>
</div>

<div class="pag">

@unless($resumen)
{{-- LAS SEIS CARACTERÍSTICAS --}}
<table class="gemas"><tr>
    @foreach($f['caracteristicas'] as $c)
        <td><div class="gema">
            <div class="gema-a">{{ $c['abrev'] }}</div>
            <div class="gema-m">{{ $c['mod'] }}</div>
            <div class="gema-v">{{ $c['valor'] }}</div>
            <div class="gema-n">{{ $c['nombre'] }}</div>
        </div></td>
    @endforeach
</tr></table>
@endunless

{{-- COMBATE --}}
<table class="fila"><tr>
    <td><div class="tile"><div class="tile-l">Armadura</div><div class="tile-v">{{ $est->clase_de_armadura ?? '—' }}</div></div></td>
    <td><div class="tile"><div class="tile-l">Puntos de golpe</div><div class="tile-v">{{ $est->pg_actuales ?? '?' }}/{{ $est->pg_maximos ?? '?' }}</div></div></td>
    <td><div class="tile"><div class="tile-l">Dados de golpe</div><div class="tile-v">{{ $est->dados_golpe_disponibles ?? '—' }}</div></div></td>
    <td><div class="tile"><div class="tile-l">Iniciativa</div><div class="tile-v">{{ $f['iniciativa'] }}</div></div></td>
    <td><div class="tile"><div class="tile-l">Velocidad</div><div class="tile-v">{{ $f['velocidad'] }}</div></div></td>
    <td><div class="tile"><div class="tile-l">Competencia</div><div class="tile-v oro">{{ $f['bonoStr'] }}</div></div></td>
</tr></table>

@unless($resumen)
<table class="cols"><tr>
<td class="izq">
    <div class="f-caja">
        <div class="f-titulo">Salvaciones</div>
        <table class="lista">
            @foreach($f['caracteristicas'] as $c)
                <tr class="{{ $c['salvacion']['competente'] ? 'on' : '' }}"><td><span class="f-punto {{ $c['salvacion']['competente'] ? 'lleno' : '' }}"></span>{{ $c['nombre'] }}</td><td class="b">{{ $c['salvacion']['bono'] }}</td></tr>
            @endforeach
        </table>
        <div class="muertes" style="margin-top:6px">Contra muerte · éxitos @for($i = 1; $i <= 3; $i++)<span class="f-muerte {{ $i <= ($est->exitos_muerte ?? 0) ? 'lleno' : '' }}"></span>@endfor &nbsp; fallos @for($i = 1; $i <= 3; $i++)<span class="f-muerte {{ $i <= ($est->fallos_muerte ?? 0) ? 'lleno' : '' }}"></span>@endfor</div>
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
        <div class="comp" style="margin-top:6px"><b>Percepción pasiva</b> {{ $f['percepcionPasiva'] }} &nbsp; <b>Tamaño</b> {{ $f['tamano'] }}</div>
    </div>
</td>
<td>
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

</div>
</body>
</html>
