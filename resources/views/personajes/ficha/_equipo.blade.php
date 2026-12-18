@php $est = $f['est']; @endphp
<div class="f-caja">
    <div class="f-titulo">Equipo</div>
    @if($personaje->equipo && $personaje->equipo->count() > 0)
        <table class="f-tabla">
            <tr><th>Objeto</th><th style="width:16%">Tipo</th><th style="width:8%">Cant.</th><th style="width:12%">Peso</th><th style="width:12%">Valor</th></tr>
            @foreach($personaje->equipo as $item)
                <tr>
                    <td><b>{{ $item->nombre }}</b>{{ $item->equipado ? ' · equipado' : '' }}{{ $item->magico ? ' · mágico' : '' }}</td>
                    <td>{{ $item->tipo }}</td><td>{{ $item->cantidad ?? 1 }}</td>
                    <td>{{ $item->peso ? $item->peso.' lb' : '—' }}</td><td>{{ $item->valor_po ? $item->valor_po.' PO' : '—' }}</td>
                </tr>
            @endforeach
        </table>
    @else
        <div class="f-vacio"><div></div><div></div></div>
    @endif
    @if($est)
        <table class="f-monedas"><tr>
            @foreach(['PC' => 'cobre', 'PP' => 'plata', 'PE' => 'electrum', 'PO' => 'oro', 'PPT' => 'platino'] as $sigla => $m)
                <td><span class="f-mon-l">{{ $sigla }}</span><span class="f-mon-v">{{ $est->{'monedas_'.$m} ?? 0 }}</span></td>
            @endforeach
        </tr></table>
    @endif
</div>
