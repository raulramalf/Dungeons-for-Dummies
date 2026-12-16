<?php

namespace App\Database;

use Illuminate\Database\Connectors\PostgresConnector;

/**
 * Conector de PostgreSQL que funciona con Neon aunque la libpq de PHP sea antigua.
 *
 * Neon identifica la base por el nombre del servidor (SNI). La libpq que trae el PHP de Vercel
 * (versión 13) y la de muchos PHP de Windows no lo envían, y Neon responde «Endpoint ID is not
 * specified». La alternativa que Neon admite es mandar options=endpoint=<id>: aquí se saca el id
 * del propio host (ep-xxxx de ep-xxxx[-pooler].región.aws.neon.tech) y se añade a la conexión.
 * Con cualquier otro servidor PostgreSQL no cambia nada.
 */
class NeonPostgresConnector extends PostgresConnector
{
    protected function getDsn(array $config)
    {
        $dsn = parent::getDsn($config);

        $endpoint = static::endpointNeon($config['host'] ?? null);

        if ($endpoint === null || str_contains($dsn, 'endpoint=')) {
            return $dsn;
        }

        // Si ya hay options (server_options de Laravel), se añade dentro de las mismas comillas.
        if (preg_match("/;options='(.*)'$/s", $dsn, $m)) {
            return substr($dsn, 0, -strlen($m[0])).";options='endpoint={$endpoint} {$m[1]}'";
        }

        return $dsn.";options='endpoint={$endpoint}'";
    }

    public static function endpointNeon(?string $host): ?string
    {
        if (! is_string($host) || ! preg_match('/^(ep-[a-z0-9-]+?)(-pooler)?\.[^\/]*neon\.tech$/i', trim($host), $m)) {
            return null;
        }

        return strtolower($m[1]);
    }
}
