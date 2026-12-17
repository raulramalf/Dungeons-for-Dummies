{{-- Dado de la tragaperras ($dado: d4…d20). Silueta propia de cada dado con su color. --}}
@php
    $formas = [
        'd4' => '<polygon points="50,10 92,84 8,84" /><path d="M50 10 50 84M50 10 8 84" class="arista" />',
        'd6' => '<rect x="14" y="14" width="72" height="72" rx="10" /><circle cx="34" cy="34" r="6" class="punto" /><circle cx="66" cy="66" r="6" class="punto" /><circle cx="50" cy="50" r="6" class="punto" />',
        'd8' => '<polygon points="50,6 90,50 50,94 10,50" /><path d="M10 50h80M50 6 30 50l20 44 20-44z" class="arista" />',
        'd10' => '<polygon points="50,6 90,42 50,94 10,42" /><path d="M10 42 50 58 90 42M50 58v36M50 6 34 50M50 6 66 50" class="arista" />',
        'd12' => '<polygon points="50,6 92,36 76,88 24,88 8,36" /><polygon points="50,28 70,42 62,66 38,66 30,42" class="cara" />',
        'd20' => '<polygon points="50,4 90,27 90,73 50,96 10,73 10,27" /><polygon points="50,24 74,66 26,66" class="cara" /><path d="M50 4 50 24M90 27 74 66M10 27 26 66M50 96 26 66M50 96 74 66M10 73 26 66M90 73 74 66M10 27 50 24 90 27" class="arista" />',
    ];
@endphp
<svg class="dado dado--{{ $dado }}" viewBox="0 0 100 100" aria-hidden="true" focusable="false">
    <g class="cuerpo">{!! $formas[$dado] !!}</g>
    <text x="50" y="{{ $dado === 'd4' ? 70 : 57 }}" text-anchor="middle" class="etiqueta">{{ $dado }}</text>
</svg>
