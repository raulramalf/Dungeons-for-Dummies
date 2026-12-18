<?php

namespace App\Support;

use App\Models\Personaje;

/**
 * Datos ya calculados para las fichas PDF (las tres plantillas comparten esto, así que
 * un cambio de reglas o de campos se hace una sola vez y las plantillas solo pintan).
 */
class FichaDatos
{
    public const CARACTERISTICAS = [
        'fuerza' => ['FUE', 'Fuerza'],
        'destreza' => ['DES', 'Destreza'],
        'constitucion' => ['CON', 'Constitución'],
        'inteligencia' => ['INT', 'Inteligencia'],
        'sabiduria' => ['SAB', 'Sabiduría'],
        'carisma' => ['CAR', 'Carisma'],
    ];

    public const HABILIDADES = [
        'Acrobacias' => 'destreza', 'Atletismo' => 'fuerza', 'Juego de Manos' => 'destreza',
        'Sigilo' => 'destreza', 'Prestidigitación' => 'destreza', 'Conocimiento arcano' => 'inteligencia',
        'Historia' => 'inteligencia', 'Investigación' => 'inteligencia', 'Naturaleza' => 'inteligencia',
        'Religión' => 'inteligencia', 'Medicina' => 'sabiduria', 'Percepción' => 'sabiduria',
        'Perspicacia' => 'sabiduria', 'Supervivencia' => 'sabiduria', 'Trato con animales' => 'sabiduria',
        'Engaño' => 'carisma', 'Intimidación' => 'carisma', 'Interpretación' => 'carisma', 'Persuasión' => 'carisma',
    ];

    public static function signo(int|float $n): string
    {
        $n = (int) $n;

        return $n >= 0 ? '+'.$n : '-'.abs($n);
    }

    /** @return array<string, mixed> */
    public static function para(Personaje $p, string $tipo = 'completa'): array
    {
        $est = $p->estadisticas;
        $bono = (int) ($est->bonus_competencia ?? 2);
        $compHab = json_decode($p->competencias_habilidades ?? '[]', true) ?: [];
        $compSal = json_decode($p->competencias_salvaciones ?? '[]', true) ?: [];
        $mod = fn (string $k): int => (int) floor((($est->$k ?? 10) - 10) / 2);

        // Seis características con su salvación y sus habilidades, ya con el bonificador total
        $caracteristicas = [];
        foreach (self::CARACTERISTICAS as $clave => [$abrev, $nombre]) {
            $valor = (int) ($est->$clave ?? 10);
            $m = $mod($clave);
            $salvacion = in_array($clave, $compSal, true);
            $habs = [];
            foreach (self::HABILIDADES as $hab => $base) {
                if ($base !== $clave) {
                    continue;
                }
                $competente = in_array($hab, $compHab, true);
                $habs[] = ['nombre' => $hab, 'competente' => $competente, 'bono' => self::signo($m + ($competente ? $bono : 0))];
            }
            $caracteristicas[$clave] = [
                'abrev' => $abrev, 'nombre' => $nombre, 'valor' => $valor, 'mod' => self::signo($m),
                'salvacion' => ['competente' => $salvacion, 'bono' => self::signo($m + ($salvacion ? $bono : 0))],
                'habilidades' => $habs,
            ];
        }

        $habPrincipal = $p->clase->habilidad_principal ?? null;
        $modAptitud = ($habPrincipal && $est) ? (int) floor((($est->{strtolower($habPrincipal)} ?? 10) - 10) / 2) : 0;

        $rasgosClase = collect($p->clase?->rasgos ?? [])->map(fn ($r) => self::rasgo($r, $p->clase->nombre ?? 'Clase'))
            ->merge(
                ($p->subclase && $p->nivel >= ($p->subclase->nivel_disponible ?? 1))
                    ? collect($p->subclase->rasgos ?? [])->map(fn ($r) => self::rasgo($r, $p->subclase->nombre, $p->subclase->nivel_disponible))
                    : []
            )
            ->filter(fn ($r) => $r['nombre'] !== '' && ($r['nivel'] ?? 1) <= $p->nivel)
            ->sortBy(fn ($r) => $r['nivel'] ?? 1)->values();

        $rasgosEspecie = collect($p->raza?->rasgos ?? [])->map(fn ($r) => self::rasgo($r, $p->raza->nombre))
            ->filter(fn ($r) => $r['nombre'] !== '')->values();

        return [
            'resumen' => $tipo === 'resumen',
            'est' => $est,
            'bono' => $bono,
            'bonoStr' => self::signo($bono),
            'caracteristicas' => $caracteristicas,
            'iniciativa' => self::signo($est->iniciativa ?? $mod('destreza')),
            'velocidad' => str_replace('.', ',', (string) ($est->velocidad ?? 9)).' m',
            'tamano' => $p->raza->tamaño ?? 'Mediano',
            'percepcionPasiva' => 10 + $mod('sabiduria') + (in_array('Percepción', $compHab, true) ? $bono : 0),
            'ataques' => json_decode($p->ataques ?? '[]', true) ?: [],
            'trucos' => $p->trucos->sortBy(fn ($t) => $t->conjuro->nivel ?? 0)->values(),
            'apariencia' => array_filter([
                'Edad' => $p->edad, 'Altura' => $p->altura, 'Peso' => $p->peso,
                'Ojos' => $p->ojos, 'Piel' => $p->piel, 'Pelo' => $p->pelo,
            ]),
            'aptitud' => $habPrincipal ? [
                'nombre' => ucfirst($habPrincipal), 'mod' => self::signo($modAptitud),
                'cd' => 8 + $bono + $modAptitud, 'ataque' => self::signo($bono + $modAptitud),
            ] : null,
            'rasgosClase' => $rasgosClase,
            'rasgosEspecie' => $rasgosEspecie,
            'idiomas' => $p->idiomas ?? implode(', ', $p->raza->idiomas ?? []),
            'armaduras' => $p->clase->competencias_armadura ?? [],
            'armas' => implode(', ', $p->clase->competencias_armas ?? []),
            'herramientas' => implode(', ', $p->clase->competencias_herramientas ?? []),
            'fecha' => now()->translatedFormat('d \d\e F \d\e Y'),
        ];
    }

    /**
     * Un rasgo puede venir como {nombre, descripcion, nivel} (clase/subclase) o como texto
     * «Nombre: descripción» o solo «Nombre» (especie).
     *
     * @return array{nombre: string, descripcion: string, nivel: int|null, origen: string}
     */
    private static function rasgo(mixed $r, string $origen, ?int $nivelPorDefecto = null): array
    {
        if (is_array($r)) {
            return [
                'nombre' => trim((string) ($r['nombre'] ?? '')),
                'descripcion' => trim((string) ($r['descripcion'] ?? '')),
                'nivel' => isset($r['nivel']) ? (int) $r['nivel'] : $nivelPorDefecto,
                'origen' => $origen,
            ];
        }
        $texto = trim((string) $r);
        if (preg_match('/^([^:]{1,80}):\s*(.+)$/su', $texto, $m)) {
            return ['nombre' => trim($m[1]), 'descripcion' => trim($m[2]), 'nivel' => null, 'origen' => $origen];
        }

        return ['nombre' => $texto, 'descripcion' => '', 'nivel' => null, 'origen' => $origen];
    }
}
