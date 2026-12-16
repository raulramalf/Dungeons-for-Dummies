<?php

namespace Tests\Unit;

use App\Database\NeonPostgresConnector;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class NeonPostgresConnectorTest extends TestCase
{
    private function dsn(array $config): string
    {
        $metodo = new ReflectionMethod(NeonPostgresConnector::class, 'getDsn');

        return $metodo->invoke(new NeonPostgresConnector, $config + ['database' => 'neondb', 'port' => 5432]);
    }

    public function test_saca_el_endpoint_del_host_de_neon_con_y_sin_pooler(): void
    {
        $this->assertSame('ep-ancient-darkness-bgtalmag', NeonPostgresConnector::endpointNeon('ep-ancient-darkness-bgtalmag-pooler.c-9.eu-central-1.aws.neon.tech'));
        $this->assertSame('ep-ancient-darkness-bgtalmag', NeonPostgresConnector::endpointNeon('ep-ancient-darkness-bgtalmag.c-9.eu-central-1.aws.neon.tech'));
        $this->assertNull(NeonPostgresConnector::endpointNeon('127.0.0.1'));
        $this->assertNull(NeonPostgresConnector::endpointNeon('db.example.com'));
    }

    public function test_anade_options_endpoint_solo_para_neon(): void
    {
        $dsn = $this->dsn(['host' => 'ep-abc-123-pooler.c-9.eu-central-1.aws.neon.tech', 'sslmode' => 'require']);
        $this->assertStringEndsWith(";options='endpoint=ep-abc-123'", $dsn);
        $this->assertStringContainsString('sslmode=require', $dsn);

        $this->assertStringNotContainsString('endpoint=', $this->dsn(['host' => '127.0.0.1']));
    }

    public function test_combina_con_server_options(): void
    {
        $dsn = $this->dsn(['host' => 'ep-abc-123.eu-central-1.aws.neon.tech', 'server_options' => ['statement_timeout' => '5000']]);
        $this->assertStringEndsWith(";options='endpoint=ep-abc-123 -c statement_timeout=5000'", $dsn);
    }
}
