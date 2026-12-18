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
        'table', 'thead', 'tbody', 'tr', 'th', 'td', 'h2', 'h3', 'h4', 'blockquote', 'hr', 's'];

    /** Versión en texto plano (sin etiquetas) para vistas previas. */
    public static function texto(?string $html, int $max = 0): string
    {
        $t = preg_replace('#</(p|li|tr|h[1-6]|blockquote)>|<br\s*/?>#i', ' ', (string) $html);
        $t = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($t), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        return $max ? \Illuminate\Support\Str::limit($t, $max) : $t;
    }

    /** Un editor vacío deja «<p></p>»: eso cuenta como sin contenido. */
    public static function guardar(?string $html): string
    {
        $html = trim(str_replace("\0", '', (string) $html));
        // Texto sin etiquetas: se guarda tal cual (limpiar() lo escapa al mostrarlo)
        if (! preg_match('/<\s*\/?\s*[a-zA-Z]/', $html)) {
            return $html;
        }
        $limpio = trim(self::limpiar($html));

        return self::texto($limpio) === '' && ! preg_match('/<(table|hr)\b/i', $limpio) ? '' : $limpio;
    }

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
