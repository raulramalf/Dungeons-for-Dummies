{{-- Muñeco de nieve decorativo (solo en temporada) --}}
@if (\App\Support\Navidad::activa())
    <svg {{ $attributes->merge(['class' => 'muneco']) }} viewBox="0 0 60 80" aria-hidden="true" focusable="false">
        <ellipse cx="30" cy="76" rx="22" ry="3" fill="#000" opacity="0.25" />
        <circle cx="30" cy="58" r="17" fill="#f4f6fb" />
        <circle cx="30" cy="34" r="12" fill="#f4f6fb" />
        <circle cx="30" cy="16" r="9" fill="#f4f6fb" />
        <path d="M18 58a17 17 0 0 0 24 12" fill="none" stroke="#c9d3e6" stroke-width="3" opacity="0.7" />
        {{-- Sombrero --}}
        <rect x="19" y="7" width="22" height="3" rx="1" fill="#2a1a14" />
        <rect x="23" y="-3" width="14" height="11" rx="1" fill="#2a1a14" />
        <rect x="23" y="5" width="14" height="2" fill="#c8202a" />
        {{-- Cara --}}
        <circle cx="26.5" cy="15" r="1.3" fill="#2a1a14" />
        <circle cx="33.5" cy="15" r="1.3" fill="#2a1a14" />
        <path d="M30 18l9 2-9 1z" fill="#e07a2b" />
        <path d="M26 22q4 2.5 8 0" fill="none" stroke="#2a1a14" stroke-width="1.2" stroke-linecap="round" />
        {{-- Bufanda --}}
        <path d="M20 25q10 5 20 0v4q-10 5-20 0z" fill="#c8202a" />
        <path d="M34 28l4 10-5 1-2-10z" fill="#a8181f" />
        {{-- Botones --}}
        <circle cx="30" cy="33" r="1.5" fill="#2a1a14" />
        <circle cx="30" cy="39" r="1.5" fill="#2a1a14" />
        <circle cx="30" cy="52" r="1.6" fill="#2a1a14" />
        {{-- Brazos --}}
        <path d="M19 34 6 26m4 2-3-4m-1 2-4 0M41 34l13-8m-4 2 3-4m1 2 4 0" fill="none" stroke="#5a3a22" stroke-width="1.8" stroke-linecap="round" />
    </svg>
@endif
