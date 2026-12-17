{{-- Elegir un marco de la colección. Parámetros: $accion (URL), $tipo (perfil|personaje), $marcos, $actual, $titulo, $ayuda --}}
@if ($marcos)
    <section class="tarjeta" aria-labelledby="titulo-marcos-{{ $tipo }}">
        <h2 class="seccion-titulo" id="titulo-marcos-{{ $tipo }}">{{ $titulo }}</h2>
        <form method="POST" action="{{ $accion }}">
            @csrf
            <fieldset>
                <legend class="sr-only">{{ $titulo }}</legend>
                <p class="tema-ayuda">{{ $ayuda }}</p>
                <div class="marcos-selector">
                    <label class="marcos-opcion marcos-opcion--{{ $tipo }}">
                        <input type="radio" name="marco" value="" @checked(! $actual)>
                        <span class="marcos-ninguno" aria-hidden="true">∅</span>
                        <span>Sin marco</span>
                    </label>
                    @foreach ($marcos as $m)
                        <label class="marcos-opcion marcos-opcion--{{ $tipo }} rareza--{{ $m['rareza'] }}">
                            <input type="radio" name="marco" value="{{ $m['id'] }}" @checked($actual === $m['id'])>
                            <img src="{{ asset($m['archivo']) }}" alt="" loading="lazy" decoding="async">
                            <span>{{ $m['nombre'] }}</span>
                            <span class="marcos-rareza">{{ \App\Support\Loteria::RAREZAS[$m['rareza']]['nombre'] }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            @error('marco') <p class="campo-error">{{ $message }}</p> @enderror
            <button type="submit" class="btn btn-primario">Guardar marco</button>
        </form>
    </section>
@endif
