{{-- Tarjeta de un enemigo visible para los jugadores. Parámetro: $enemigo --}}
<li class="tarjeta cd-amenaza">
    @if ($enemigo->imagen)
        <img src="{{ Storage::disk('public')->url($enemigo->imagen) }}" alt="{{ $enemigo->nombre }}" width="300" height="115" loading="lazy" data-lightbox>
    @else
        <span class="cd-amenaza-vacia">@include('partials.icon', ['name' => 'skull', 'class' => 'icon-lg'])</span>
    @endif
    <div class="cd-amenaza-cuerpo">
        <p class="cd-nombre">@if ($enemigo->es_boss)<span class="cd-boss">Boss</span>@endif {{ $enemigo->nombre }}</p>
        <p class="cd-texto-suave">{{ $enemigo->tipo }} · CR {{ $enemigo->cr_texto }}</p>
    </div>
</li>
