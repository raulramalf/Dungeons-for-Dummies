@extends('layouts.app')

@section('titulo', 'Lotería')
@section('descripcion', 'Tragaperras de dados para conseguir marcos para tu perfil y tus personajes.')

@push('head')
    @vite(['resources/css/pages/loteria.css', 'resources/js/pages/loteria.js'])
@endpush

@section('contenido')
<x-bg-media nombre="homebrew-fondo" velo="0.7" :video="false" />
<div class="contenedor lot">
    <p class="lot-intro">Tira de la palanca: según los dados que salgan conseguirás un marco de una rareza u otra.
        Los redondos serán para tu perfil y los rectangulares para tus personajes.</p>

    <section class="lot-maquina" data-loteria data-url="{{ route('admin.loteria.tirar') }}" aria-labelledby="lot-titulo">
        <h2 id="lot-titulo" class="lot-cartel"><span class="lot-bombillas" aria-hidden="true"><i style="--x:4.0%;--y:50.0%;--i:0"></i><i style="--x:4.5%;--y:43.4%;--i:1"></i><i style="--x:6.0%;--y:37.0%;--i:2"></i><i style="--x:8.6%;--y:30.9%;--i:3"></i><i style="--x:12.0%;--y:25.2%;--i:4"></i><i style="--x:16.3%;--y:20.1%;--i:5"></i><i style="--x:21.3%;--y:15.6%;--i:6"></i><i style="--x:27.0%;--y:11.9%;--i:7"></i><i style="--x:33.2%;--y:9.0%;--i:8"></i><i style="--x:39.8%;--y:7.1%;--i:9"></i><i style="--x:46.6%;--y:6.1%;--i:10"></i><i style="--x:53.4%;--y:6.1%;--i:11"></i><i style="--x:60.2%;--y:7.1%;--i:12"></i><i style="--x:66.8%;--y:9.0%;--i:13"></i><i style="--x:73.0%;--y:11.9%;--i:14"></i><i style="--x:78.7%;--y:15.6%;--i:15"></i><i style="--x:83.7%;--y:20.1%;--i:16"></i><i style="--x:88.0%;--y:25.2%;--i:17"></i><i style="--x:91.4%;--y:30.9%;--i:18"></i><i style="--x:94.0%;--y:37.0%;--i:19"></i><i style="--x:95.5%;--y:43.4%;--i:20"></i><i style="--x:96.0%;--y:50.0%;--i:21"></i></span><span class="lot-nombre"><small>Fortuna de los</small> Dados del Destino</span></h2>
        <span class="lot-marco" aria-hidden="true"><svg class="lot-esquina lot-esquina--si" viewBox="0 0 80 80" aria-hidden="true"><path d="M4 76V30C4 14 14 4 30 4h46" /><path d="M14 76V36c0-12 10-22 22-22h40" /><path d="M24 40c0-9 7-16 16-16 6 0 10 4 10 9s-4 8-8 8-6-3-6-6" /><circle cx="9" cy="9" r="4" /></svg><svg class="lot-esquina lot-esquina--sd" viewBox="0 0 80 80" aria-hidden="true"><path d="M4 76V30C4 14 14 4 30 4h46" /><path d="M14 76V36c0-12 10-22 22-22h40" /><path d="M24 40c0-9 7-16 16-16 6 0 10 4 10 9s-4 8-8 8-6-3-6-6" /><circle cx="9" cy="9" r="4" /></svg><svg class="lot-esquina lot-esquina--ii" viewBox="0 0 80 80" aria-hidden="true"><path d="M4 76V30C4 14 14 4 30 4h46" /><path d="M14 76V36c0-12 10-22 22-22h40" /><path d="M24 40c0-9 7-16 16-16 6 0 10 4 10 9s-4 8-8 8-6-3-6-6" /><circle cx="9" cy="9" r="4" /></svg><svg class="lot-esquina lot-esquina--id" viewBox="0 0 80 80" aria-hidden="true"><path d="M4 76V30C4 14 14 4 30 4h46" /><path d="M14 76V36c0-12 10-22 22-22h40" /><path d="M24 40c0-9 7-16 16-16 6 0 10 4 10 9s-4 8-8 8-6-3-6-6" /><circle cx="9" cy="9" r="4" /></svg></span>
        <span class="lot-escudo" aria-hidden="true"><svg viewBox="0 0 64 64"><path class="lot-escudo-fondo" d="M32 2 60 12v18c0 16-12 27-28 32C16 57 4 46 4 30V12Z"/><path class="lot-escudo-d20" d="m32 14 14 8v16l-14 8-14-8V22Zm0 0v12m0 0 14-4m-14 4-14-4m14 4 8 12m-8-12-8 12m-6 0h28"/></svg></span>
        <span class="lot-columna lot-columna--izq" aria-hidden="true"></span>
        <span class="lot-columna lot-columna--der" aria-hidden="true"></span>

        <div class="lot-mueble">
            <span class="lot-baliza" aria-hidden="true"><span></span></span>
            <span class="lot-tapa lot-tapa--izq" aria-hidden="true"></span>
            <div class="lot-ventana" data-ventana>
                @php($nombres = array_keys(\App\Support\Loteria::DADOS))
                @for ($r = 0; $r < 3; $r++)
                    <div class="lot-rodillo" data-rodillo>
                        <div class="lot-tira" data-tira>
                            @foreach ([($r + 1) % 6, ($r * 2 + 5) % 6, ($r + 3) % 6] as $i)
                                @include('loteria._dado', ['dado' => $nombres[$i]])
                            @endforeach
                        </div>
                        <span class="lot-etiqueta" data-etiqueta>{{ $nombres[($r * 2 + 5) % 6] }}</span>
                    </div>
                @endfor
                <canvas class="lot-3d" data-dados3d aria-hidden="true"></canvas>
                <span class="lot-linea" aria-hidden="true"></span>
                <span class="lot-flecha lot-flecha--izq" aria-hidden="true"></span>
                <span class="lot-flecha lot-flecha--der" aria-hidden="true"></span>
            </div>
            <span class="lot-tapa lot-tapa--der" aria-hidden="true"></span>
            <button type="button" class="lot-brazo" data-tirar-palanca tabindex="-1" aria-hidden="true">
                <span class="lot-brazo-palo"><span class="lot-brazo-bola"></span></span>
            </button>
        </div>

        <div class="lot-panel">
            <p class="lot-resultado" data-resultado aria-live="polite">¡Prueba suerte!</p>
            <p class="lot-restantes" data-restantes>
                @if ($restantes === null)
                    Tiradas ilimitadas (modo pruebas)
                @else
                    Te quedan <strong>{{ $restantes }}</strong> tiradas hoy
                @endif
            </p>
        </div>

        <button type="button" class="lot-palanca" data-tirar @disabled($restantes === 0) aria-describedby="lot-ayuda">
            <span class="lot-palanca-texto">Tirar</span>
        </button>
        <span class="lot-bandeja" aria-hidden="true"></span>
        <p id="lot-ayuda" class="sr-only">Gira los tres rodillos de dados.</p>
    </section>

    {{-- Premio de la última tirada: se rellena desde JS --}}
    <section class="tarjeta lot-premio" data-premio hidden aria-live="polite" aria-labelledby="lot-premio-titulo">
        <div class="lot-premio-muestra" data-premio-muestra>
            <span class="lot-premio-foto" data-premio-foto style="background-image:url('{{ str_replace(["'", '\\'], ['%27', '%5C'], auth()->user()->avatar_url) }}')"></span>
            <img class="lot-premio-marco" data-premio-img src="data:," alt="">
        </div>
        <div class="lot-premio-texto">
            <p class="lot-chip" data-premio-rareza></p>
            <h2 id="lot-premio-titulo" class="lot-premio-nombre" data-premio-nombre></h2>
            <p class="lot-premio-estado" data-premio-estado></p>
            <p class="lot-premio-tipo" data-premio-tipo></p>
            <a class="btn btn-primario btn-sm" data-premio-usar href="{{ route('perfil.index') }}" data-perfil="{{ route('perfil.index') }}#titulo-marcos-perfil" data-personajes="{{ route('personajes.index') }}"></a>
        </div>
    </section>

    <div class="lot-columnas">
        <section class="tarjeta lot-reglas" aria-labelledby="lot-reglas-titulo">
            <h2 id="lot-reglas-titulo" class="seccion-titulo">Qué toca</h2>
            <ul>
                <li class="rareza--ultrararo"><span class="lot-chip">Ultrararo</span> tres d20 <span class="lot-prob">{{ \App\Support\Loteria::porcentaje('ultrararo') }}</span></li>
                <li class="rareza--legendario"><span class="lot-chip">Legendario</span> tres dados iguales <span class="lot-prob">{{ \App\Support\Loteria::porcentaje('legendario') }}</span></li>
                <li class="rareza--epico"><span class="lot-chip">Épico</span> pareja de d20 o de d12 <span class="lot-prob">{{ \App\Support\Loteria::porcentaje('epico') }}</span></li>
                <li class="rareza--raro"><span class="lot-chip">Raro</span> cualquier otra pareja <span class="lot-prob">{{ \App\Support\Loteria::porcentaje('raro') }}</span></li>
                <li class="rareza--comun"><span class="lot-chip">Común</span> tres dados distintos <span class="lot-prob">{{ \App\Support\Loteria::porcentaje('comun') }}</span></li>
            </ul>
        </section>

        <section class="tarjeta lot-historial" aria-labelledby="lot-hist-titulo">
            <h2 id="lot-hist-titulo" class="seccion-titulo">Tus últimas tiradas</h2>
            <ol data-historial>
                @forelse ($historial as $t)
                    <li class="rareza--{{ $t->rareza }}"><span class="lot-chip">{{ \App\Support\Loteria::RAREZAS[$t->rareza]['nombre'] }}</span> {{ \App\Support\Marcos::buscar($t->marco)['nombre'] ?? implode(' · ', $t->dados) }}</li>
                @empty
                    <li class="lot-vacio" data-vacio>Aún no has tirado.</li>
                @endforelse
            </ol>
        </section>
    </div>

    {{-- Colección: los 120 marcos, los conseguidos con su imagen --}}
    @php($porRareza = collect($catalogo)->groupBy('rareza'))
    <section class="tarjeta lot-coleccion" aria-labelledby="lot-col-titulo" data-coleccion>
        <h2 id="lot-col-titulo" class="seccion-titulo">Tu colección <span class="lot-col-total"><span data-col-total>{{ count($coleccion) }}</span> / {{ count($catalogo) }}</span></h2>
        <p class="tema-ayuda">Los redondos son para tu foto de perfil y los rectangulares para tus personajes. Póntelos en <a href="{{ route('perfil.index') }}">tu perfil</a> o al editar un personaje.</p>
        @foreach (array_reverse(\App\Support\Loteria::RAREZAS, true) as $clave => $info)
            @php($lista = $porRareza[$clave] ?? collect())
            <h3 class="lot-col-rareza rareza--{{ $clave }}"><span class="lot-chip">{{ $info['nombre'] }}</span>
                <span data-col-cuenta="{{ $clave }}">{{ $lista->filter(fn ($m) => isset($coleccion[$m['id']]))->count() }}</span> / {{ $lista->count() }}</h3>
            <ul class="lot-col-lista">
                @foreach ($lista as $m)
                    @php($veces = $coleccion[$m['id']] ?? 0)
                    <li class="lot-col-marco lot-col-marco--{{ $m['tipo'] }} rareza--{{ $clave }} {{ $veces ? 'tengo' : '' }}" data-col-marco="{{ $m['id'] }}" data-src="{{ asset($m['archivo']) }}" data-nombre="{{ $m['nombre'] }}">
                        @if ($veces)
                            <img src="{{ asset($m['archivo']) }}" alt="" loading="lazy" decoding="async">
                            <span class="lot-col-nombre">{{ $m['nombre'] }}</span>
                            @if ($veces > 1)<span class="lot-col-veces" title="Te ha tocado {{ $veces }} veces">×{{ $veces }}</span>@endif
                        @else
                            <span class="lot-col-hueco" aria-hidden="true">?</span>
                            <span class="lot-col-nombre">Sin descubrir</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endforeach
    </section>

    {{-- Plantillas de los dados para los rodillos --}}
    @foreach (array_keys(\App\Support\Loteria::DADOS) as $dado)
        <template data-dado="{{ $dado }}">@include('loteria._dado', ['dado' => $dado])</template>
    @endforeach
</div>
@endsection
