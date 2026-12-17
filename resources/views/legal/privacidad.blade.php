<x-guest-layout titulo="Política de privacidad" ancho="1">
<article class="legal-texto">
    <h1>Política de privacidad</h1>
    <p class="legal-fecha">Versión {{ config('legal.version_privacidad') }}</p>

    <h2>Responsable</h2>
    <p>@include('legal._dato', ['clave' => 'titular', 'etiqueta' => 'nombre del titular'])
        (NIF/NIE @include('legal._dato', ['clave' => 'nif', 'etiqueta' => 'NIF o NIE'])).
        Contacto: @include('legal._dato', ['clave' => 'email', 'etiqueta' => 'correo de contacto']).</p>

    <h2>Qué datos tratamos</h2>
    <ul>
        <li><strong>Cuenta:</strong> nombre, correo electrónico, contraseña (guardada cifrada con bcrypt, nadie puede leerla), foto de perfil si la subes, fecha del último acceso y la versión de esta política que aceptaste.</li>
        <li><strong>Lo que creas:</strong> personajes, campañas, sesiones, notas, enemigos, objetos, contenido homebrew y publicaciones, comentarios y «me gusta» del Tablón.</li>
        <li><strong>Datos técnicos:</strong> la dirección IP y el navegador quedan en los registros del servidor durante el tiempo que los guarda el proveedor de alojamiento, y se usan para limitar intentos de acceso y diagnosticar errores.</li>
    </ul>
    <p>No pedimos datos de salud, ideología ni otras categorías especiales. No los escribas en tus textos.</p>

    <h2>Para qué y con qué base legal</h2>
    <ul>
        <li>Darte el servicio (tu cuenta, tus personajes y campañas, compartir con tu mesa): ejecución del contrato que aceptas al registrarte (art. 6.1.b RGPD).</li>
        <li>Seguridad (límites de intentos, registros de errores): interés legítimo en proteger el servicio (art. 6.1.f).</li>
        <li>Enviarte correos de servicio (restablecer la contraseña): ejecución del contrato. No enviamos publicidad.</li>
    </ul>

    <h2>Quién ve tus datos</h2>
    <ul>
        <li>Lo que publicas en el Tablón lo ven las personas registradas. Tus personajes los ven tú y, si los unes a una campaña, quien la dirige y sus jugadores.</li>
        <li>Las personas administradoras del sitio pueden ver y retirar contenido para moderar.</li>
        <li>Proveedores que tratan los datos por encargo nuestro:
            <ul>
                <li>Vercel Inc. (alojamiento de la web, EE. UU.).</li>
                <li>Neon (base de datos y almacenamiento de imágenes, servidores en Frankfurt, UE).</li>
                <li>El proveedor de correo con el que se envían los avisos de contraseña.</li>
            </ul>
        </li>
    </ul>
    <p>Las transferencias a EE. UU. se hacen con las garantías que ofrece el proveedor (cláusulas contractuales tipo de la
        Comisión Europea o el Marco de Privacidad de Datos UE-EE. UU.). No vendemos ni cedemos datos a nadie más.</p>

    <h2>Cuánto tiempo</h2>
    <p>Mientras tengas la cuenta. Si la borras, se suprimen en ese momento tus datos, lo que has creado y tus imágenes.
        Las razas y clases homebrew que se publicaron para toda la comunidad se conservan sin tu nombre.
        Las copias de seguridad del proveedor de base de datos se renuevan solas en pocos días.</p>

    <h2>Tus derechos</h2>
    <ul>
        <li><strong>Acceso y portabilidad:</strong> en tu perfil, «Descargar mis datos» te da un archivo JSON con todo.</li>
        <li><strong>Rectificación:</strong> puedes cambiar tus datos en tu perfil.</li>
        <li><strong>Supresión:</strong> en tu perfil, «Borrar mi cuenta».</li>
        <li><strong>Oposición y limitación:</strong> escribe al correo de contacto.</li>
    </ul>
    <p>Si crees que no hemos atendido bien tu solicitud, puedes reclamar ante la Agencia Española de Protección de Datos
        (<a href="https://www.aepd.es" rel="noopener">www.aepd.es</a>).</p>

    <h2>Menores</h2>
    <p>Para registrarte necesitas tener al menos {{ config('legal.edad_minima') }} años. Por debajo de esa edad hace falta
        el consentimiento de tus padres o tutores (art. 7 de la Ley Orgánica 3/2018).</p>

    <h2>Cookies</h2>
    <p>Solo usamos cookies técnicas. Más detalle en la <a href="{{ route('legal.cookies') }}">política de cookies</a>.</p>
</article>
</x-guest-layout>
