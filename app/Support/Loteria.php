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

    /**
     * Probabilidad de cada rareza, sobre 10 000 tiradas (se puede cambiar en config/loteria.php).
     * Común 70 % · Raro 20 % · Épico 7,5 % · Legendario 2 % · Ultrararo 0,5 %.
     */
    public const PROBABILIDADES = ['comun' => 7000, 'raro' => 2000, 'epico' => 750, 'legendario' => 200, 'ultrararo' => 50];

    /** @return array<string, int> */
    public static function probabilidades(): array
    {
        $config = config('loteria.probabilidades');

        return is_array($config) && $config !== [] ? $config : self::PROBABILIDADES;
    }

    /** Probabilidad de una rareza en texto, p. ej. «7,5 %». */
    public static function porcentaje(string $rareza): string
    {
        $pesos = self::probabilidades();
        $total = array_sum($pesos) ?: 1;
        $valor = round(($pesos[$rareza] ?? 0) * 100 / $total, 1);

        return str_replace('.', ',', rtrim(rtrim(number_format($valor, 1, '.', ''), '0'), '.')).' %';
    }

    /** @return list<string> tres dados: primero se sortea la rareza y luego unos dados que la den */
    public static function girar(): array
    {
        return self::dadosPara(self::sortearRareza());
    }

    public static function sortearRareza(): string
    {
        return self::elegir(self::probabilidades());
    }

    /**
     * Tres dados que dan exactamente la rareza pedida (ver rareza()).
     *
     * @return list<string>
     */
    public static function dadosPara(string $rareza): array
    {
        $bajos = array_diff_key(self::DADOS, ['d12' => 0, 'd20' => 0]);
        switch ($rareza) {
            case 'ultrararo':
                return ['d20', 'd20', 'd20'];
            case 'legendario':
                $d = self::elegir(array_diff_key(self::DADOS, ['d20' => 0]));

                return [$d, $d, $d];
            case 'epico':
            case 'raro':
                $par = self::elegir($rareza === 'epico' ? ['d20' => 1, 'd12' => 2] : $bajos);
                $suelto = self::elegir(array_diff_key(self::DADOS, [$par => 0]));
                $dados = [$par, $par];
                array_splice($dados, random_int(0, 2), 0, [$suelto]);

                return $dados;
            default: // común: tres distintos
                $pesos = self::DADOS;
                $dados = [];
                for ($i = 0; $i < 3; $i++) {
                    $d = self::elegir($pesos);
                    unset($pesos[$d]);
                    $dados[] = $d;
                }

                return $dados;
        }
    }

    public static function dadoAlAzar(): string
    {
        return self::elegir(self::DADOS);
    }

    /** @param  array<string, int>  $pesos */
    private static function elegir(array $pesos): string
    {
        $tirada = random_int(1, array_sum($pesos));
        foreach ($pesos as $clave => $peso) {
            $tirada -= $peso;
            if ($tirada <= 0) {
                return (string) $clave;
            }
        }

        return (string) array_key_first($pesos);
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
