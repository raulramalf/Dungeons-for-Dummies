@php $trucos = $f['trucos']; @endphp
<div class="f-caja f-libre">
    <div class="f-titulo">Trucos y conjuros preparados</div>
    @if($trucos->isNotEmpty())
        <table class="f-tabla">
            <tr><th style="width:9%">Nivel</th><th>Nombre</th><th>Lanzamiento</th><th>Alcance</th><th>Escuela</th><th>Componentes</th></tr>
            @foreach($trucos as $t)
                @php $c = $t->conjuro; @endphp
                <tr>
                    <td>{{ $c ? ($c->nivel == 0 ? 'Truco' : $c->nivel) : 'Truco' }}</td>
                    <td><b>{{ $c->nombre ?? $t->nombre }}</b></td>
                    <td>{{ $c->tiempo_lanzamiento ?? '—' }}</td>
                    <td>{{ $c->alcance ?? '—' }}</td>
                    <td>{{ $c->escuela ?? '—' }}</td>
                    <td>{{ collect($c->componentes ?? [])->implode(', ') ?: '—' }}{{ ($c->concentracion ?? false) ? ' · Conc.' : '' }}{{ ($c->ritual ?? false) ? ' · Ritual' : '' }}</td>
                </tr>
            @endforeach
        </table>
        @foreach($trucos as $t)
            @php $c = $t->conjuro; @endphp
            @if($c && $c->descripcion)
                <div class="f-item">
                    <div class="f-item-t">{{ $c->nombre }}<span class="f-item-m">{{ $c->nivel == 0 ? 'Truco' : 'Nivel '.$c->nivel }} · {{ $c->escuela }}{{ ($c->duracion ?? null) ? ' · '.$c->duracion : '' }}</span></div>
                    <div class="f-item-x">{!! \App\Support\HtmlSeguro::limpiar($c->descripcion) !!}</div>
                    @if($c->a_niveles_superiores)<div class="f-item-x"><b>A niveles superiores.</b> {{ $c->a_niveles_superiores }}</div>@endif
                </div>
            @endif
        @endforeach
    @else
        <div class="f-vacio"><div></div><div></div><div></div></div>
    @endif
</div>
