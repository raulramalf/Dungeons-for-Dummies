<?php

namespace App\Support;

/**
 * Personalización del grimorio (tapa, papel, metal, cinta…). Cada usuario guarda sus
 * elecciones en usuarios.grimorio (JSON). Solo se admiten valores de esta lista: los
 * valores acaban en atributos data-* del <html>, así que nunca se acepta texto libre.
 */
class Grimorio
{
    public const OPCIONES = [
        'cuero' => [
            'titulo' => 'Tapa de cuero',
            'valores' => ['marron' => 'Marrón', 'burdeos' => 'Burdeos', 'bosque' => 'Bosque', 'noche' => 'Azul noche', 'negro' => 'Negro'],
            'defecto' => 'marron',
        ],
        'papel' => [
            'titulo' => 'Papel',
            'valores' => ['pergamino' => 'Pergamino', 'envejecido' => 'Envejecido', 'marfil' => 'Marfil', 'ceniza' => 'Ceniza'],
            'defecto' => 'pergamino',
        ],
        'metal' => [
            'titulo' => 'Metal y filigranas',
            'valores' => ['laton' => 'Latón', 'oro' => 'Oro', 'plata' => 'Plata', 'cobre' => 'Cobre'],
            'defecto' => 'laton',
        ],
        'cinta' => [
            'titulo' => 'Cinta, lacre y acentos',
            'valores' => ['carmesi' => 'Carmesí', 'esmeralda' => 'Esmeralda', 'azul' => 'Zafiro', 'violeta' => 'Amatista'],
            'defecto' => 'carmesi',
        ],
        'titulos' => [
            'titulo' => 'Letra de los títulos',
            'valores' => ['gotica' => 'Gótica', 'clasica' => 'Clásica'],
            'defecto' => 'gotica',
        ],
        'anim' => [
            'titulo' => 'Animaciones',
            'valores' => ['completas' => 'Completas', 'suaves' => 'Suaves', 'ninguna' => 'Ninguna'],
            'defecto' => 'completas',
        ],
        'sonido' => [
            'titulo' => 'Sonido al pasar la hoja',
            'valores' => ['no' => 'Silencio', 'si' => 'Papel'],
            'defecto' => 'no',
        ],
        'emblema' => [
            'titulo' => 'Emblema del índice',
            'valores' => ['si' => 'Mostrar', 'no' => 'Ocultar'],
            'defecto' => 'si',
        ],
    ];

    /** Valores por defecto: ['cuero' => 'marron', ...] */
    public static function defectos(): array
    {
        return array_map(fn ($o) => $o['defecto'], self::OPCIONES);
    }

    /** Elecciones válidas del usuario completadas con los valores por defecto. */
    public static function de($usuario): array
    {
        $guardado = is_array($usuario?->grimorio ?? null) ? $usuario->grimorio : [];

        return self::limpiar($guardado);
    }

    /** Descarta claves y valores que no estén en la lista. */
    public static function limpiar(array $datos): array
    {
        $resultado = self::defectos();
        foreach (self::OPCIONES as $clave => $opcion) {
            $valor = $datos[$clave] ?? null;
            if (is_string($valor) && array_key_exists($valor, $opcion['valores'])) {
                $resultado[$clave] = $valor;
            }
        }

        return $resultado;
    }

    /** Reglas de validación para el formulario del perfil. */
    public static function reglas(): array
    {
        $reglas = [];
        foreach (self::OPCIONES as $clave => $opcion) {
            $reglas[$clave] = ['required', 'in:' . implode(',', array_keys($opcion['valores']))];
        }

        return $reglas;
    }
}
