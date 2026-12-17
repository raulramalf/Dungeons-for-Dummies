{{-- Arbolito con regalos para el pie de la barra lateral (decorativo, solo en temporada) --}}
@if (\App\Support\Navidad::activa())
    <svg {{ $attributes->merge(['class' => 'arbolito']) }} viewBox="0 0 120 70" aria-hidden="true" focusable="false">
        <g class="arbolito-arbol">
            <rect x="27" y="56" width="6" height="8" fill="#5a3a22" />
            <path d="M30 8 46 30H38L50 46H40L54 60H6L20 46H10L22 30H14Z" fill="#2f7a45" stroke="#1d4d2b" stroke-width="1" />
            <path class="arbolito-estrella" d="M30 1l2 5h5l-4 3 2 5-5-3-5 3 2-5-4-3h5z" fill="#f0c75e" />
            <circle class="arbolito-luz" cx="24" cy="30" r="2" fill="#e0414a" style="--i: 0" />
            <circle class="arbolito-luz" cx="36" cy="38" r="2" fill="#f0c75e" style="--i: 1" />
            <circle class="arbolito-luz" cx="22" cy="48" r="2" fill="#6aa8e8" style="--i: 2" />
            <circle class="arbolito-luz" cx="40" cy="52" r="2" fill="#e0414a" style="--i: 3" />
            <circle class="arbolito-luz" cx="30" cy="20" r="2" fill="#4fa86f" style="--i: 4" />
        </g>
        <g class="arbolito-regalos">
            <rect x="60" y="46" width="22" height="18" rx="1.5" fill="#c8202a" />
            <rect x="69" y="46" width="4" height="18" fill="#f0c75e" />
            <rect x="60" y="53" width="22" height="4" fill="#f0c75e" />
            <path d="M71 46c-6-6-10 0-4 0m4 0c6-6 10 0 4 0" fill="none" stroke="#f0c75e" stroke-width="2" />
            <rect x="86" y="52" width="16" height="12" rx="1.5" fill="#2f7a45" />
            <rect x="92" y="52" width="3" height="12" fill="#e9e2d4" />
            <path d="M93 52c-4-4-7 0-3 0m3 0c4-4 7 0 3 0" fill="none" stroke="#e9e2d4" stroke-width="1.6" />
            <rect x="104" y="57" width="11" height="7" rx="1" fill="#6aa8e8" />
            <rect x="108.5" y="57" width="2" height="7" fill="#fff" />
        </g>
    </svg>
@endif
