{{-- Publicar en el Tablón o quitarlo. Parámetros: $tipo, $cosa; opcionales $clase y $soloIcono --}}
@php
    $publicada = $cosa->publicacion;
    $texto = $publicada ? 'Quitar del Tablón' : 'Publicar en el Tablón';
    $icono = $soloIcono ?? false;
@endphp
<form method="POST" action="{{ $publicada ? route('tablon.destroy', $publicada) : route('tablon.publicar') }}">
    @csrf
    @if ($publicada)
        @method('DELETE')
    @else
        <input type="hidden" name="tipo" value="{{ $tipo }}">
        <input type="hidden" name="id" value="{{ $cosa->id }}">
    @endif
    <button type="submit" class="{{ $clase ?? ($icono ? 'btn-icono' : 'btn btn-secundario btn-sm') }} {{ $publicada ? 'esta-publicado' : '' }}"
            title="{{ $texto }}" aria-label="{{ $texto }}: {{ $cosa->nombre }}">
        @include('partials.icon', ['name' => 'feed', 'class' => 'icon-sm'])@unless ($icono) {{ $publicada ? 'Quitar del Tablón' : 'Publicar' }}@endunless
    </button>
</form>
