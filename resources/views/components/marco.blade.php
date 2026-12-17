{{--
    Marco de la lotería alrededor de una foto. Uso: <x-marco :id="$usuario->marco_perfil"> <img …> </x-marco>
    Sin marco devuelve la foto tal cual (con el gorro navideño si toca y :gorro no es false).
    El marco es decorativo: sin clics y oculto a lectores de pantalla.
--}}
@props(['id' => null, 'gorro' => true])
@php $marco = \App\Support\Marcos::buscar($id); @endphp
@if ($marco)
    <span {{ $attributes->class(['con-marco', 'con-marco--' . $marco['tipo'], 'rareza--' . $marco['rareza']]) }}>
        {{ $slot }}
        <img class="marco-img" src="{{ asset($marco['archivo']) }}" alt="" aria-hidden="true" draggable="false" decoding="async">
    </span>
@elseif ($gorro)
    <x-gorro>{{ $slot }}</x-gorro>
@else
    {{ $slot }}
@endif
