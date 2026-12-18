{{-- Rasgos de clase/subclase y de especie: solo los nombres (la explicación va al final de la ficha) --}}
@php $clase = $f['rasgosClase']; $especie = $f['rasgosEspecie']; @endphp
<div class="f-caja">
    <div class="f-titulo">{{ $titulo ?? 'Rasgos de clase' }}</div>
    @if($clase->isNotEmpty())
        <div class="f-chips">
            @foreach($clase as $r)<span class="f-chip">{{ $r['nombre'] }}@if($r['nivel'] && $r['nivel'] > 1) <i>nv. {{ $r['nivel'] }}</i>@endif</span> @endforeach
        </div>
    @else
        <div class="f-vacio"><div></div><div></div></div>
    @endif
</div>
@if(empty($sinEspecie))
<div class="f-caja">
    <div class="f-titulo">Rasgos de especie</div>
    @if($especie->isNotEmpty())
        <div class="f-chips">
            @foreach($especie as $r)<span class="f-chip">{{ $r['nombre'] }}</span> @endforeach
        </div>
    @else
        <div class="f-vacio"><div></div></div>
    @endif
</div>
@endif
