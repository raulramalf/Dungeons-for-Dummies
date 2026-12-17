<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Paletas de color seleccionables desde el perfil.
 *
 * La elección se guarda en una cookie (un año), sin tocar la base de datos, y el layout la aplica con
 * data-theme en <html>. Los valores reales de cada paleta están en resources/css/themes/paletas-propuestas.css;
 * aquí solo se guardan los colores de la muestra que se ve en el perfil.
 */
class Tema
{
    public const COOKIE = 'tema';

    public const DEFECTO = 'burdeos';

    /** clave => [nombre, descripción, [fondo, tarjeta, acento, oro, texto], fondo de la barra del navegador] */
    public const TEMAS = [
        'burdeos' => ['Burdeos imperial', 'Oscuro y granate. La paleta por defecto.', ['#14040a', '#220a11', '#c8202a', '#ecca62', '#f4ebe5'], '#0e0206'],
        'taberna' => ['Taberna cálida', 'Marrones de madera y acento ámbar.', ['#150d08', '#251912', '#d9822b', '#f0cf72', '#f7ecdd'], '#0f0905'],
        'chimenea' => ['Piedra y lumbre', 'Piedra oscura con el naranja de la chimenea.', ['#0e0e10', '#1a1a1d', '#c2461b', '#ffd36b', '#f2eee8'], '#09090a'],
        'tesoro' => ['Tesoro del dragón', 'Negro cálido y oro viejo, como su fuego.', ['#120e07', '#1f1a0f', '#d6a62c', '#ffdf8a', '#f6efdd'], '#0c0904'],
        'navidad' => ['Navidad', 'Verde pino, rojo y dorado. Para las fiestas.', ['#07140d', '#0f2418', '#c0392b', '#f3d98b', '#f3efe6'], '#040e08'],
        'cobre' => ['Cuero y cobre', 'Cuero curtido con remates de cobre.', ['#140d0b', '#221714', '#b4623f', '#efcb94', '#f5ebe4'], '#0e0807'],
    ];

    public static function claves(): array
    {
        return array_keys(self::TEMAS);
    }

    /** Tema de la cookie si es válido; si no, el de por defecto. */
    public static function actual(?Request $request = null): string
    {
        $request ??= \Illuminate\Container\Container::getInstance()->bound('request') ? request() : null;
        $valor = $request?->cookie(self::COOKIE);

        return is_string($valor) && isset(self::TEMAS[$valor]) ? $valor : self::DEFECTO;
    }

    /**
     * Colores del marcador de avatar (SVG generado en el servidor, sin acceso a variables CSS):
     * [centro del degradado = acento, borde = acento muy oscurecido, figura = oro de la paleta].
     */
    public static function colorMarcador(?string $tema = null): array
    {
        [, , [, , $acento, $oro]] = self::TEMAS[$tema ?? self::actual()];

        $oscuro = sprintf('#%02x%02x%02x', ...array_map(
            fn (string $canal) => (int) round(hexdec($canal) * 0.22),
            str_split(ltrim($acento, '#'), 2),
        ));

        return [$acento, $oscuro, $oro];
    }
}
