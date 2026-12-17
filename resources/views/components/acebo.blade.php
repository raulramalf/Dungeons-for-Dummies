{{-- Ramita de acebo decorativa (solo en temporada) --}}
@if (\App\Support\Navidad::activa())
    <svg {{ $attributes->merge(['class' => 'acebo']) }} viewBox="0 0 64 48" aria-hidden="true" focusable="false">
        <path class="acebo-hoja" d="M30 30c-6-2-10-8-20-6 3-3 2-7 6-8-2-3 0-6 3-6 0 3 4 3 4 6 3-1 5 2 4 5 3 1 4 5 3 9z" />
        <path class="acebo-hoja acebo-hoja--b" d="M34 30c6-2 10-8 20-6-3-3-2-7-6-8 2-3 0-6-3-6 0 3-4 3-4 6-3-1-5 2-4 5-3 1-4 5-3 9z" />
        <path class="acebo-nervio" d="M30 29 14 18M34 29l16-11" />
        <circle class="acebo-baya" cx="28" cy="33" r="4" />
        <circle class="acebo-baya" cx="36" cy="33" r="4" />
        <circle class="acebo-baya" cx="32" cy="39" r="4" />
        <circle class="acebo-brillo" cx="26.6" cy="31.6" r="1.2" />
        <circle class="acebo-brillo" cx="34.6" cy="31.6" r="1.2" />
        <circle class="acebo-brillo" cx="30.6" cy="37.6" r="1.2" />
    </svg>
@endif
