{{-- Guirnalda de luces decorativa (solo en temporada).
     El cable cuelga de ganchos clavados en el borde superior y cada bombilla se balancea.
     Lo que se pase dentro (p. ej. bolas) cuelga del penúltimo gancho. --}}
@if (\App\Support\Navidad::activa())
    @php($bombillas = (int) $attributes->get('bombillas', 9))
    <div {{ $attributes->except('bombillas')->merge(['class' => 'guirnalda']) }} style="--n: {{ $bombillas }}" aria-hidden="true">
        <svg viewBox="0 0 {{ $bombillas * 40 }} 34" preserveAspectRatio="none" focusable="false">
            <path class="guirnalda-cable"
                d="M0 1 @for ($i = 0; $i < $bombillas; $i++) Q {{ $i * 40 + 20 }} 24 {{ ($i + 1) * 40 }} 1 @endfor" />
        </svg>
        <ul class="guirnalda-luces">
            @for ($i = 0; $i <= $bombillas; $i++)
                <li class="gancho" style="--i: {{ $i }}"></li>
            @endfor
            @for ($i = 0; $i < $bombillas; $i++)
                <li class="bombilla bombilla--{{ ['roja', 'verde', 'dorada', 'azul'][$i % 4] }}" style="--i: {{ $i }}"></li>
            @endfor
        </ul>
        @if (trim($slot))
            <div class="guirnalda-colgante">{{ $slot }}</div>
        @endif
    </div>
@endif
