<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

/**
 * Descarga una imagen de una dirección externa para que la app «Gestor de batalla» pueda usarla.
 *
 * Los avatares de los personajes son direcciones pegadas por el jugador (otro dominio, sin CORS), así que el
 * navegador de la app no puede leerlas. Aquí las descarga el servidor, con estas defensas contra SSRF:
 * solo http(s) en los puertos 80/443, sin credenciales en la dirección, el nombre debe resolver solo a IP públicas
 * (y se fija esa IP al conectar, para que un cambio de DNS no la sustituya), sin seguir redirecciones, solo
 * imágenes de rasgos conocidos (nunca SVG ni HTML) y un tamaño máximo.
 */
class ImagenRemota
{
    public const MAX_BYTES = 5 * 1024 * 1024;

    private const TIPOS = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];

    /** Para pruebas: sustituye la resolución DNS (host → lista de IP). */
    public static ?\Closure $resolutor = null;

    /** @return array{0: string, 1: string}|array{error: string, estado: int} [bytes, tipo] */
    public static function descargar(string $url): array
    {
        $partes = parse_url($url);
        $esquema = strtolower($partes['scheme'] ?? '');
        $host = strtolower($partes['host'] ?? '');

        if (! in_array($esquema, ['http', 'https'], true) || $host === '' || isset($partes['user']) || isset($partes['pass'])) {
            return ['error' => 'Dirección no válida.', 'estado' => 422];
        }
        $puerto = $partes['port'] ?? ($esquema === 'https' ? 443 : 80);
        if (! in_array($puerto, [80, 443], true)) {
            return ['error' => 'Puerto no permitido.', 'estado' => 422];
        }

        $ips = self::publicas($host);
        if (! $ips) {
            return ['error' => 'La dirección no resuelve a un servidor público.', 'estado' => 422];
        }

        // Sin la opción «stream»: con Guzzle 8 el manejador de flujo no admite opciones de cURL (CURLOPT_RESOLVE),
        // y la petición fallaba siempre. El tope de tamaño se aplica mientras descarga, con «progress».
        $ip = str_contains($ips[0], ':') ? "[{$ips[0]}]" : $ips[0];
        try {
            $resp = Http::timeout(8)->connectTimeout(4)->withoutRedirecting()
                ->withHeaders([
                    'Accept' => 'image/png,image/jpeg,image/webp,image/gif,image/*;q=0.8',
                    'User-Agent' => 'Mozilla/5.0 (compatible; GestorDeBatalla/1.0; +https://dungeons-for-dummies.vercel.app)',
                ])
                ->withOptions([
                    'curl' => [CURLOPT_RESOLVE => ["{$host}:{$puerto}:{$ip}"]],
                    'progress' => function ($total, $bajado) {
                        if ($total > self::MAX_BYTES || $bajado > self::MAX_BYTES) {
                            throw new \RuntimeException('demasiado grande');
                        }
                    },
                ])
                ->get($url);
        } catch (\Throwable $e) {
            $grande = str_contains($e->getMessage(), 'demasiado grande');
            return $grande
                ? ['error' => 'La imagen pesa demasiado (máximo 5 MB).', 'estado' => 413]
                : ['error' => 'No se pudo descargar la imagen.', 'estado' => 502];
        }

        if ($resp->status() >= 300 && $resp->status() < 400) {
            return ['error' => 'La imagen redirige a otra dirección (' . $resp->status() . '); usa la dirección final.', 'estado' => 502];
        }
        if (! $resp->successful()) {
            return ['error' => 'La imagen respondió con error ' . $resp->status() . '.', 'estado' => 502];
        }
        $tipo = strtolower(trim(explode(';', (string) $resp->header('Content-Type'))[0]));
        if (! in_array($tipo, self::TIPOS, true)) {
            return ['error' => 'No es una imagen válida (PNG, JPG, WebP o GIF).', 'estado' => 415];
        }

        $cuerpo = $resp->body();
        if (strlen($cuerpo) > self::MAX_BYTES) {
            return ['error' => 'La imagen pesa demasiado (máximo 5 MB).', 'estado' => 413];
        }
        if ($cuerpo === '') {
            return ['error' => 'La imagen está vacía.', 'estado' => 502];
        }

        return [$cuerpo, $tipo];
    }

    /** IP públicas (v4 o v6) a las que resuelve el nombre; vacío si no hay o si alguna es privada o reservada. */
    private static function publicas(string $host): array
    {
        $host = trim($host, '[]'); // IPv6 literal: parse_url lo devuelve entre corchetes
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips = [$host];                                    // una IP literal no se resuelve: se comprueba tal cual
        } else {
            $ips = self::$resolutor ? (self::$resolutor)($host) : self::resolver($host);
        }
        if (! $ips) {
            return [];
        }
        foreach ($ips as $ip) {
            if (! self::esPublica($ip)) {
                return [];
            }
        }

        return array_values($ips);
    }

    /**
     * Las banderas de filter_var no cubren todo: dejan pasar una IPv4 privada metida en una IPv6
     * (::ffff:127.0.0.1, NAT64 64:ff9b::/96, 6to4 2002::/16), CGNAT, multicast y redes de pruebas.
     */
    public static function esPublica(string $ip): bool
    {
        $bin = @inet_pton($ip);
        if ($bin === false) {
            return false;
        }

        // Primero la IPv4 incrustada en una IPv6: PHP 8.3 da por buenas ::ffff:10.0.0.1 y similares, y PHP 8.5
        // rechaza todas (también las públicas). Mirando la IPv4 de dentro, el resultado es el mismo en ambas.
        if (strlen($bin) === 16) {
            // IPv4 incrustada: se comprueba la IPv4 de dentro
            $incrustada = match (true) {
                str_starts_with($bin, str_repeat("\0", 10) . "\xff\xff") => substr($bin, 12, 4), // ::ffff:a.b.c.d
                str_starts_with($bin, str_repeat("\0", 12)) => substr($bin, 12, 4),                 // ::a.b.c.d
                str_starts_with($bin, "\x00\x64\xff\x9b" . str_repeat("\0", 8)) => substr($bin, 12, 4), // NAT64
                str_starts_with($bin, "\x20\x02") => substr($bin, 2, 4),                          // 6to4
                default => null,
            };
            if ($incrustada !== null) {
                return self::esPublica(inet_ntop($incrustada));
            }

        }

        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return false;
        }

        if (strlen($bin) === 16) {
            return ! self::enAlgunaRed($bin, ['ff00::/8', '2001:db8::/32', '2001::/32', '100::/64']);
        }

        return ! self::enAlgunaRed($bin, [
            '100.64.0.0/10', '192.0.0.0/24', '192.0.2.0/24', '198.18.0.0/15',
            '198.51.100.0/24', '203.0.113.0/24', '224.0.0.0/4', '240.0.0.0/4',
        ]);
    }

    private static function enAlgunaRed(string $bin, array $redes): bool
    {
        foreach ($redes as $red) {
            [$base, $bits] = explode('/', $red);
            $baseBin = inet_pton($base);
            if (strlen($baseBin) !== strlen($bin)) {
                continue;
            }
            $bytes = intdiv((int) $bits, 8);
            $resto = (int) $bits % 8;
            if (substr($bin, 0, $bytes) !== substr($baseBin, 0, $bytes)) {
                continue;
            }
            if ($resto === 0) {
                return true;
            }
            $mascara = (0xFF << (8 - $resto)) & 0xFF;
            if ((ord($bin[$bytes]) & $mascara) === (ord($baseBin[$bytes]) & $mascara)) {
                return true;
            }
        }

        return false;
    }

    private static function resolver(string $host): array
    {
        $v4 = @gethostbynamel($host) ?: [];
        $v6 = array_column(@dns_get_record($host, DNS_AAAA) ?: [], 'ipv6');

        return array_merge($v4, $v6);
    }
}
