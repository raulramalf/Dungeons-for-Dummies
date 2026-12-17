<x-guest-layout titulo="Aviso legal" ancho="1">
<article class="legal-texto">
    <h1>Aviso legal</h1>
    <p class="legal-fecha">Última actualización: {{ config('legal.version_privacidad') }}</p>

    <h2>Titular del sitio</h2>
    <p>En cumplimiento del artículo 10 de la Ley 34/2002, de servicios de la sociedad de la información (LSSI-CE):</p>
    <ul>
        <li>Titular: @include('legal._dato', ['clave' => 'titular', 'etiqueta' => 'nombre del titular'])</li>
        {{-- NIF y domicilio son opcionales: solo se muestran si están definidos --}}
        @if (config('legal.nif'))<li>NIF/NIE: {{ config('legal.nif') }}</li>@endif
        @if (config('legal.domicilio'))<li>Domicilio: {{ config('legal.domicilio') }}</li>@endif
        <li>Correo de contacto: @include('legal._dato', ['clave' => 'email', 'etiqueta' => 'correo de contacto'])</li>
        <li>Sitio web: {{ config('legal.dominio') }}</li>
    </ul>

    <h2>Objeto</h2>
    <p>Dungeons for Dummies es una herramienta gratuita para jugar a rol de mesa: crear personajes, dirigir campañas,
        llevar un bestiario y compartir contenido con la comunidad. Su uso implica aceptar este aviso.</p>

    <h2>Contenido de los usuarios</h2>
    <p>Cada persona es responsable de lo que publica (personajes, campañas, publicaciones del Tablón, imágenes).
        No se permite contenido ilegal, que vulnere derechos de terceros, de odio o sexual explícito. El titular puede
        retirar ese contenido y suspender la cuenta que lo publique. Para avisar de un contenido, escribe al correo de contacto.</p>

    <h2>Propiedad intelectual</h2>
    <p>Las reglas y textos del SRD de Dungeons &amp; Dragons 5.5e se usan bajo la licencia Creative Commons
        Reconocimiento 4.0 (CC BY 4.0) publicada por Wizards of the Coast. Este sitio no está afiliado ni respaldado por
        Wizards of the Coast. El resto del diseño y del código pertenece a su titular.</p>

    <h2>Responsabilidad</h2>
    <p>El servicio se ofrece tal cual, sin garantía de disponibilidad. El titular no responde de los daños derivados de
        interrupciones ni del uso que se haga del contenido publicado por los usuarios.</p>

    <h2>Legislación aplicable</h2>
    <p>Se aplica la legislación española.</p>
</article>
</x-guest-layout>
