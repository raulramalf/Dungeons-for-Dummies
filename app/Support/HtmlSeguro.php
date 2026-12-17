<?php

namespace App\Support;

/**
 * Deja pasar solo el HTML de formato que usan las descripciones de conjuros y dotes
 * (las oficiales traen <b>, <i>, <br> y tablas) y quita todo lo demás.
 *
 * Hace falta porque las fichas PDF pintan esas descripciones sin escapar y los conjuros y
 * dotes pueden ser homebrew, es decir, texto de usuario: sin limpiar, un <img src="file://...">
 * o un <link> llegaría a DomPDF. Se quitan también todos los atributos (src, href, style,
 * on*...), así que no puede cargar recursos ni ejecutar nada.
 *
 * Un texto sin etiquetas (lo normal en el homebrew) se escapa y conserva sus saltos de línea.
 */
class HtmlSeguro
{
    private const PERMITIDAS = ['b', 'strong', 'i', 'em', 'u', 'br', 'p', 'ul', 'ol', 'li',
        'table', 'thead', 'tbody', 'tr', 'th', 'td'];

    public static function limpiar(?string $html): string
    {
        $html = str_replace("\0", '', (string) $html);

        if (! preg_match('/<\s*\/?\s*[a-zA-Z]/', $html)) {
            return nl2br(e($html), false);
        }

        // Fuera bloques enteros cuyo contenido no es texto
        $html = preg_replace('#<(script|style|link|iframe|object|embed|svg|math|template)\b[^>]*>.*?</\1\s*>#is', '', $html);
        $html = strip_tags($html, self::PERMITIDAS);

        // Las etiquetas que quedan, sin ningún atributo
        return preg_replace_callback(
            '#<\s*(/?)\s*([a-zA-Z0-9]+)\b[^>]*?(/?)\s*>#',
            fn ($m) => '<'.$m[1].strtolower($m[2]).($m[3] ? ' /' : '').'>',
            $html
        );
    }
}
