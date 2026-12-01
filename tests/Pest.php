<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function (): void {
        $this->withoutVite();
    })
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
 * @return list<string>
 */
function markTags(string $html): array
{
    preg_match_all('/<svg\b[^>]*\bdata-rowdeck-mark(?:="[^"]*")?[^>]*>/i', $html, $matches);

    return $matches[0];
}

function markSize(string $tag): int
{
    preg_match('/\bwidth="(\d+)"/', $tag, $width);
    preg_match('/\bheight="(\d+)"/', $tag, $height);

    expect($width[1] ?? null)->not->toBeNull()
        ->and($height[1] ?? null)->not->toBeNull()
        ->and((int) $width[1])->toBe((int) $height[1])
        ->and((int) $width[1])->toBeLessThanOrEqual(28)
        ->and((int) $width[1])->toBeGreaterThanOrEqual(16);

    return (int) $width[1];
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
