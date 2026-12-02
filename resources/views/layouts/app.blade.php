@php
    // yieldContent devuelve texto ya escapado por @section('x', '...'); se decodifica
    // para que {{ }} lo escape una sola vez (si no, "D&D" saldría como "D&amp;amp;D")
    $tituloPagina = html_entity_decode(trim($__env->yieldContent('titulo')), ENT_QUOTES);
    $descripcion  = html_entity_decode(trim($__env->yieldContent('descripcion')), ENT_QUOTES) ?: null;

    // Capítulo del libro: icono, frase y número romano de la sección actual
    $capitulos = [
        ['inicio*',      0, 'home',   'Tu cuaderno de campaña, a un vistazo.'],
        ['personajes*',  1, 'sword',  'Tus héroes, sus historias y sus fichas.'],
        ['campanyas*',   2, 'scroll', 'Organiza sesiones, invita a tu grupo y lleva las notas.'],
        ['feed*',        3, 'feed',   'Cuenta tus hazañas y charla con otros aventureros.'],
        ['enemigos*',    4, 'skull',  'Criaturas y monstruos para tus mesas.'],
        ['minijuego*',   5, 'dice',   'Un jefe nuevo cada día. ¿Cuánto sabes de D&D?'],
        ['perfil*',      6, 'user',   'Tu cuenta, tu avatar y tu grimorio.'],
        ['profile*',     6, 'user',   'Tu cuenta, tu avatar y tu grimorio.'],
    ];
    $romanos = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII'];
    $iconoPagina = trim($__env->yieldContent('icono')) ?: null;
    $subPagina   = html_entity_decode(trim($__env->yieldContent('subtitulo')), ENT_QUOTES) ?: null;
    $capitulo = null;
    $capN = null;
    foreach ($capitulos as [$patron, $n, $ic, $sub]) {
        if (request()->is($patron)) { $capN = $n; $capitulo = $romanos[$n]; $iconoPagina ??= $ic; $subPagina ??= $sub; break; }
    }
    $folio = $capitulo ? '— '.$capitulo.' —' : null;

    // Esquinas de la hoja: capítulo anterior (o cerrar el libro) y siguiente
    $urlsCap = ['/inicio', '/personajes', '/campanyas', '/feed', '/enemigos', '/minijuego', '/perfil'];
    $nomCap  = ['Inicio', 'Personajes', 'Campañas', 'Taberna', 'Bestiario', 'Reto Diario', 'Perfil'];
    $cAtras  = $capN === null ? null : ($capN === 0 ? ['url' => url('/'), 'txt' => 'Cerrar el grimorio'] : ['url' => url($urlsCap[$capN - 1]), 'txt' => 'Capítulo anterior: '.$nomCap[$capN - 1]]);
    $cSig    = ($capN === null || $capN >= 6) ? null : ['url' => url($urlsCap[$capN + 1]), 'txt' => 'Capítulo siguiente: '.$nomCap[$capN + 1]];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-capitulo="{{ $capN ?? '' }}" @include('partials.grimorio-attrs')>
<head>
    @include('partials.head', ['tituloPagina' => $tituloPagina] + ($descripcion ? ['descripcion' => $descripcion] : []))
</head>
<body>
    @include('partials.defs')
    <a href="#contenido" class="skip-link">Saltar al contenido</a>

    <div class="mesa">
    <div class="libro">
    <span class="cinta" aria-hidden="true"></span>
    <span class="esquina esquina--si" aria-hidden="true"></span><span class="esquina esquina--sd" aria-hidden="true"></span>
    <span class="esquina esquina--ii" aria-hidden="true"></span><span class="esquina esquina--id" aria-hidden="true"></span>
    @include('layouts.navigation')
    @if ($cAtras)
        <a href="{{ $cAtras['url'] }}" class="hoja-esquina hoja-esquina--atras" title="{{ $cAtras['txt'] }}" aria-label="{{ $cAtras['txt'] }}" data-giro-atras></a>
    @endif

    <div class="hoja-dorso-izq" aria-hidden="true"></div>
    <div class="libro-base libro-base--izq" aria-hidden="true"></div>
    <div class="libro-base" aria-hidden="true"></div>
    <div class="hoja-dorso" aria-hidden="true"></div>
    <main class="main-content libro-pagina" id="contenido" tabindex="-1">
        <div class="libro-cara-frente">
        <div class="page-header @hasSection('cabecera-oculta') page-header--oculta @endif">
            <div class="page-titulo">
                @if ($iconoPagina)
                    <span class="page-icono" aria-hidden="true">@include('partials.icon', ['name' => $iconoPagina])</span>
                @endif
                <div>
                    <h1>@yield('titulo')</h1>
                    @if ($subPagina)<p class="page-subtitulo">{{ $subPagina }}</p>@endif
                </div>
            </div>
            @hasSection('acciones')
                <div class="page-acciones">@yield('acciones')</div>
            @endif
        </div>

        @yield('contenido')

        </div>
        <span class="hoja-marco" aria-hidden="true"><i class="fl-ii"></i><i class="fl-id"></i></span>
        @if ($cSig)<a href="{{ $cSig['url'] }}" class="hoja-esquina" title="{{ $cSig['txt'] }}" aria-label="{{ $cSig['txt'] }}"></a>@endif
        <footer class="folio" aria-hidden="true">{{ $folio ?? '' }}</footer>
        <div class="libro-cara-dorso" aria-hidden="true"></div>
    </main>
    </div>
    </div>

    <x-toasts />

    @stack('scripts')
</body>
</html>
