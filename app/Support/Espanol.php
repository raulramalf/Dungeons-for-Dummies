<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Deja en español y en metros los datos importados (la API original viene en inglés y en pies).
 * Se puede ejecutar varias veces: solo cambia lo que siga en inglés o en pies.
 */
class Espanol
{
    private const RASGOS = [
        'Draconic Ancestry' => 'Linaje dracónico', 'Breath Weapon' => 'Arma de aliento', 'Damage Resistance' => 'Resistencia al daño',
        'Darkvision' => 'Visión en la oscuridad', 'Dwarven Resilience' => 'Resiliencia enana', 'Stonecunning' => 'Afinidad con la piedra',
        'Dwarven Combat Training' => 'Entrenamiento de combate enano', 'Tool Proficiency' => 'Competencia con herramientas',
        'Fey Ancestry' => 'Linaje feérico', 'Trance' => 'Trance', 'Keen Senses' => 'Sentidos agudos', 'Gnome Cunning' => 'Astucia gnoma',
        'Skill Versatility' => 'Versatilidad en habilidades', 'Savage Attacks' => 'Ataques salvajes', 'Relentless Endurance' => 'Aguante incansable',
        'Menacing' => 'Amenazador', 'Brave' => 'Valiente', 'Halfling Nimbleness' => 'Agilidad de mediano', 'Lucky' => 'Afortunado',
        'Hellish Resistance' => 'Resistencia infernal', 'Infernal Legacy' => 'Legado infernal',
    ];

    private const IDIOMAS = [
        'Common' => 'Común', 'Draconic' => 'Dracónico', 'Dwarvish' => 'Enano', 'Elvish' => 'Élfico',
        'Gnomish' => 'Gnomo', 'Orc' => 'Orco', 'Halfling' => 'Mediano',
    ];

    private const TAMANOS = ['Small' => 'Pequeño', 'Medium' => 'Mediano', 'Large' => 'Grande'];

    private const ATRIBUTOS = [
        'STR' => 'Fuerza', 'DEX' => 'Destreza', 'CON' => 'Constitucion',
        'INT' => 'Inteligencia', 'WIS' => 'Sabiduria', 'CHA' => 'Carisma',
    ];

    private const ARMADURAS = [
        'Light Armor' => ['Ligeras'], 'Medium Armor' => ['Medias'], 'Heavy Armor' => ['Pesadas'],
        'All armor' => ['Ligeras', 'Medias', 'Pesadas'], 'Shields' => ['Escudos'],
    ];

    private const ARMAS = [
        'Simple Weapons' => 'Armas simples', 'Martial Weapons' => 'Armas marciales', 'Longswords' => 'Espadas largas',
        'Rapiers' => 'Estoques', 'Shortswords' => 'Espadas cortas', 'Hand crossbows' => 'Ballestas de mano', 'Clubs' => 'Garrotes',
        'Daggers' => 'Dagas', 'Javelins' => 'Jabalinas', 'Maces' => 'Mazas', 'Quarterstaffs' => 'Bastones', 'Sickles' => 'Hoces',
        'Spears' => 'Lanzas', 'Darts' => 'Dardos', 'Slings' => 'Hondas', 'Scimitars' => 'Cimitarras', 'Crossbows, light' => 'Ballestas ligeras',
    ];

    private const HERRAMIENTAS = ['Herbalism Kit' => 'Útiles de herborista', "Thieves' Tools" => 'Herramientas de ladrón'];

    public static function aplicar(): void
    {
        self::velocidades();
        self::razas();
        self::clases();
        self::conjuros();
    }

    /** Pies → metros (5 pies = 1,5 m). Ninguna velocidad real en metros llega a 20, así que eso son pies. */
    private static function velocidades(): void
    {
        foreach (['razas', 'estadisticas'] as $tabla) {
            DB::table($tabla)->where('velocidad', '>=', 20)->update(['velocidad' => DB::raw('ROUND(velocidad * 0.3, 1)')]);
        }
    }

    private static function razas(): void
    {
        foreach (DB::table('razas')->whereNull('estado')->get() as $raza) {
            $cambios = [];
            foreach (['rasgos' => self::RASGOS, 'idiomas' => self::IDIOMAS] as $columna => $mapa) {
                $lista = json_decode((string) $raza->$columna, true);
                if (is_array($lista) && array_is_list($lista)) {
                    $cambios[$columna] = json_encode(array_map(fn ($v) => is_string($v) ? ($mapa[$v] ?? $v) : $v, $lista), JSON_UNESCAPED_UNICODE);
                }
            }
            $cambios['tamaño'] = self::TAMANOS[$raza->{'tamaño'}] ?? $raza->{'tamaño'};
            DB::table('razas')->where('id', $raza->id)->update($cambios);
        }
    }

    /** La API mezcla armaduras, armas y salvaciones en una sola lista de objetos en inglés. */
    private static function clases(): void
    {
        foreach (DB::table('clases')->whereNull('estado')->get() as $clase) {
            $armadura = json_decode((string) $clase->competencias_armadura, true) ?: [];
            $cambios = ['habilidad_principal' => self::ATRIBUTOS[$clase->habilidad_principal] ?? $clase->habilidad_principal];

            if (is_array($armadura[0] ?? null)) {
                $grupos = ['competencias_armadura' => [], 'competencias_armas' => [], 'competencias_herramientas' => [], 'tiradas_salvacion' => []];
                foreach (array_column($armadura, 'name') as $nombre) {
                    if (str_starts_with($nombre, 'Saving Throw: ')) {
                        $sigla = substr($nombre, -3);
                        $grupos['tiradas_salvacion'][] = self::ATRIBUTOS[$sigla] ?? $sigla;
                    } elseif (isset(self::ARMADURAS[$nombre])) {
                        array_push($grupos['competencias_armadura'], ...self::ARMADURAS[$nombre]);
                    } elseif (isset(self::HERRAMIENTAS[$nombre])) {
                        $grupos['competencias_herramientas'][] = self::HERRAMIENTAS[$nombre];
                    } else {
                        $grupos['competencias_armas'][] = self::ARMAS[$nombre] ?? $nombre;
                    }
                }
                foreach ($grupos as $columna => $lista) {
                    $cambios[$columna] = json_encode($lista, JSON_UNESCAPED_UNICODE);
                }
            }
            DB::table('clases')->where('id', $clase->id)->update($cambios);
        }
    }

    /** «60 pies (18 m)» → «18 m». */
    private static function conjuros(): void
    {
        foreach (DB::table('conjuros')->where('alcance', 'like', '%(%m)')->get(['id', 'alcance']) as $conjuro) {
            if (preg_match('/^[\d.,]+ (?:pies|milla)s? \((.+)\)$/u', $conjuro->alcance, $m)) {
                DB::table('conjuros')->where('id', $conjuro->id)->update(['alcance' => preg_replace('/(\d)\.(\d)/', '$1,$2', $m[1])]);
            }
        }
    }
}
