{{--
    «Solsticio de Invierno»: nieve con chispas arcanas (js/navidad.js). Decorativa: no recibe
    clics ni la leen los lectores de pantalla; se apaga con «Modo Invierno» (WCAG 2.2.2).
--}}
@if (\App\Support\Navidad::activa())
    <canvas class="nieve" data-nieve aria-hidden="true"></canvas>
@endif
