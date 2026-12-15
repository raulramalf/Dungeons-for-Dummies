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

        try {
            $resp = Http::timeout(8)->connectTimeout(4)->withoutRedirecting()
                ->withHeaders(['Accept' => 'image/png,image/jpeg,image/webp,image/gif', 'User-Agent' => 'GestorDeBatalla/1.0'])
                ->withOptions(['stream' => true, 'curl' => [CURLOPT_RESOLVE => ["{$host}:{$puerto}:" . (str_contains($ips[0], ':') ? "[{$ips[0]}]" : $ips[0])]]])
                ->get($url);
        } catch (\Throwable) {
            return ['error' => 'No se pudo descargar la imagen.', 'estado' => 502];
        }

        if (! $resp->successful()) {
            return ['error' => 'La imagen respondió con error ' . $resp->status() . '.', 'estado' => 502];
        }
        $tipo = strtolower(trim(explode(';', (string) $resp->header('Content-Type'))[0]));
        if (! in_array($tipo, self::TIPOS, true)) {
            return ['error' => 'No es una imagen válida (PNG, JPG, WebP o GIF).', 'estado' => 415];
        }

        $cuerpo = '';
        $flujo = $resp->toPsrResponse()->getBody();
        while (! $flujo->eof()) {
            $cuerpo .= $flujo->read(65536);
            if (strlen($cuerpo) > self::MAX_BYTES) {
                return ['error' => 'La imagen pesa demasiado (máximo 5 MB).', 'estado' => 413];
            }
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
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return [];
            }
        }

        return array_values($ips);
    }

    private static function resolver(string $host): array
    {
        $v4 = @gethostbynamel($host) ?: [];
        $v6 = array_column(@dns_get_record($host, DNS_AAAA) ?: [], 'ipv6');

        return array_merge($v4, $v6);
    }
}
