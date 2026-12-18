@if($personaje->dotes->isNotEmpty())
<div class="f-caja f-libre">
    <div class="f-titulo">Dotes</div>
    @foreach($personaje->dotes as $dote)
        <div class="f-item">
            <div class="f-item-t">{{ $dote->nombre }}<span class="f-item-m">{{ $dote->categoria ?? '' }}{{ $dote->repetible ? ' · Repetible' : '' }}</span></div>
            @if($dote->prerequisitos && count($dote->prerequisitos) > 0)<div class="f-item-x"><b>Prerrequisitos.</b> {{ implode(', ', $dote->prerequisitos) }}</div>@endif
            @if($dote->descripcion)<div class="f-item-x">{!! \App\Support\HtmlSeguro::limpiar($dote->descripcion) !!}</div>@endif
            @if($dote->beneficios && count($dote->beneficios) > 0)
                <div class="f-item-x">@foreach($dote->beneficios as $b)• {{ is_array($b) ? ($b['texto'] ?? $b['nombre'] ?? implode(': ', $b)) : $b }}<br>@endforeach</div>
            @endif
        </div>
    @endforeach
</div>
@endif
