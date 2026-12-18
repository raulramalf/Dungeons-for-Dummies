{{-- Explicación de cada rasgo (clase, subclase y especie), al final de la ficha --}}
@php
    $conTexto = $f['rasgosClase']->concat($f['rasgosEspecie'])->filter(fn ($r) => $r['descripcion'] !== '')->groupBy('origen');
@endphp
@if($conTexto->isNotEmpty())
<div class="f-caja f-libre">
    <div class="f-titulo">Descripción de rasgos</div>
    @foreach($conTexto as $origen => $rasgos)
        <div class="f-grupo">{{ $origen }}</div>
        @foreach($rasgos as $r)
            <div class="f-item">
                <div class="f-item-t">{{ $r['nombre'] }}@if($r['nivel'] && $r['nivel'] > 1)<span class="f-item-m">Nivel {{ $r['nivel'] }}</span>@endif</div>
                <div class="f-item-x">{!! \App\Support\HtmlSeguro::limpiar($r['descripcion']) !!}</div>
            </div>
        @endforeach
    @endforeach
</div>
@endif
