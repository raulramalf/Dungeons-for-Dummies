@php($tituloPagina = $attributes->get('titulo', 'Acceso'))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ \App\Support\Tema::actual() }}"@if (\App\Support\Tema::automatico()) data-tema-auto @endif @if (\App\Support\Navidad::activa()) data-navidad @endif>
<head>
    @push('head')
        @vite(['resources/css/pages/auth.css', 'resources/css/pages/legal.css'])
    @endpush
    @include('partials.head', ['tituloPagina' => $tituloPagina])
</head>
<body class="auth-page">
    <x-bg-media nombre="castillo-fondo" :video="false" velo="0.78" />

    <main class="auth-card{{ $attributes->get('ancho') ? ' auth-card--ancho' : '' }}">
        @if (\App\Support\Navidad::activa())
            <x-adorno class="adorno--guirnalda-auth" img="guirnalda.png" ancho="880" alto="363" />
            <x-adorno class="adorno--regalo-auth" img="regalo.png" ancho="160" alto="171" />
            <x-adorno class="adorno--bola-auth" img="bola.png" ancho="160" alto="216" />
        @endif
        <a href="{{ url('/') }}" class="marca-logo auth-logo" aria-label="Dungeons for Dummies, ir al inicio">
            <x-logo-mark />
            <x-acebo class="acebo--logo" />
            <span class="marca-texto">
                <span class="marca">Dungeons</span>
                <span class="sub">for Dummies</span>
            </span>
        </a>
        <p class="auth-lema">Tu compañero de aventuras</p>

        {{ $slot }}

        <nav class="legal-enlaces" aria-label="Información legal">
            <a href="{{ route('legal.aviso') }}">Aviso legal</a>
            <a href="{{ route('legal.privacidad') }}">Privacidad</a>
            <a href="{{ route('legal.cookies') }}">Cookies</a>
            <x-navidad-boton />
        </nav>
    </main>

    <x-toasts />
    <x-aviso-cookies />
    <x-navidad />
</body>
</html>
