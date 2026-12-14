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
        'arcano' => ['Grimorio arcano', 'Noche violeta con detalles dorados.', ['#0a0919', '#141233', '#7c5cff', '#f0d27a', '#eeeafb'], '#07061a'],
        'taberna' => ['Taberna cálida', 'Marrones de madera y acento ámbar.', ['#150d08', '#251912', '#d9822b', '#f0cf72', '#f7ecdd'], '#0f0905'],
        'pergamino' => ['Pergamino y tinta', 'Tema claro, de papel antiguo.', ['#ede0c3', '#f8f0dc', '#7d1f24', '#a67c1a', '#2a1b12'], '#2e0b10'],
        'esmeralda' => ['Dungeon esmeralda', 'Verdes de mazmorra con acento esmeralda.', ['#06130f', '#0e231c', '#2fa97c', '#efca7a', '#e8f3ed'], '#040d0a'],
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

    public static function esClaro(string $tema): bool
    {
        return $tema === 'pergamino';
    }
}
