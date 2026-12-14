{{-- Filas de rasgos. Parámetros: $filas [{nivel,nombre,descripcion}], $conNivel --}}
<div class="hb-rasgos" data-rasgos>
    <div data-filas>
        @foreach ($filas as $i => $r)
            @include('homebrew._rasgo', ['i' => $i, 'r' => $r])
        @endforeach
    </div>
    <template>@include('homebrew._rasgo', ['i' => '__i__', 'r' => []])</template>
    <button type="button" class="btn btn-secundario btn-sm" data-anadir-rasgo>Añadir rasgo</button>
</div>
