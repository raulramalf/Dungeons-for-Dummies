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
        'burdeos' => ['Burdeos imperial', 'Oscuro y granate, el clásico de la casa.', ['#14040a', '#220a11', '#c8202a', '#ecca62', '#f4ebe5'], '#0e0206'],
        'taberna' => ['Taberna cálida', 'Marrones de madera y acento ámbar.', ['#150d08', '#251912', '#d9822b', '#f0cf72', '#f7ecdd'], '#0f0905'],
        'chimenea' => ['Piedra y lumbre', 'Piedra oscura con el naranja de la chimenea.', ['#0e0e10', '#1a1a1d', '#c2461b', '#ffd36b', '#f2eee8'], '#09090a'],
        'arcano' => ['Noche arcana', 'Violeta profundo y destellos de oro. Frío y misterioso.', ['#0e0a1d', '#191232', '#7c4ddb', '#efd78e', '#f1eefb'], '#090614'],
        'pergamino' => ['Pergamino', 'El tema claro: papel envejecido, tinta sepia y lacre.', ['#e2d3b0', '#eee2c6', '#7d1f24', '#a67c1a', '#2a1b12'], '#e2d3b0'],
        'navidad' => ['Navidad', 'Verde pino vivo, rojo y dorado. Para las fiestas.', ['#0b2216', '#143824', '#e0432f', '#fbe6a2', '#fbf7ec'], '#06160e'],
    ];

    public static function claves(): array
    {
        return array_keys(self::TEMAS);
    }

    /** En temporada de Navidad (con el Modo Invierno encendido) el tema por defecto es el navideño. */
    public static function porDefecto(): string
    {
        return Navidad::activa() ? 'navidad' : self::DEFECTO;
    }

    /**
     * ¿Sigue sin elegir paleta (y no manda la de Navidad)? Entonces el navegador puede pasar a «Pergamino»
     * si el sistema está en modo claro (public/js/tema-auto.js).
     */
    public static function automatico(?Request $request = null): bool
    {
        $request ??= \Illuminate\Container\Container::getInstance()->bound('request') ? request() : null;
        if ($request?->attributes->get('tema_campana')) {
            return false;
        }

        $valor = $request?->cookie(self::COOKIE);

        return !(is_string($valor) && isset(self::TEMAS[$valor])) && self::porDefecto() === self::DEFECTO;
    }

    /** Tema de la cookie si es válido; si no, el de por defecto. */
    public static function actual(?Request $request = null): string
    {
        $request ??= \Illuminate\Container\Container::getInstance()->bound('request') ? request() : null;
        $deCampana = $request?->attributes->get('tema_campana');
        if (is_string($deCampana) && isset(self::TEMAS[$deCampana])) {
            return $deCampana;
        }

        $valor = $request?->cookie(self::COOKIE);

        return is_string($valor) && isset(self::TEMAS[$valor]) ? $valor : self::porDefecto();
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
