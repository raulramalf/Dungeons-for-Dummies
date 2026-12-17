{{--
    Aviso de cookies. Solo hay cookies técnicas, pero se informa al entrar y se pide
    aceptar el aviso. js/aviso-cookies.js lo muestra si aún no se ha aceptado
    (se guarda en localStorage) y lo oculta al pulsar «Aceptar».
--}}
<section class="aviso-cookies" data-aviso-cookies role="region" aria-label="Aviso de cookies" hidden>
    <p class="aviso-cookies-texto">
        Usamos solo <strong>cookies técnicas</strong>, necesarias para iniciar sesión, recordar tu tema y proteger
        los formularios. No usamos cookies de publicidad ni de análisis.
        <a href="{{ route('legal.cookies') }}">Más información</a>
    </p>
    <button type="button" class="btn btn-primario btn-sm" data-aviso-cookies-aceptar>Aceptar</button>
</section>
