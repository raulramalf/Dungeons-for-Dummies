{{--
    Decoración de Navidad: nieve muy leve (js/navidad.js) y una guirnalda de luces.
    Solo en temporada (App\Support\Navidad). Es decorativa: no recibe clics ni la leen
    los lectores de pantalla, y se puede apagar con el botón «Nieve» (WCAG 2.2.2).
--}}
@if (\App\Support\Navidad::activa())
    <canvas class="nieve" data-nieve aria-hidden="true"></canvas>
@endif
