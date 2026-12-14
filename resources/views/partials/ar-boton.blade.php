{{--
    Botón «Ver en RA». Parámetros: $personaje (con raza, clase y estadisticas cargadas),
    $icono (true → solo icono, para tarjetas), $class (clases extra).
    Requiere cargar resources/js/pages/personaje-ar.js y resources/css/pages/ar.css en la página.
--}}
@php
    $est = $personaje->estadisticas;
    $datosAr = [
        'nombre' => $personaje->nombre,
        'sub'    => trim(($personaje->raza->nombre ?? '').' · '.($personaje->clase->nombre ?? ''), ' ·'),
        'nivel'  => $personaje->nivel,
        'avatar' => $personaje->avatar_url,
        'pg'     => $est->pg_maximos ?? null,
        'ca'     => $est->clase_de_armadura ?? null,
        'vel'    => $est->velocidad ?? null,
        'stats'  => [
            'fuerza' => $est->fuerza ?? 10, 'destreza' => $est->destreza ?? 10, 'constitucion' => $est->constitucion ?? 10,
            'inteligencia' => $est->inteligencia ?? 10, 'sabiduria' => $est->sabiduria ?? 10, 'carisma' => $est->carisma ?? 10,
        ],
    ];
@endphp
@if ($icono ?? false)
    <button type="button" class="btn-icono {{ $class ?? '' }}" data-ar="{{ json_encode($datosAr, JSON_UNESCAPED_UNICODE) }}" aria-label="Ver a {{ $personaje->nombre }} en realidad aumentada" title="Ver en realidad aumentada">
        @include('partials.icon', ['name' => 'cube'])
    </button>
@else
    <button type="button" class="btn btn-editar {{ $class ?? '' }}" data-ar="{{ json_encode($datosAr, JSON_UNESCAPED_UNICODE) }}">
        @include('partials.icon', ['name' => 'cube', 'class' => 'icon-sm']) Ver en RA
    </button>
@endif
