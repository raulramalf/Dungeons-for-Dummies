<x-guest-layout titulo="Política de cookies" ancho="1">
<article class="legal-texto">
    <h1>Política de cookies</h1>
    <p class="legal-fecha">Última actualización: {{ config('legal.version_privacidad') }}</p>

    <p>Este sitio <strong>solo usa cookies técnicas</strong>, necesarias para que funcione o pedidas por ti. No hay
        cookies de analítica, publicidad ni de terceros, así que no hace falta pedir consentimiento
        (artículo 22.2 de la LSSI-CE). Aun así, la primera vez que entras te mostramos un aviso que informa de
        ello y que puedes aceptar o rechazar; como no hay cookies opcionales, rechazar no desactiva nada. Las fuentes se sirven desde el propio sitio.</p>

    <h2>Cookies</h2>
    <table>
        <thead><tr><th scope="col">Nombre</th><th scope="col">Para qué</th><th scope="col">Duración</th></tr></thead>
        <tbody>
            <tr><td><code>dungeons-for-dummies-session</code> (o <code>laravel-session</code>) y una cookie con el identificador de la sesión como nombre</td><td>Mantener la sesión iniciada. Va cifrada.</td><td>2 horas sin actividad</td></tr>
            <tr><td><code>XSRF-TOKEN</code></td><td>Proteger los formularios contra peticiones falsificadas (CSRF).</td><td>2 horas</td></tr>
            <tr><td><code>remember_web_…</code></td><td>Solo si marcas «Recuérdame»: no tener que volver a entrar.</td><td>Hasta que cierres sesión</td></tr>
            <tr><td><code>tema</code></td><td>Recordar la paleta de colores que elegiste en tu perfil.</td><td>1 año</td></tr>
        </tbody>
    </table>

    <h2>Almacenamiento del navegador</h2>
    <p>Se guardan en tu navegador, sin enviarse al servidor: el estado del rastreador de combate, cómo prefieres ver la
        lista de personajes y tu respuesta al aviso de cookies (<code>localStorage</code>), y el modo ver/editar y las carpetas abiertas de una campaña
        (<code>sessionStorage</code>, que se borra al cerrar la pestaña).</p>

    <h2>Cómo borrarlas</h2>
    <p>Puedes borrarlas desde la configuración de tu navegador. Si borras las de sesión, tendrás que volver a iniciar sesión.</p>
</article>
</x-guest-layout>
