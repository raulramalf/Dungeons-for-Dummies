<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Decoración «Solsticio de Invierno» (nieve, escarcha, lacre…). Toda vive en
 * components/navidad*, css/components/navidad.css y js/navidad.js.
 *
 * - temporada(): del 1 de diciembre al 6 de enero; NAVIDAD=on la fuerza y NAVIDAD=off la quita
 *   de golpe (también el interruptor).
 * - activa(): temporada y el usuario no la ha apagado con «Modo Invierno» (cookie modo_invierno).
 */
class Navidad
{
    public const COOKIE = 'modo_invierno';

    public static function temporada(): bool
    {
        return match (strtolower((string) config('app.navidad', 'auto'))) {
            'on', '1', 'true' => true,
            'off', '0', 'false' => false,
            default => self::enTemporada(now()),
        };
    }

    public static function activa(): bool
    {
        return self::temporada() && request()->cookie(self::COOKIE) !== 'off';
    }

    public static function enTemporada(\DateTimeInterface $fecha): bool
    {
        $mes = (int) $fecha->format('n');
        $dia = (int) $fecha->format('j');

        return $mes === 12 || ($mes === 1 && $dia <= 6);
    }

    /**
     * Próxima sesión especial (Nochebuena o Reyes) a partir de $ahora, o null si ya pasaron.
     *
     * @return array{nombre: string, fecha: CarbonImmutable}|null
     */
    public static function proximaSesionEspecial(?\DateTimeInterface $ahora = null): ?array
    {
        $ahora = CarbonImmutable::instance($ahora ?? now())->startOfDay();
        $anio = (int) $ahora->format('Y');
        $mes = (int) $ahora->format('n');
        $candidatas = $mes === 12
            ? [['Navidad', $ahora->setDate($anio, 12, 24)], ['Reyes', $ahora->setDate($anio + 1, 1, 6)]]
            : [['Reyes', $ahora->setDate($anio, 1, 6)]];
        foreach ($candidatas as [$nombre, $fecha]) {
            if ($fecha->greaterThanOrEqualTo($ahora)) {
                return ['nombre' => $nombre, 'fecha' => $fecha];
            }
        }

        return null;
    }
}
