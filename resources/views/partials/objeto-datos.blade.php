{{-- Ficha de un arma u objeto. Parámetro: $objeto --}}
<div class="hb-detalle">
    @if ($objeto->imagen && empty($sinImagen))
        <img class="hb-imagen" src="{{ Storage::disk('public')->url($objeto->imagen) }}" alt="" loading="lazy">
    @endif
    <dl class="hb-datos">
        @foreach ($objeto->datos() as $etiqueta => $valor)
            <div><dt>{{ $etiqueta }}</dt><dd>{{ $valor }}</dd></div>
        @endforeach
        @if ($objeto->magico)<div><dt>Magia</dt><dd>Mágico</dd></div>@endif
    </dl>
    @if ($objeto->descripcion)
        <p class="hb-descripcion">{{ $objeto->descripcion }}</p>
    @endif
</div>
