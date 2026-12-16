{{-- Fila de un enemigo en la campaña (vista del DM). Parámetros: $enemigo, $campana --}}
<article class="cd-item">
    <div class="cd-item-cuerpo cd-item-cuerpo--fila">
        @if ($enemigo->imagen)
            <img class="cd-miniatura" src="{{ Storage::disk('public')->url($enemigo->imagen) }}" alt="{{ $enemigo->nombre }}" width="48" height="48" loading="lazy" data-lightbox>
        @else
            <span class="cd-miniatura cd-miniatura--vacia">@include('partials.icon', ['name' => 'skull'])</span>
        @endif
        <div>
            <p class="cd-nombre">
                @if ($enemigo->es_boss)<span class="cd-boss">Boss</span>@endif
                {{ $enemigo->nombre }}
            </p>
            <p class="cd-meta">{{ $enemigo->tipo }} · CR {{ $enemigo->cr_texto }}</p>
            @if ($enemigo->pivot->visible_jugadores)
                <span class="cd-visibilidad cd-visibilidad--si">@include('partials.icon', ['name' => 'eye', 'class' => 'icon-sm']) Visible para jugadores</span>
            @else
                <span class="cd-visibilidad">@include('partials.icon', ['name' => 'lock', 'class' => 'icon-sm']) Solo DM</span>
            @endif
            @if ($campana->carpetas->isNotEmpty())
                <form class="cd-mover" data-solo-editar method="POST" action="{{ route('campana.enemigos.mover', [$campana->id, $enemigo->id]) }}">
                    @csrf @method('PATCH')
                    <select name="carpeta_campana_id" class="control" data-autosubmit aria-label="Carpeta de {{ $enemigo->nombre }}">
                        <option value="">Sin carpeta</option>
                        @foreach ($campana->carpetas as $c)
                            <option value="{{ $c->id }}" @selected($enemigo->pivot->carpeta_campana_id == $c->id)>{{ $c->nombre }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>
    </div>
    <form class="cd-item-acciones" data-solo-editar method="POST" action="/campanyas/{{ $campana->id }}/enemigos/{{ $enemigo->id }}" data-confirm="¿Quitar a {{ $enemigo->nombre }} de la campaña?">
        @csrf @method('DELETE')
        <button type="submit" class="btn-icono btn-icono-peligro" aria-label="Quitar a {{ $enemigo->nombre }}" title="Quitar">@include('partials.icon', ['name' => 'x'])</button>
    </form>
</article>
