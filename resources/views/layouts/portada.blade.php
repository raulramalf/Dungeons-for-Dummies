@php
    $tituloPagina = html_entity_decode(trim($__env->yieldContent('titulo')), ENT_QUOTES);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-capitulo="portada" @include('partials.grimorio-attrs')>
<head>
    @include('partials.head', ['tituloPagina' => $tituloPagina])
</head>
<body class="portada-page">
    @include('partials.defs')
    @yield('contenido')
    <x-toasts />
</body>
</html>
