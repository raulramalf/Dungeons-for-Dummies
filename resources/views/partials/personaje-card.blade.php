{{-- Tarjeta de un personaje en el gremio. Parámetros: $p, $hayCarpetas --}}
                <li class="pj-card" data-id="{{ $p->id }}" data-nombre="{{ $p->nombre }}" data-carpeta="{{ $p->carpeta_id }}" @if ($hayCarpetas) draggable="true" @endif>
                    <a class="pj-media" href="{{ route('personajes.show', $p) }}" tabindex="-1" aria-hidden="true" draggable="false">
                        <img src="{{ $p->avatar_url }}" alt="" width="400" height="500" draggable="false"
                             loading="lazy" decoding="async">
                        <span class="pj-nivel">Nivel {{ $p->nivel }}</span>
                    </a>

                    <div class="pj-cuerpo">
                        <h3 class="pj-nombre">
                            <a href="{{ route('personajes.show', $p) }}">{{ $p->nombre }}</a>
                        </h3>
                        <p class="pj-meta">{{ $p->raza->nombre ?? 'Especie' }} · {{ $p->clase->nombre ?? 'Clase' }}</p>

                        <div class="pj-acciones">
                            <a href="{{ route('personajes.show', $p) }}" class="btn btn-primario btn-sm">
                                @include('partials.icon', ['name' => 'eye', 'class' => 'icon-sm']) Ver ficha
                            </a>
                            <a href="{{ route('personajes.edit', $p) }}" class="btn-icono" aria-label="Editar a {{ $p->nombre }}" title="Editar">
                                @include('partials.icon', ['name' => 'edit'])
                            </a>
                            @if ($hayCarpetas)
                                <button type="button" class="btn-icono" data-mover="{{ $p->id }}" aria-label="Mover a {{ $p->nombre }} de carpeta" title="Mover a carpeta">@include('partials.icon', ['name' => 'folder'])</button>
                            @endif
                            @include('partials.publicar', ['tipo' => 'personaje', 'cosa' => $p, 'soloIcono' => true])
                            <form action="{{ route('personajes.destroy', $p) }}" method="POST"
                                  data-confirm="¿Eliminar a {{ $p->nombre }}? Esta acción no se puede deshacer.">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-icono btn-icono-peligro" aria-label="Eliminar a {{ $p->nombre }}" title="Eliminar">
                                    @include('partials.icon', ['name' => 'trash'])
                                </button>
                            </form>
                        </div>
                    </div>
                </li>
