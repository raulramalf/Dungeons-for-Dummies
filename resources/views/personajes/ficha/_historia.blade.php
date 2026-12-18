@php $apar = $f['apariencia']; @endphp
<div class="f-caja f-libre">
    <div class="f-titulo">Historia y personalidad</div>
    @if($personaje->historia || $personaje->rasgos_personalidad || $personaje->ideales || $personaje->vinculos || $personaje->defectos || $personaje->alineamiento)
        @if($personaje->alineamiento)<div class="f-nota"><b>Alineamiento.</b> {{ $personaje->alineamiento }}</div>@endif
        @if($personaje->historia)<div class="f-nota" style="white-space:pre-line">{{ $personaje->historia }}</div>@endif
        @if($personaje->rasgos_personalidad)<div class="f-nota"><b>Rasgos.</b> {{ $personaje->rasgos_personalidad }}</div>@endif
        @if($personaje->ideales)<div class="f-nota"><b>Ideales.</b> {{ $personaje->ideales }}</div>@endif
        @if($personaje->vinculos)<div class="f-nota"><b>Vínculos.</b> {{ $personaje->vinculos }}</div>@endif
        @if($personaje->defectos)<div class="f-nota"><b>Defectos.</b> {{ $personaje->defectos }}</div>@endif
    @else
        <div class="f-vacio"><div></div><div></div><div></div></div>
    @endif
    @if(count($apar) > 0)
        <div class="f-nota f-apar">@foreach($apar as $l => $v)<span><b>{{ $l }}</b> {{ $v }}</span>@endforeach</div>
    @endif
    <div class="f-nota"><b>Idiomas.</b> {{ $f['idiomas'] ?: '—' }}</div>
</div>
