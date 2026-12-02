@php
    // yieldContent devuelve texto ya escapado por @section('x', '...'); se decodifica
    // para que {{ }} lo escape una sola vez (si no, "D&D" saldría como "D&amp;amp;D")
    $tituloPagina = html_entity_decode(trim($__env->yieldContent('titulo')), ENT_QUOTES);
    $descripcion  = html_entity_decode(trim($__env->yieldContent('descripcion')), ENT_QUOTES) ?: null;

    // Capítulo del libro: icono, frase y número romano de la sección actual
    $capitulos = [
        ['/',            0, 'home',   'Tu cuaderno de campaña, a un vistazo.'],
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
    foreach ($capitulos as [$patron, $n, $ic, $sub]) {
        if (request()->is($patron)) { $capitulo = $romanos[$n]; $iconoPagina ??= $ic; $subPagina ??= $sub; break; }
    }
    $folio = $capitulo ? '— '.$capitulo.' —' : null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @include('partials.grimorio-attrs')>
<head>
    @include('partials.head', ['tituloPagina' => $tituloPagina] + ($descripcion ? ['descripcion' => $descripcion] : []))
    {{-- Tapa cerrada hasta que js/libro.js la abra (evita el parpadeo del libro antes de la animación) --}}
    <script>try{var d=document.documentElement;if(d.dataset.anim==='completas'&&!sessionStorage.getItem('grimorio-abierto')&&!matchMedia('(prefers-reduced-motion: reduce)').matches){d.classList.add('con-intro');setTimeout(function(){d.classList.remove('con-intro')},4000)}}catch(e){}</script>
</head>
<body>
    <a href="#contenido" class="skip-link">Saltar al contenido</a>

    <div class="mesa">
    <div class="libro">
    <span class="cinta" aria-hidden="true"></span>
    <span class="esquina esquina--si" aria-hidden="true"></span><span class="esquina esquina--sd" aria-hidden="true"></span>
    <span class="esquina esquina--ii" aria-hidden="true"></span><span class="esquina esquina--id" aria-hidden="true"></span>
    @include('layouts.navigation')

    <div class="libro-base libro-base--izq" aria-hidden="true"></div>
    <div class="libro-base" aria-hidden="true"></div>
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
        <span class="hoja-marco" aria-hidden="true"></span>
        <span class="hoja-esquina" aria-hidden="true"></span>
        <footer class="folio" aria-hidden="true">{{ $folio ?? '' }}</footer>
        <div class="libro-cara-dorso" aria-hidden="true"></div>
    </main>
    </div>
    </div>

    <x-toasts />

    @stack('scripts')
</body>
</html>
