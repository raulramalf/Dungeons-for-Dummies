<?php

namespace Tests\Unit;

use App\Support\ImagenRemota;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Hallazgo S-05: el filtro SSRF bloquea IPv4 privadas incrustadas en IPv6 y redes especiales. */
class ImagenRemotaIpTest extends TestCase
{
    /** @return array<string, array{string, bool}> */
    public static function ips(): array
    {
        return [
            'pública v4' => ['8.8.8.8', true],
            'pública v6' => ['2606:4700:4700::1111', true],
            'pública mapeada' => ['::ffff:8.8.8.8', true],
            'loopback' => ['127.0.0.1', false],
            'metadatos' => ['169.254.169.254', false],
            'CGNAT' => ['100.64.0.1', false],
            'loopback mapeado' => ['::ffff:127.0.0.1', false],
            'loopback mapeado hex' => ['::ffff:7f00:1', false],
            'NAT64 a loopback' => ['64:ff9b::7f00:1', false],
            '6to4 a loopback' => ['2002:7f00:1::', false],
            'pruebas' => ['198.18.0.1', false],
            'multicast v4' => ['224.0.0.1', false],
            'multicast v6' => ['ff02::1', false],
            'documentación v6' => ['2001:db8::1', false],
            'privada 10/8' => ['10.0.0.1', false],
            'ULA v6' => ['fd00::1', false],
        ];
    }

    #[DataProvider('ips')]
    public function test_clasifica_la_ip(string $ip, bool $publica): void
    {
        $this->assertSame($publica, ImagenRemota::esPublica($ip));
    }
}
