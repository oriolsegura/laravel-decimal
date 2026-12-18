<?php

declare(strict_types=1);

namespace OriolSegura\Decimal\Tests\Integration\Eloquent;

use Illuminate\Support\Facades\DB;
use Orchestra\Testbench\TestCase;
use PDO;
use RuntimeException;

abstract class DatabaseTestCase extends TestCase
{
    private string $driver;

    protected function setUp(): void
    {
        parent::setUp();

        $pdo            = DB::connection()->getPdo();
        $expectedDriver = $this->driver === 'mariadb' ? 'mysql' : $this->driver;

        self::assertSame($expectedDriver, $pdo->getAttribute(PDO::ATTR_DRIVER_NAME));

        if ($expectedDriver === 'mysql') {
            $version = $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
            self::assertIsString($version);
            self::assertSame($this->driver === 'mariadb', str_contains(strtolower($version), 'mariadb'));
        }
    }

    protected function getEnvironmentSetUp($app): void
    {
        $driver       = getenv('DECIMAL_TEST_DB_DRIVER');
        $this->driver = $driver === false ? 'sqlite' : $driver;

        $connection = match ($this->driver) {
            'sqlite'                    => ['database' => ':memory:'],
            'mysql', 'mariadb', 'pgsql' => $this->serverConfig(),
            default                     => throw new RuntimeException('Unsupported DECIMAL_TEST_DB_DRIVER: ' . $this->driver),
        };

        $app['config']->set('database.default', 'decimal_test');
        $app['config']->set('database.connections.decimal_test', $connection + [
            'driver'  => $this->driver,
            'prefix'  => 'decimal_test_',
            'options' => [PDO::ATTR_STRINGIFY_FETCHES => false],
        ]);
    }

    /** @return array{host: string, port: string, database: non-empty-string, username: string, password: string, charset: string, strict: true} */
    private function serverConfig(): array
    {
        $database = getenv('DECIMAL_TEST_DB_DATABASE');

        if ($database === false || $database === '') {
            throw new RuntimeException('Set DECIMAL_TEST_DB_DATABASE to a dedicated test database.');
        }

        return [
            'host'     => getenv('DECIMAL_TEST_DB_HOST') ?: '127.0.0.1',
            'port'     => getenv('DECIMAL_TEST_DB_PORT') ?: ($this->driver === 'pgsql' ? '5432' : '3306'),
            'database' => $database,
            'username' => getenv('DECIMAL_TEST_DB_USERNAME') ?: 'decimal',
            'password' => (string) getenv('DECIMAL_TEST_DB_PASSWORD'),
            'charset'  => $this->driver === 'pgsql' ? 'utf8' : 'utf8mb4',
            'strict'   => true,
        ];
    }

    protected function usesSqlite(): bool
    {
        return $this->driver === 'sqlite';
    }
}
