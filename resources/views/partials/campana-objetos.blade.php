{{-- Armas y objetos de la campaña. El máster gestiona; los jugadores ven los que estén a la vista. --}}
@php
    $soyMiembro = $esDM || $campana->usuarios->contains('id', auth()->id());
    $objetos = $soyMiembro ? $campana->objetos->when(! $esDM, fn ($c) => $c->filter(fn ($o) => $o->pivot->visible_jugadores)) : collect();
    $libres = $esDM ? \App\Models\Objeto::where('usuario_id', auth()->id())->whereNotIn('id', $campana->objetos->pluck('id'))->orderBy('nombre')->get() : collect();
@endphp
@if ($esDM || $objetos->isNotEmpty())
    <section class="cd-seccion" aria-labelledby="t-objetos">
        <h2 class="seccion-titulo" id="t-objetos">@include('partials.icon', ['name' => 'sword']) Armas y objetos ({{ $objetos->count() }})</h2>

        @foreach ($objetos as $objeto)
            <details class="cd-carpeta">
                <summary>
                    <span class="cd-carpeta-nombre">{{ $objeto->nombre }}</span>
                    <span class="cd-carpeta-n">{{ \App\Models\Objeto::RAREZAS[$objeto->rareza] }}</span>
                    @if ($esDM)
                        <span @class(['cd-visibilidad', 'cd-visibilidad--si' => $objeto->pivot->visible_jugadores])>@include('partials.icon', ['name' => $objeto->pivot->visible_jugadores ? 'eye' : 'lock', 'class' => 'icon-sm']) {{ $objeto->pivot->visible_jugadores ? 'Visible' : 'Solo DM' }}</span>
                    @endif
                </summary>
                <div class="cd-carpeta-cuerpo">
                    @include('partials.objeto-datos')
                    @if ($esDM)
                        <div class="cd-objeto-gestion" data-solo-editar>
                            @if ($campana->personajes->isNotEmpty())
                                <form method="POST" action="{{ route('campana.objetos.entregar', [$campana->id, $objeto->id]) }}">
                                    @csrf
                                    <select name="personaje_id" class="control" aria-label="Personaje que recibe {{ $objeto->nombre }}">
                                        @foreach ($campana->personajes as $pj)<option value="{{ $pj->id }}">{{ $pj->nombre }}</option>@endforeach
                                    </select>
                                    <button type="submit" class="btn btn-secundario btn-sm">Entregar</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('campana.objetos.visibilidad', [$campana->id, $objeto->id]) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="btn btn-secundario btn-sm">{{ $objeto->pivot->visible_jugadores ? 'Ocultar a jugadores' : 'Mostrar a jugadores' }}</button>
                            </form>
                            <form method="POST" action="{{ route('campana.objetos.quitar', [$campana->id, $objeto->id]) }}" data-confirm="¿Quitar «{{ $objeto->nombre }}» de la campaña?">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-icono btn-icono-peligro" aria-label="Quitar {{ $objeto->nombre }}">@include('partials.icon', ['name' => 'trash'])</button>
                            </form>
                        </div>
                    @endif
                </div>
            </details>
        @endforeach

        @if ($esDM)
            @if ($libres->isNotEmpty())
                <form class="cd-form-enemigo" data-solo-editar method="POST" action="{{ route('campana.objetos.anadir', $campana->id) }}">
                    @csrf
                    <select name="objeto_id" class="control" aria-label="Objeto que añadir">
                        @foreach ($libres as $o)<option value="{{ $o->id }}">{{ $o->nombre }}</option>@endforeach
                    </select>
                    <button type="submit" class="btn btn-primario btn-sm">Añadir</button>
                </form>
            @endif
            <a class="btn btn-secundario btn-sm cd-anadir" data-solo-editar href="{{ route('objetos.create') }}">Crear objeto nuevo</a>
        @endif
    </section>
@endif
