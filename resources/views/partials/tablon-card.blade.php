{{-- Una publicación del Tablón. Parámetro: $p --}}
@php
    $x = $p->publicable;
    $tipo = $p->tipo;
    $imagen = match (true) {
        $tipo === 'enemigo' && (bool) $x->imagen => Storage::disk('public')->url($x->imagen),
        ($tipo === 'raza' || $tipo === 'objeto') && (bool) $x->imagen => Storage::disk('public')->url($x->imagen),
        $tipo === 'personaje' && (bool) $x->avatar => $x->avatar_url,
        default => null,
    };
    $icono = ['raza' => 'user', 'clase' => 'wand', 'subclase' => 'wand', 'conjuro' => 'book', 'objeto' => 'sword', 'enemigo' => 'skull', 'personaje' => 'user'][$tipo];
    $resumen = match ($tipo) {
        'raza' => $x->{'tamaño'} ?: 'Borrador',
        'clase' => $x->dado_golpe ? 'Dado de golpe '.$x->dado_golpe : 'Borrador',
        'subclase' => 'De '.($x->clase->nombre ?? 'una clase').' · nivel '.$x->nivel_disponible,
        'conjuro' => ($x->nivel ? 'Nivel '.$x->nivel : 'Truco').($x->escuela ? ' · '.$x->escuela : ''),
        'objeto' => \App\Models\Objeto::TIPOS[$x->tipo].' · '.\App\Models\Objeto::RAREZAS[$x->rareza],
        'enemigo' => 'CR '.$x->cr_texto.' · '.$x->tipo,
        'personaje' => ($x->raza->nombre ?? 'Especie').' · '.($x->clase->nombre ?? 'Clase').' · nivel '.$x->nivel,
    };
    $mia = $p->usuario_id === auth()->id();
    // Editar desde la ventana (los enemigos se editan en el bestiario)
    $admin = auth()->user()->esAdmin();
    $hb = in_array($tipo, ['raza', 'clase', 'subclase', 'conjuro']);
    $editar = $mia || ($admin && $hb && $x->estado === 'global') ? match (true) {
        $hb && ($x->estado !== 'global' || $admin) => route('homebrew.edit', [$tipo, $x->id]),
        $tipo === 'objeto' => route('objetos.edit', $x->id),
        $tipo === 'personaje' => route('personajes.edit', $x),
        default => null,
    } : null;
@endphp
@if (in_array($tipo, ['clase', 'subclase', 'conjuro']))
    {{-- No tienen ilustración: salen como una publicación escrita --}}
    <li class="tb-post tarjeta">
        <button type="button" class="tb-abrir" data-modal-abrir="tb-{{ $p->id }}" aria-label="Ver {{ $x->nombre }}" aria-haspopup="dialog"></button>
        <x-gorro><img class="tb-avatar" src="{{ $p->usuario->avatar_url }}" alt="Foto de {{ $p->usuario->nombre }}" title="Ver foto" width="46" height="46" loading="lazy" data-lightbox></x-gorro>
        <div class="tb-post-cuerpo">
            <p class="tb-post-autor"><strong>{{ $p->usuario->nombre }}</strong> · {{ $p->created_at->diffForHumans() }} · <span class="tb-post-tipo">{{ \App\Models\Publicacion::TIPOS[$tipo][1] }}</span></p>
            <h2 class="tb-post-nombre">{{ $x->nombre }}</h2>
            @if ($x->descripcion)<p class="tb-post-texto">{{ \App\Support\HtmlSeguro::texto($x->descripcion, 400) }}</p>@endif
            <ul class="tb-chips" role="list">
                @if ($tipo === 'subclase')
                    <li>De {{ $x->clase->nombre ?? 'una clase' }}</li>
                    <li>Se elige en el nivel {{ $x->nivel_disponible }}</li>
                @elseif ($tipo === 'conjuro')
                    <li>{{ $x->nivel ? 'Nivel '.$x->nivel : 'Truco' }}</li>
                    @foreach (array_filter([$x->escuela, $x->tiempo_lanzamiento, $x->alcance, $x->duracion]) as $dato)<li>{{ $dato }}</li>@endforeach
                @endif
                @if ($x->dado_golpe)<li>Dado de golpe {{ $x->dado_golpe }}</li>@endif
                @if (! empty($x->tiradas_salvacion))<li>Salvaciones: {{ implode(', ', $x->tiradas_salvacion) }}</li>@endif
                @if ($x->habilidad_principal)<li>{{ $x->habilidad_principal }}</li>@endif
                @php $propias = $tipo === 'clase' ? $x->subclases->whereNull('estado')->count() : 0; @endphp
                @if ($propias)<li>{{ $propias }} {{ $propias === 1 ? 'subclase' : 'subclases' }}</li>@endif
            </ul>
            @if (! empty($x->rasgos))
                <ul class="tb-post-rasgos" role="list">
                    @foreach (array_slice($x->rasgos, 0, 3) as $r)
                        <li>@if (is_array($r))Nivel {{ $r['nivel'] ?? 1 }} · {{ $r['nombre'] ?? '' }}@else{{ $r }}@endif</li>
                    @endforeach
                    @if (count($x->rasgos) > 3)<li>y {{ count($x->rasgos) - 3 }} más…</li>@endif
                </ul>
            @endif
            <div class="tb-fila">@include('partials.tablon-like')</div>
        </div>
@else
    <li class="tb-card tb-card--{{ $tipo }}">
    <button type="button" class="tb-abrir" data-modal-abrir="tb-{{ $p->id }}" aria-label="Ver {{ $x->nombre }}" aria-haspopup="dialog"></button>

    @if ($imagen)
        <img class="tb-img" src="{{ $imagen }}" alt="" loading="lazy" decoding="async" @if ($tipo === 'enemigo') style="{{ $x->estilo_imagen }}" @endif>
    @else
        @include('partials.icon', ['name' => $icono, 'class' => 'tb-icono'])
    @endif
    <span class="tb-tipo">{{ \App\Models\Publicacion::TIPOS[$tipo][1] }}</span>

    <div class="tb-pie">
        <h2 class="tb-nombre">{{ $x->nombre }}</h2>
        <p class="tb-resumen">{{ $resumen }}</p>
        <div class="tb-fila">
            <p class="tb-autor tb-autor--foto"><x-gorro><img class="tb-autor-foto" src="{{ $p->usuario->avatar_url }}" alt="Foto de {{ $p->usuario->nombre }}" title="Ver foto" width="28" height="28" loading="lazy" data-lightbox></x-gorro> {{ $p->usuario->nombre }}</p>
            @include('partials.tablon-like')
        </div>
    </div>

@endif

    <dialog class="modal modal--ancho tb-modal" id="tb-{{ $p->id }}" aria-labelledby="tb-t-{{ $p->id }}">
        <div class="modal-form">
            <header class="modal-cab">
                <h2 id="tb-t-{{ $p->id }}">{{ $x->nombre }}</h2>
                <button type="button" class="btn-icono" data-modal-cerrar aria-label="Cerrar">@include('partials.icon', ['name' => 'x'])</button>
            </header>
            <div class="modal-cuerpo">
                <div class="tb-ficha {{ $imagen ? 'tb-ficha--imagen' : '' }}">
                    @if ($imagen)
                        <img class="tb-retrato" src="{{ $imagen }}" alt="" loading="lazy" decoding="async">
                    @endif
                    <div>
                        <p class="tb-resumen">{{ \App\Models\Publicacion::TIPOS[$tipo][1] }} · {{ $resumen }}</p>
                        <p class="tb-autor tb-autor--foto"><x-gorro><img class="tb-autor-foto" src="{{ $p->usuario->avatar_url }}" alt="Foto de {{ $p->usuario->nombre }}" title="Ver foto" width="28" height="28" loading="lazy" data-lightbox></x-gorro> Publicado por {{ $p->usuario->nombre }} · {{ $p->created_at->diffForHumans() }}</p>
            @if ($hb)
                @include('homebrew._detalle', ['tipo' => $tipo, 'x' => $x, 'sinImagen' => true])
            @elseif ($tipo === 'objeto')
                @include('partials.objeto-datos', ['objeto' => $x, 'sinImagen' => true])
            @elseif ($tipo === 'enemigo')
                <div class="hb-detalle">
                    <dl class="hb-datos">
                        <div><dt>PG</dt><dd>{{ $x->puntos_de_golpe }}</dd></div>
                        <div><dt>CA</dt><dd>{{ $x->clase_de_armadura }}</dd></div>
                        <div><dt>Velocidad</dt><dd>{{ $x->velocidad }}</dd></div>
                        @foreach (['FUE' => $x->fuerza, 'DES' => $x->destreza, 'CON' => $x->constitucion, 'INT' => $x->inteligencia, 'SAB' => $x->sabiduria, 'CAR' => $x->carisma] as $sigla => $valor)
                            <div><dt>{{ $sigla }}</dt><dd>{{ $valor }}</dd></div>
                        @endforeach
                    </dl>
                    @foreach (['Descripción' => $x->descripcion, 'Rasgos' => $x->rasgos_especiales, 'Acciones' => $x->acciones, 'Acciones adicionales' => $x->acciones_adicionales, 'Reacciones' => $x->reacciones, 'Acciones legendarias' => $x->acciones_legendarias] as $titulo => $valor)
                        @if (is_string($valor) && filled($valor))
                            <h3 class="hb-titulo">{{ $titulo }}</h3>
                            <p class="hb-descripcion">{{ $valor }}</p>
                        @endif
                    @endforeach
                </div>
            @else
                <div class="hb-detalle">
                    @if ($x->estadisticas)
                        <dl class="hb-datos">
                            <div><dt>PG</dt><dd>{{ $x->estadisticas->pg_maximos }}</dd></div>
                            <div><dt>CA</dt><dd>{{ $x->estadisticas->clase_de_armadura }}</dd></div>
                            @foreach (['FUE' => 'fuerza', 'DES' => 'destreza', 'CON' => 'constitucion', 'INT' => 'inteligencia', 'SAB' => 'sabiduria', 'CAR' => 'carisma'] as $sigla => $campo)
                                <div><dt>{{ $sigla }}</dt><dd>{{ $x->estadisticas->$campo }}</dd></div>
                            @endforeach
                        </dl>
                    @endif
                    @if ($x->subclase)<p>Subclase: {{ $x->subclase->nombre }}</p>@endif
                    @if ($x->historia)<p class="hb-descripcion">{{ $x->historia }}</p>@endif
                </div>
            @endif
                    </div>
                </div>
            </div>
            <footer class="modal-pie">
                <div class="tb-izq">@include('partials.tablon-like')</div>
                @if ($editar)
                    <a class="btn btn-secundario" href="{{ $editar }}">Editar</a>
                @endif
                @if ($mia || auth()->user()->esAdmin())
                    <form method="POST" action="{{ route('tablon.destroy', $p) }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-secundario">Quitar del Tablón</button>
                    </form>
                @endif
                @unless ($mia)
                    <form method="POST" action="{{ route('tablon.guardar', $p) }}">
                        @csrf
                        <button type="submit" class="btn btn-primario">Guardar para mí</button>
                    </form>
                @endunless
            </footer>
        </div>
    </dialog>
</li>
