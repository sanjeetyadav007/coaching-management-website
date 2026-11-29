<?php

namespace Tests\Unit;

use Pdo\Mysql;
use Tests\TestCase;

/**
 * TiDB Serverless refuses non-TLS connections
 * ("SQLSTATE[HY000] [1105] Connections using insecure transport are
 * prohibited"). PDO MySQL only enables TLS when an SSL attribute is set, so
 * the MySQL connection must ALWAYS resolve ATTR_SSL_CA to a real bundle:
 * explicit DB_SSL_CA first, else the Debian system bundle. These tests load
 * config/database.php fresh under controlled env vars and assert that.
 */
class DatabaseTlsConfigTest extends TestCase
{
    private const BUNDLE = '/etc/ssl/certs/ca-certificates.crt';

    protected function setUp(): void
    {
        parent::setUp();
        $this->unsetSslCaEnv();
    }

    protected function tearDown(): void
    {
        $this->unsetSslCaEnv();
        parent::tearDown();
    }

    private function unsetSslCaEnv(): void
    {
        putenv('DB_SSL_CA');
        putenv('MYSQL_ATTR_SSL_CA');
        unset($_ENV['DB_SSL_CA'], $_ENV['MYSQL_ATTR_SSL_CA']);
    }

    private function setSslCaEnv(string $value): void
    {
        putenv('DB_SSL_CA='.$value);
        $_ENV['DB_SSL_CA'] = $value;
    }

    /** @return array<int, mixed> */
    private function mysqlOptions(): array
    {
        $config = require base_path('config/database.php');

        return $config['connections']['mysql']['options'];
    }

    public function test_mysql_ssl_ca_defaults_to_system_bundle_when_unset(): void
    {
        $this->assertFileExists(self::BUNDLE);

        $options = $this->mysqlOptions();

        $this->assertArrayHasKey(Mysql::ATTR_SSL_CA, $options);
        $this->assertSame(self::BUNDLE, $options[Mysql::ATTR_SSL_CA]);
    }

    public function test_mysql_ssl_ca_falls_back_to_system_bundle_when_empty(): void
    {
        $this->setSslCaEnv('');

        $options = $this->mysqlOptions();

        $this->assertArrayHasKey(Mysql::ATTR_SSL_CA, $options);
        $this->assertSame(self::BUNDLE, $options[Mysql::ATTR_SSL_CA]);
    }

    public function test_mysql_ssl_ca_uses_explicit_env_path_when_set(): void
    {
        $this->setSslCaEnv('/custom/bundle.crt');

        $options = $this->mysqlOptions();

        $this->assertSame('/custom/bundle.crt', $options[Mysql::ATTR_SSL_CA]);
    }

    public function test_mysql_ssl_verify_defaults_to_true(): void
    {
        $options = $this->mysqlOptions();

        $this->assertArrayHasKey(Mysql::ATTR_SSL_VERIFY_SERVER_CERT, $options);
        $this->assertTrue($options[Mysql::ATTR_SSL_VERIFY_SERVER_CERT]);
    }
}
