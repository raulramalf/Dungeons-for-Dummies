{{--
    Aviso de cookies. Solo hay cookies técnicas, pero se informa al entrar y se pide
    aceptar o rechazar. js/aviso-cookies.js lo muestra si aún no se ha respondido
    (se guarda en localStorage) y lo oculta al pulsar cualquiera de los dos botones.
    Rechazar no desactiva nada porque no hay cookies opcionales: las técnicas son necesarias.
--}}
<section class="aviso-cookies" data-aviso-cookies role="region" aria-label="Aviso de cookies" hidden>
    <p class="aviso-cookies-texto">
        Usamos solo <strong>cookies técnicas</strong>, necesarias para iniciar sesión, recordar tu tema y proteger
        los formularios. No usamos cookies de publicidad ni de análisis, así que rechazarlas no cambia nada.
        <a href="{{ route('legal.cookies') }}">Más información</a>
    </p>
    <div class="aviso-cookies-botones">
        <button type="button" class="btn btn-secundario btn-sm" data-aviso-cookies-respuesta="rechazado">Rechazar</button>
        <button type="button" class="btn btn-primario btn-sm" data-aviso-cookies-respuesta="aceptado">Aceptar</button>
    </div>
</section>
