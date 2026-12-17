<?php

namespace Tests\Unit;

use App\Support\HtmlSeguro;
use PHPUnit\Framework\TestCase;

class HtmlSeguroTest extends TestCase
{
    public function test_conserva_el_formato_de_los_conjuros_oficiales(): void
    {
        $html = 'Daño <b>3d6</b> de <i>fuego</i>.<br><table><tr><th colspan="2">Nivel</th><td>1</td></tr></table>';

        $this->assertSame(
            'Daño <b>3d6</b> de <i>fuego</i>.<br><table><tr><th>Nivel</th><td>1</td></tr></table>',
            HtmlSeguro::limpiar($html)
        );
    }

    public function test_quita_recursos_y_scripts(): void
    {
        $limpio = HtmlSeguro::limpiar(
            '<b onclick="x()">Hola</b><img src="file:///etc/passwd"><link rel="stylesheet" href="http://evil/x.css">'
            .'<script>alert(1)</script><style>body{background:url(http://evil)}</style><a href="http://evil">enlace</a>'
            .'<svg><image href="file:///etc/passwd"/></svg>'
        );

        $this->assertSame('<b>Hola</b>enlace', $limpio);
        $this->assertStringNotContainsString('file:', $limpio);
        $this->assertStringNotContainsString('http', $limpio);
    }

    public function test_el_texto_sin_etiquetas_se_escapa_y_conserva_las_lineas(): void
    {
        $this->assertSame("Línea 1<br>\nAtaque &gt; 15 &amp; daño", HtmlSeguro::limpiar("Línea 1\nAtaque > 15 & daño"));
        $this->assertSame('', HtmlSeguro::limpiar(null));
    }

    public function test_quita_bytes_nulos(): void
    {
        $this->assertSame('<b>ab</b>', HtmlSeguro::limpiar("<b>a\0b</b>"));
    }
}
