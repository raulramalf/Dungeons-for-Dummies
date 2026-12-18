<div class="hb-rasgo" data-rasgo>
    @if ($conNivel)
        <input type="number" class="control hb-nivel" name="rasgos[{{ $i }}][nivel]" min="1" max="20" value="{{ $r['nivel'] ?? 1 }}" aria-label="Nivel en el que se gana">
    @endif
    <input type="text" class="control hb-rnombre" name="rasgos[{{ $i }}][nombre]" maxlength="100" value="{{ $r['nombre'] ?? '' }}" placeholder="Nombre del rasgo" aria-label="Nombre del rasgo">
    <button type="button" class="btn-icono btn-icono-peligro" data-quitar-rasgo aria-label="Quitar rasgo">@include('partials.icon', ['name' => 'trash'])</button>
    <textarea class="control" data-rico name="rasgos[{{ $i }}][descripcion]" rows="4" maxlength="20000" placeholder="Qué hace (con tus palabras)" aria-label="Descripción del rasgo">{{ $r['descripcion'] ?? '' }}</textarea>
</div>
