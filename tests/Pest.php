<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->in('Unit');

/**
 * @return array{host: string, port: int, username: string, password: string}
 */
function mysqlServer(): array
{
    return [
        'host' => env('MYSQL_TEST_HOST', '127.0.0.1'),
        'port' => (int) env('MYSQL_TEST_PORT', 3306),
        'username' => env('MYSQL_TEST_USER', 'root'),
        'password' => env('MYSQL_TEST_PASSWORD', ''),
    ];
}

function mysqlAvailable(): bool
{
    $server = mysqlServer();

    try {
        new PDO(
            sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $server['host'], $server['port']),
            $server['username'],
            $server['password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
        );

        return true;
    } catch (PDOException) {
        return false;
    }
}

function sqliteFixture(string $sql = ''): string
{
    $path = sys_get_temp_dir().'/rowdeck-'.uniqid('', true).'.sqlite';
    $pdo = new PDO('sqlite:'.$path, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('CREATE TABLE posts (id INTEGER PRIMARY KEY, title TEXT NOT NULL, body TEXT)');
    $pdo->exec("INSERT INTO posts (title, body) VALUES ('Hello', 'World')");

    if ($sql !== '') {
        $pdo->exec($sql);
    }

    return $path;
}

/**
 * @return list<array<string, mixed>>
 */
function queryResultRows(Testable $component): array
{
    $rows = $component->viewData('queryRows');

    expect($rows)->toBeArray();

    /** @var list<array<string, mixed>> $rows */
    return $rows;
}
