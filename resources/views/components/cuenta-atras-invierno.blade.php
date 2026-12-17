{{-- Aviso compacto de taberna: cuenta atrás para la sesión especial de Navidad o Reyes (se puede cerrar). --}}
@if (\App\Support\Navidad::activa() && ($especial = \App\Support\Navidad::proximaSesionEspecial()))
    @php($dias = (int) now()->startOfDay()->diffInDays($especial['fecha'], false))
    <aside class="invierno-aviso sello-lacre" data-invierno-aviso="{{ $especial['nombre'] }}-{{ $especial['fecha']->format('Y') }}" hidden>
        <p>
            <span class="invierno-aviso-titulo">Solsticio de Invierno en la Taberna</span>
            @if ($dias === 0)
                ¡Hoy es la sesión especial de {{ $especial['nombre'] }}!
            @else
                Faltan <strong>{{ $dias }} {{ $dias === 1 ? 'día' : 'días' }}</strong> para la sesión especial de {{ $especial['nombre'] }}.
            @endif
        </p>
        <button type="button" class="invierno-aviso-cerrar" data-invierno-aviso-cerrar aria-label="Cerrar el aviso">×</button>
    </aside>
@endif
