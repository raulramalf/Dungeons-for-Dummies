@php($tituloPagina = $attributes->get('titulo', 'Acceso'))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ \App\Support\Tema::actual() }}"@if (\App\Support\Navidad::activa()) data-navidad @endif>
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
            <img class="adorno adorno--guirnalda-auth" src="{{ asset('images/navidad/guirnalda.png') }}" alt="" width="880" height="363" aria-hidden="true">
            <img class="adorno adorno--bolas-auth" src="{{ asset('images/navidad/bolas-colgando.png') }}" alt="" width="240" height="350" aria-hidden="true">
            <img class="adorno adorno--estrella-auth" src="{{ asset('images/navidad/estrella.png') }}" alt="" width="160" height="182" aria-hidden="true">
            <img class="adorno adorno--regalo-auth" src="{{ asset('images/navidad/regalo.png') }}" alt="" width="160" height="171" aria-hidden="true">
            <img class="adorno adorno--bola-auth" src="{{ asset('images/navidad/bola.png') }}" alt="" width="160" height="216" aria-hidden="true">
        @endif
        <x-muneco-nieve class="muneco--auth" />
        <a href="{{ url('/') }}" class="marca-logo auth-logo" aria-label="Dungeons for Dummies, ir al inicio">
            <x-logo-mark />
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
