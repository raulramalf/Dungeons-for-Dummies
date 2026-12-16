{{-- Una publicación del Tablón. Parámetro: $p --}}
@php
    $x = $p->publicable;
    $tipo = $p->tipo;
    $imagen = match (true) {
        $tipo === 'enemigo' && (bool) $x->imagen => Storage::disk('public')->url($x->imagen),
        $tipo === 'personaje' && (bool) $x->avatar => $x->avatar_url,
        default => null,
    };
    $icono = ['raza' => 'user', 'clase' => 'wand', 'objeto' => 'sword', 'enemigo' => 'skull', 'personaje' => 'user'][$tipo];
    $resumen = match ($tipo) {
        'raza' => $x->{'tamaño'} ?: 'Borrador',
        'clase' => $x->dado_golpe ? 'Dado de golpe '.$x->dado_golpe : 'Borrador',
        'objeto' => \App\Models\Objeto::TIPOS[$x->tipo].' · '.\App\Models\Objeto::RAREZAS[$x->rareza],
        'enemigo' => 'CR '.$x->cr_texto.' · '.$x->tipo,
        'personaje' => ($x->raza->nombre ?? 'Especie').' · '.($x->clase->nombre ?? 'Clase').' · nivel '.$x->nivel,
    };
    $mia = $p->usuario_id === auth()->id();
@endphp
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
            <p class="tb-autor">de {{ $p->usuario->nombre }}</p>
            @include('partials.tablon-like')
        </div>
    </div>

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
                        <p class="tb-autor">Publicado por {{ $p->usuario->nombre }} · {{ $p->created_at->diffForHumans() }}</p>
            @if ($tipo === 'raza' || $tipo === 'clase')
                @include('homebrew._detalle', ['tipo' => $tipo, 'x' => $x])
            @elseif ($tipo === 'objeto')
                @include('partials.objeto-datos', ['objeto' => $x])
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
