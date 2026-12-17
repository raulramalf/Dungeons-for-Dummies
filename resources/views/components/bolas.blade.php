{{-- Bolas de Navidad colgando de la guirnalda (decorativas, solo en temporada) --}}
@if (\App\Support\Navidad::activa())
    <div {{ $attributes->merge(['class' => 'bolas']) }} aria-hidden="true">
        @foreach ([['46%', 'roja', 22], ['58%', 'dorada', 14], ['70%', 'verde', 26], ['82%', 'azul', 16], ['94%', 'roja', 24]] as $i => [$x, $color, $largo])
            <span class="bola bola--{{ $color }}" style="--x: {{ $x }}; --largo: {{ $largo }}px; --i: {{ $i }}"></span>
        @endforeach
    </div>
@endif
