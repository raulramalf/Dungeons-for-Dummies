@props(['img', 'ancho', 'alto'])
{{-- Adorno navideño en PNG con brillo animado (decorativo, solo en temporada). --}}
<span {{ $attributes->merge(['class' => 'adorno']) }} style="--adorno-img: url('{{ asset('images/navidad/'.$img) }}')" aria-hidden="true">
    <img src="{{ asset('images/navidad/'.$img) }}" alt="" width="{{ $ancho }}" height="{{ $alto }}" loading="lazy" decoding="async">
</span>
