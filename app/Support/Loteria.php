<?php

namespace App\Support;

use App\Models\TiradaLoteria;
use App\Models\Usuario;

/**
 * Tragaperras de dados: tres rodillos, cada uno cae en un tipo de dado.
 * El resultado se decide aquí (servidor); el navegador solo lo anima.
 */
class Loteria
{
    /** Dado => peso (probabilidad relativa de salir en un rodillo). */
    public const DADOS = ['d4' => 24, 'd6' => 22, 'd8' => 20, 'd10' => 16, 'd12' => 11, 'd20' => 7];

    /** De menor a mayor. */
    public const RAREZAS = [
        'comun' => ['nombre' => 'Común', 'color' => 'verde'],
        'raro' => ['nombre' => 'Raro', 'color' => 'azul'],
        'epico' => ['nombre' => 'Épico', 'color' => 'morado'],
        'legendario' => ['nombre' => 'Legendario', 'color' => 'dorado'],
        'ultrararo' => ['nombre' => 'Ultrararo', 'color' => 'rojo'],
    ];

    /** @return list<string> tres dados */
    public static function girar(): array
    {
        return [self::dadoAlAzar(), self::dadoAlAzar(), self::dadoAlAzar()];
    }

    public static function dadoAlAzar(): string
    {
        $tirada = random_int(1, array_sum(self::DADOS));
        foreach (self::DADOS as $dado => $peso) {
            $tirada -= $peso;
            if ($tirada <= 0) {
                return $dado;
            }
        }

        return array_key_first(self::DADOS);
    }

    /**
     * - Tres d20: ultrararo · tres iguales: legendario
     * - Pareja de d20 o d12: épico · cualquier otra pareja: raro · nada: común
     *
     * @param  list<string>  $dados
     */
    public static function rareza(array $dados): string
    {
        $cuenta = array_count_values($dados);
        arsort($cuenta);
        $dado = array_key_first($cuenta);
        $veces = $cuenta[$dado];

        return match (true) {
            $veces === 3 && $dado === 'd20' => 'ultrararo',
            $veces === 3 => 'legendario',
            $veces === 2 && in_array($dado, ['d20', 'd12'], true) => 'epico',
            $veces === 2 => 'raro',
            default => 'comun',
        };
    }

    /** Tiradas que le quedan hoy, o null si son ilimitadas. */
    public static function restantes(Usuario $usuario): ?int
    {
        $limite = config('loteria.tiradas_diarias');
        if ($limite === null) {
            return null;
        }
        $hechas = TiradaLoteria::where('usuario_id', $usuario->id)
            ->where('created_at', '>=', now()->startOfDay())
            ->count();

        return max(0, $limite - $hechas);
    }
}
