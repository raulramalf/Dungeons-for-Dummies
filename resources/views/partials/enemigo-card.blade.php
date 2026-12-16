{{-- Tarjeta de un enemigo del bestiario. Parámetro: $enemigo --}}
<li class="en-card" draggable="true" data-id="{{ $enemigo->id }}" data-cr="{{ $enemigo->clase_de_desafio }}" data-boss="{{ $enemigo->es_boss ? '1' : '0' }}" data-nombre="{{ $enemigo->nombre }}">
    <button type="button" class="en-abrir" data-enemigo="{{ $enemigo->id }}" aria-label="Ver y editar a {{ $enemigo->nombre }}"></button>

    <div class="en-media">
        @if ($enemigo->imagen)
            {{-- La primera copia rellena el fondo; la segunda muestra la imagen entera, sin recortar --}}
            @php $url = Storage::disk('public')->url($enemigo->imagen); @endphp
            <img class="en-media-fondo" src="{{ $url }}" alt="" draggable="false" loading="lazy" decoding="async">
            <img src="{{ $url }}" alt="" draggable="false" loading="lazy" decoding="async" width="400" height="260">
        @else
            @include('partials.icon', ['name' => 'skull', 'class' => 'en-media-icono'])
        @endif

        @if ($enemigo->es_boss)
            <span class="en-boss">Boss</span>
        @endif
        <span class="en-cr en-cr--{{ $enemigo->cr_nivel }}">CR {{ $enemigo->cr_texto }}</span>

        <div class="en-titulo">
            <h3>{{ $enemigo->nombre }}</h3>
            <p>{{ $enemigo->tipo }} · {{ $enemigo->tamaño }}</p>
        </div>
    </div>

    <div class="en-cuerpo">
        <dl class="en-stats">
            <div>
                <dt>PG</dt>
                <dd>
                    {{ Str::before($enemigo->puntos_de_golpe, ' (') }}
                    @if (str_contains($enemigo->puntos_de_golpe, '('))<small>({{ Str::between($enemigo->puntos_de_golpe, '(', ')') }})</small>@endif
                </dd>
            </div>
            <div><dt>CA</dt><dd>{{ $enemigo->clase_de_armadura }}</dd></div>
            <div><dt>Iniciativa</dt><dd>{{ $enemigo->iniciativa }}</dd></div>
        </dl>
        <div class="en-acciones">
        <button type="button" class="btn-icono" data-mover="{{ $enemigo->id }}" aria-label="Mover a {{ $enemigo->nombre }} a otra carpeta" title="Mover a carpeta">
            @include('partials.icon', ['name' => 'folder'])
        </button>
        <form method="POST" action="/enemigos/{{ $enemigo->id }}/duplicar">
            @csrf
            <button type="submit" class="btn-icono" aria-label="Duplicar a {{ $enemigo->nombre }}" title="Duplicar">
                @include('partials.icon', ['name' => 'copy'])
            </button>
        </form>
        <form method="POST" action="/enemigos/{{ $enemigo->id }}"
              data-confirm="¿Eliminar a {{ $enemigo->nombre }}? Esta acción no se puede deshacer.">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn-icono btn-icono-peligro" aria-label="Eliminar a {{ $enemigo->nombre }}" title="Eliminar">
                @include('partials.icon', ['name' => 'trash'])
            </button>
        </form>
        </div>
    </div>
</li>
