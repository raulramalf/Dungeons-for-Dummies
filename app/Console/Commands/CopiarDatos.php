<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Copia todos los datos de la base antigua (la conexión «origen», normalmente el MySQL de Railway)
 * a la base actual (la conexión por defecto, normalmente PostgreSQL en Neon).
 *
 * - Solo LEE del origen: nunca lo modifica.
 * - El destino tiene que estar ya migrado (php artisan migrate) y vacío (o usar --vaciar).
 * - Primero revisa todas las filas; si encuentra algo que no se puede copiar tal cual
 *   (JSON roto, fecha 0000-00-00 en una columna obligatoria...), no escribe nada y lo explica.
 * - Convierte lo que cambia entre MySQL y PostgreSQL: 0/1 → booleanos, fechas 0000-00-00 → NULL.
 * - Al terminar reajusta los contadores de ID y compara el número de filas tabla a tabla.
 */
class CopiarDatos extends Command
{
    protected $signature = 'datos:copiar
                            {--simular : Solo revisa y cuenta, no escribe nada}
                            {--vaciar : Vacía antes las tablas del destino que ya tengan filas}';

    protected $description = 'Copia los datos de la base antigua (ORIGEN_DB_URL) a la base actual';

    /** Tablas de infraestructura que no tiene sentido copiar. */
    private const OMITIR = ['migrations', 'cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs'];

    private const LOTE = 200;

    /**
     * Claves foráneas que forman un ciclo (p. ej. carpetas_enemigos.boss_id → enemigos y
     * enemigos.carpeta_id → carpetas_enemigos): se insertan vacías y se rellenan al final.
     *
     * @var array<string, list<string>> tabla => tablas referenciadas que se aplazan
     */
    private array $aplazadas = [];

    public function handle(): int
    {
        if (blank(config('database.connections.origen.url'))) {
            $this->error('Falta ORIGEN_DB_URL en el .env: la URL de la base antigua, p. ej. mysql://usuario:clave@host:puerto/base');

            return self::FAILURE;
        }

        $origen = DB::connection('origen');
        $destino = DB::connection();

        try {
            $origen->getPdo();
            $destino->getPdo();
        } catch (Throwable $e) {
            $this->error('No se pudo conectar: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("Origen:  {$origen->getDriverName()} · {$origen->getDatabaseName()}");
        $this->info("Destino: {$destino->getDriverName()} · {$destino->getDatabaseName()}");

        if (! $destino->getSchemaBuilder()->hasTable('migrations')) {
            $this->error('El destino no está migrado. Ejecuta antes: php artisan migrate --force');

            return self::FAILURE;
        }

        $tablasOrigen = $this->tablas($origen);
        $tablasDestino = $this->tablas($destino);

        foreach (array_diff($tablasOrigen, $tablasDestino) as $sobra) {
            $this->warn("La tabla «{$sobra}» existe en el origen pero no en el destino: se omite.");
        }

        $tablas = $this->ordenarPorDependencias($destino, array_values(array_intersect($tablasDestino, $tablasOrigen)));

        // 1) Revisión completa, sin escribir nada.
        $planes = [];
        $problemas = [];
        $ocupadas = [];

        foreach ($tablas as $tabla) {
            $plan = $this->planificar($origen, $destino, $tabla, $problemas);
            $plan['aplazar'] = $this->columnasAplazadas($destino, $tabla, $plan, $problemas);
            $plan['filas'] = 0;

            foreach ($this->leer($origen, $tabla, $plan) as $fila) {
                $plan['filas']++;
                $this->convertir($fila, $plan, $tabla, $problemas);
            }

            if ($destino->table($tabla)->exists()) {
                $ocupadas[] = $tabla;
            }

            $planes[$tabla] = $plan;
        }

        $this->table(['Tabla', 'Filas en el origen'], array_map(fn ($t) => [$t, $planes[$t]['filas']], $tablas));

        if ($ocupadas && ! $this->option('vaciar')) {
            $problemas[] = 'El destino ya tiene datos en: '.implode(', ', $ocupadas).'. Usa --vaciar para borrarlos antes de copiar.';
        }

        if ($problemas) {
            $this->error('Se encontraron '.count($problemas).' problema(s); no se ha escrito nada:');
            foreach (array_slice($problemas, 0, 50) as $p) {
                $this->line(' - '.$p);
            }
            if (count($problemas) > 50) {
                $this->line(' … y '.(count($problemas) - 50).' más.');
            }

            return self::FAILURE;
        }

        if ($this->option('simular')) {
            $this->info('Simulación correcta: todo se puede copiar. Repite sin --simular para copiar de verdad.');

            return self::SUCCESS;
        }

        // 2) Copia real, en una sola transacción: o se copia todo o nada.
        $destino->transaction(function () use ($origen, $destino, $tablas, $planes, $ocupadas) {
            if ($ocupadas) {
                $this->vaciar($destino, $tablas);
            }

            $pendientes = [];

            foreach ($tablas as $tabla) {
                $plan = $planes[$tabla];
                $lote = [];
                $ignorar = [];

                foreach ($this->leer($origen, $tabla, $plan) as $fila) {
                    $convertida = $this->convertir($fila, $plan, $tabla, $ignorar);

                    foreach ($plan['aplazar'] as $columna) {
                        if ($convertida[$columna] !== null) {
                            $pendientes[] = [$tabla, $convertida['id'], $columna, $convertida[$columna]];
                            $convertida[$columna] = null;
                        }
                    }

                    $lote[] = $convertida;

                    if (count($lote) >= self::LOTE) {
                        $destino->table($tabla)->insert($lote);
                        $lote = [];
                    }
                }

                if ($lote) {
                    $destino->table($tabla)->insert($lote);
                }

                $this->line("  · {$tabla}: {$plan['filas']} filas");
            }

            foreach ($pendientes as [$tabla, $id, $columna, $valor]) {
                $destino->table($tabla)->where('id', $id)->update([$columna => $valor]);
            }

            $this->reajustarContadores($destino, $tablas);
        });

        // 3) Comprobación: mismas filas en las dos bases.
        $distintas = [];
        foreach ($tablas as $tabla) {
            $n = $destino->table($tabla)->count();
            if ($n !== $planes[$tabla]['filas']) {
                $distintas[] = "{$tabla}: origen {$planes[$tabla]['filas']}, destino {$n}";
            }
        }

        if ($distintas) {
            $this->error('El número de filas no coincide en: '.implode('; ', $distintas));

            return self::FAILURE;
        }

        $this->info('Copia terminada: '.count($tablas).' tablas, mismas filas en origen y destino.');

        return self::SUCCESS;
    }

    /** @return list<string> */
    private function tablas(Connection $conexion): array
    {
        $tablas = $conexion->getSchemaBuilder()->getTableListing(schemaQualified: false);

        return array_values(array_diff($tablas, self::OMITIR));
    }

    /**
     * Ordena las tablas para que cada una vaya después de las que referencia (claves foráneas),
     * así no hace falta desactivar restricciones (en Neon no se puede).
     *
     * @param  list<string>  $tablas
     * @return list<string>
     */
    private function ordenarPorDependencias(Connection $conexion, array $tablas): array
    {
        $esquema = $conexion->getSchemaBuilder();
        $depende = [];

        foreach ($tablas as $tabla) {
            $depende[$tabla] = collect($esquema->getForeignKeys($tabla))
                ->pluck('foreign_table')
                ->filter(fn ($t) => $t !== $tabla && in_array($t, $tablas, true))
                ->unique()->values()->all();
        }

        $orden = [];
        $visitando = [];
        $visitar = function (string $tabla) use (&$visitar, &$orden, &$visitando, $depende) {
            if (in_array($tabla, $orden, true)) {
                return;
            }
            $visitando[$tabla] = true;
            foreach ($depende[$tabla] as $padre) {
                if (isset($visitando[$padre]) && ! in_array($padre, $orden, true)) {
                    // Ciclo: $padre todavía no está insertado cuando toque $tabla.
                    $this->aplazadas[$tabla][] = $padre;

                    continue;
                }
                $visitar($padre);
            }
            $orden[] = $tabla;
        };

        sort($tablas);
        foreach ($tablas as $tabla) {
            $visitar($tabla);
        }

        return $orden;
    }

    /** Qué columnas se copian y cómo se convierte cada una. */
    private function planificar(Connection $origen, Connection $destino, string $tabla, array &$problemas): array
    {
        $colsOrigen = collect($origen->getSchemaBuilder()->getColumns($tabla))->keyBy('name');
        $colsDestino = collect($destino->getSchemaBuilder()->getColumns($tabla))->keyBy('name');

        $columnas = [];
        foreach ($colsDestino as $nombre => $col) {
            if (! $colsOrigen->has($nombre)) {
                if (! $col['nullable'] && $col['default'] === null && ! $col['auto_increment']) {
                    $problemas[] = "{$tabla}.{$nombre}: es obligatoria en el destino y no existe en el origen.";
                }

                continue;
            }

            $tipo = strtolower((string) $col['type_name']);
            $columnas[$nombre] = [
                'tipo' => match (true) {
                    in_array($tipo, ['bool', 'boolean'], true) => 'bool',
                    in_array($tipo, ['json', 'jsonb'], true) => 'json',
                    str_contains($tipo, 'date') || str_contains($tipo, 'time') => 'fecha',
                    default => 'otro',
                },
                'nullable' => (bool) $col['nullable'],
            ];
        }

        foreach ($colsOrigen->keys()->diff($colsDestino->keys()) as $sobra) {
            $this->warn("{$tabla}.{$sobra} no existe en el destino: no se copia.");
        }

        return [
            'columnas' => $columnas,
            'orden' => $colsOrigen->has('id') ? 'id' : array_key_first($columnas),
        ];
    }

    /** @return list<string> columnas de la tabla que se insertan vacías y se rellenan al final */
    private function columnasAplazadas(Connection $destino, string $tabla, array $plan, array &$problemas): array
    {
        if (empty($this->aplazadas[$tabla])) {
            return [];
        }

        $columnas = collect($destino->getSchemaBuilder()->getForeignKeys($tabla))
            ->filter(fn ($fk) => in_array($fk['foreign_table'], $this->aplazadas[$tabla], true))
            ->flatMap(fn ($fk) => $fk['columns'])
            ->filter(fn ($c) => isset($plan['columnas'][$c]))
            ->unique()->values()->all();

        foreach ($columnas as $columna) {
            if (! $plan['columnas'][$columna]['nullable'] || ! isset($plan['columnas']['id'])) {
                $problemas[] = "{$tabla}.{$columna}: forma un ciclo de claves foráneas y no admite vacío; no se puede copiar en orden.";
            }
        }

        return $columnas;
    }

    private function leer(Connection $origen, string $tabla, array $plan): iterable
    {
        $consulta = $origen->table($tabla)->select(array_keys($plan['columnas']));

        if ($plan['orden'] !== null) {
            $consulta->orderBy($plan['orden']);
        }

        return $consulta->cursor();
    }

    /** Convierte una fila del origen al formato del destino y anota lo que no se pueda copiar. */
    private function convertir(object $fila, array $plan, string $tabla, array &$problemas): array
    {
        $salida = [];
        $id = isset($fila->id) ? " (id {$fila->id})" : '';

        foreach ($plan['columnas'] as $nombre => $col) {
            $valor = $fila->{$nombre};

            if ($valor !== null) {
                switch ($col['tipo']) {
                    case 'bool':
                        $valor = (bool) (int) $valor;
                        break;
                    case 'json':
                        if (is_string($valor)) {
                            json_decode($valor);
                            if (json_last_error() !== JSON_ERROR_NONE) {
                                $problemas[] = "{$tabla}.{$nombre}{$id}: JSON no válido («".Str::limit($valor, 40).'»).';
                            }
                        }
                        break;
                    case 'fecha':
                        if (is_string($valor) && str_starts_with($valor, '0000-00-00')) {
                            $valor = null;
                        }
                        break;
                }
            }

            if ($valor === null && ! $col['nullable']) {
                $problemas[] = "{$tabla}.{$nombre}{$id}: está vacía pero en el destino es obligatoria.";
            }

            $salida[$nombre] = $valor;
        }

        return $salida;
    }

    /** @param  list<string>  $tablas */
    private function vaciar(Connection $destino, array $tablas): void
    {
        if ($destino->getDriverName() === 'pgsql') {
            $lista = implode(', ', array_map(fn ($t) => $destino->getQueryGrammar()->wrapTable($t), $tablas));
            $destino->statement("TRUNCATE {$lista} RESTART IDENTITY CASCADE");

            return;
        }

        foreach (array_reverse($tablas) as $tabla) {
            $destino->table($tabla)->delete();
        }
    }

    /**
     * Tras insertar con los ID originales, el siguiente ID automático tiene que continuar
     * desde el mayor copiado; si no, crear un registro nuevo daría «ID duplicado».
     *
     * @param  list<string>  $tablas
     */
    private function reajustarContadores(Connection $destino, array $tablas): void
    {
        if ($destino->getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($tablas as $tabla) {
            foreach ($destino->getSchemaBuilder()->getColumns($tabla) as $col) {
                if (! $col['auto_increment']) {
                    continue;
                }

                $secuencia = $destino->selectOne('select pg_get_serial_sequence(?, ?) as s', [$tabla, $col['name']])->s ?? null;

                if ($secuencia) {
                    $columna = $destino->getQueryGrammar()->wrap($col['name']);
                    $destino->statement(
                        "select setval(?, coalesce((select max({$columna}) from ".$destino->getQueryGrammar()->wrapTable($tabla).'), 0) + 1, false)',
                        [$secuencia]
                    );
                }
            }
        }
    }
}
