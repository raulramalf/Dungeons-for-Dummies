{{--
    Gorro de Papá Noel sobre una foto de perfil (solo en temporada). Uso: <x-gorro> <img …> </x-gorro>
    Fuera de temporada devuelve la foto tal cual. Es decorativo: sin clics y oculto a lectores.
--}}
@if (\App\Support\Navidad::activa())
    <span class="con-gorro">
        {{ $slot }}
        <svg class="gorro" viewBox="0 0 64 56" aria-hidden="true" focusable="false">
            <path class="gorro-tela" d="M8 46C10 26 22 10 44 8c8-1 14 4 16 12-6-2-10 4-6 26z" />
            <path class="gorro-sombra" d="M8 46C10 30 18 16 32 11c-8 8-10 20-8 35z" />
            <rect class="gorro-borde" x="2" y="39" width="56" height="13" rx="6.5" />
            <circle class="gorro-borde" cx="58" cy="20" r="7" />
        </svg>
    </span>
@else
    {{ $slot }}
@endif
