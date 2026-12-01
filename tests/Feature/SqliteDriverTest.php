<?php

use App\Database\ConnectionRepository;
use App\Database\Driver;
use App\Database\EngineFactory;
use App\Database\PdoEngine;

it('browses structure and pages sqlite rows', function () {
    $path = sqliteFixture();
    $engine = PdoEngine::sqlite($path);
    $engine->connect();

    expect($engine->databases())->toBe(['main'])
        ->and($engine->tables('main'))->toBe(['posts']);

    $columns = $engine->columns('posts', 'main');

    expect($columns[0]->name)->toBe('id')
        ->and($columns[0]->primary)->toBeTrue()
        ->and($engine->primaryKey('posts', 'main'))->toBe(['id']);

    $page = $engine->rows('posts', 'main', 1, 50);

    expect($page->total)->toBe(1)
        ->and($page->rows[0]['title'])->toBe('Hello');
});

it('edits sqlite rows by primary key', function () {
    $path = sqliteFixture();
    $engine = PdoEngine::sqlite($path);
    $engine->connect();

    $engine->insert('posts', 'main', ['title' => 'Second', 'body' => 'More']);
    $engine->update('posts', 'main', ['id' => 1], ['title' => 'Updated']);
    $engine->delete('posts', 'main', ['id' => 2]);

    $page = $engine->rows('posts', 'main', 1, 50);

    expect($page->total)->toBe(1)
        ->and($page->rows[0]['title'])->toBe('Updated');
});

it('runs sqlite queries and returns errors', function () {
    $path = sqliteFixture();
    $engine = PdoEngine::sqlite($path);
    $engine->connect();

    $ok = $engine->query('SELECT title FROM posts ORDER BY id');
    $fail = $engine->query('SELECT nope FROM missing');
    $script = $engine->query("SELECT title FROM posts;\nSELECT 2 AS n;");

    expect($ok->ok)->toBeTrue()
        ->and($ok->columns)->toBe(['title'])
        ->and($ok->rows[0]['title'])->toBe('Hello')
        ->and($fail->ok)->toBeFalse()
        ->and($fail->error)->not->toBeNull()
        ->and($script->ok)->toBeTrue()
        ->and($script->rows[0]['n'])->toBe(2)
        ->and($ok->truncated)->toBeFalse();
});

it('caps query results and truncates oversized cells so the query tab cannot exhaust memory', function () {
    $path = sqliteFixture();
    $pdo = new PDO('sqlite:'.$path, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('CREATE TABLE items (id INTEGER PRIMARY KEY, body TEXT NOT NULL, blob TEXT)');
    $insert = $pdo->prepare('INSERT INTO items (body, blob) VALUES (?, ?)');
    $long = str_repeat('x', 4000);
    $binary = "a\0b".str_repeat('y', 100);

    $pdo->beginTransaction();
    for ($i = 0; $i < PdoEngine::QUERY_MAX_ROWS + 100; $i++) {
        $insert->execute([$long, $binary]);
    }
    $pdo->commit();

    $engine = PdoEngine::sqlite($path);
    $engine->connect();
    $result = $engine->query('SELECT id, body, blob FROM items ORDER BY id');

    expect($result->ok)->toBeTrue()
        ->and($result->truncated)->toBeTrue()
        ->and($result->rows)->toHaveCount(PdoEngine::QUERY_MAX_ROWS)
        ->and($result->affectedRows)->toBe(PdoEngine::QUERY_MAX_ROWS)
        ->and($result->rows[0]['body'])->toEndWith('…')
        ->and(strlen((string) $result->rows[0]['body']))->toBe(PdoEngine::QUERY_MAX_CELL_BYTES + strlen('…'))
        ->and($result->rows[0]['blob'])->toBe('(binary '.strlen($binary).' bytes)');
});

it('opens a saved sqlite connection through the factory without storing the path as a password', function () {
    $path = sqliteFixture();
    $connection = app(ConnectionRepository::class)->create([
        'name' => 'Fixture',
        'driver' => Driver::Sqlite->value,
        'database' => $path,
    ], ['password' => null]);

    $engine = app(EngineFactory::class)->open($connection)->engine;
    $page = $engine->rows('posts', 'main', 1, 10);

    expect($page->total)->toBe(1);
});
