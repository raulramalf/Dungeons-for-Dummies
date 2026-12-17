{{-- Guirnalda de luces decorativa (solo en temporada). Cable colgando con bombillas que brillan por turnos. --}}
@if (\App\Support\Navidad::activa())
    @php($bombillas = $attributes->get('bombillas', 9))
    <div {{ $attributes->except('bombillas')->merge(['class' => 'guirnalda']) }} aria-hidden="true">
        <svg viewBox="0 0 {{ $bombillas * 40 }} 34" preserveAspectRatio="none" focusable="false">
            <path class="guirnalda-cable"
                d="M0 4 @for ($i = 0; $i < $bombillas; $i++) Q {{ $i * 40 + 20 }} 20 {{ ($i + 1) * 40 }} 4 @endfor" />
        </svg>
        <ul class="guirnalda-luces" style="--n: {{ $bombillas }}">
            @for ($i = 0; $i < $bombillas; $i++)
                <li class="bombilla bombilla--{{ ['roja', 'verde', 'dorada', 'azul'][$i % 4] }}" style="--i: {{ $i }}"></li>
            @endfor
        </ul>
    </div>
@endif
