{{-- Interruptor «Modo Invierno»: enciende o apaga toda la decoración y se recuerda (cookie). --}}
@if (\App\Support\Navidad::temporada())
    @php($encendido = \App\Support\Navidad::activa())
    <button type="button" class="navidad-boton" data-invierno-boton aria-pressed="{{ $encendido ? 'true' : 'false' }}">
        <span aria-hidden="true">❄</span> Modo Invierno: <strong>{{ $encendido ? 'ON' : 'OFF' }}</strong>
    </button>
@endif
