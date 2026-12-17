@php($valor = config('legal.'.$clave))
@if ($valor){{ $valor }}@else<span class="legal-pendiente">[COMPLETAR: {{ $etiqueta }}]</span>@endif
