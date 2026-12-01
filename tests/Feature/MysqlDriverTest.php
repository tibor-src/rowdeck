<?php

use App\Database\ConnectionRepository;
use App\Database\Driver;
use App\Database\EngineFactory;
use App\Database\PdoEngine;
use App\Database\SecretVault;

beforeEach(function () {
    if (! mysqlAvailable()) {
        $this->markTestSkipped('MySQL is not available.');
    }
});

it('browses, edits, and queries a mysql database', function () {
    $server = mysqlServer();
    $database = 'rowdeck_test_'.bin2hex(random_bytes(4));
    $admin = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $server['host'], $server['port']),
        $server['username'],
        $server['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
    );
    $admin->exec('CREATE DATABASE `'.$database.'`');

    try {
        $engine = PdoEngine::mysql($server['host'], $server['port'], $server['username'], $server['password'], $database);
        $engine->connect();
        $engine->query('CREATE TABLE posts (id INT PRIMARY KEY AUTO_INCREMENT, title VARCHAR(255) NOT NULL, body TEXT NULL)');
        $engine->insert('posts', $database, ['title' => 'Hello', 'body' => 'World']);

        expect($engine->databases())->toContain($database)
            ->and($engine->tables($database))->toBe(['posts'])
            ->and($engine->primaryKey('posts', $database))->toBe(['id']);

        $page = $engine->rows('posts', $database, 1, 10);
        expect($page->total)->toBe(1)->and($page->rows[0]['title'])->toBe('Hello');

        $engine->update('posts', $database, ['id' => 1], ['title' => 'Updated']);
        $engine->insert('posts', $database, ['title' => 'Second', 'body' => null]);
        $engine->delete('posts', $database, ['id' => 2]);

        $select = $engine->query('SELECT title FROM posts');
        $fail = $engine->query('SELECT nope FROM missing');

        expect($engine->rows('posts', $database, 1, 10)->rows[0]['title'])->toBe('Updated')
            ->and($select->ok)->toBeTrue()
            ->and($fail->ok)->toBeFalse()
            ->and($fail->error)->not->toBeNull();
    } finally {
        $admin->exec('DROP DATABASE `'.$database.'`');
    }
});

it('opens a saved mysql connection using encrypted credentials', function () {
    $server = mysqlServer();
    $database = 'rowdeck_saved_'.bin2hex(random_bytes(4));
    $admin = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $server['host'], $server['port']),
        $server['username'],
        $server['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
    );
    $admin->exec('CREATE DATABASE `'.$database.'`');
    $admin->exec('CREATE TABLE `'.$database.'`.items (id INT PRIMARY KEY AUTO_INCREMENT, name VARCHAR(50) NOT NULL)');
    $admin->exec("INSERT INTO `{$database}`.items (name) VALUES ('alpha')");

    try {
        $connection = app(ConnectionRepository::class)->create([
            'name' => 'Herd MySQL',
            'driver' => Driver::Mysql->value,
            'host' => $server['host'],
            'port' => $server['port'],
            'database' => $database,
            'username' => $server['username'],
        ], ['password' => $server['password']]);

        expect($connection->encrypted_secrets)->not->toContain($server['password'] !== '' ? $server['password'] : 'nope');

        $engine = app(EngineFactory::class)->open($connection)->engine;
        $page = $engine->rows('items', $database, 1, 10);

        expect($page->rows[0]['name'])->toBe('alpha');
        expect(app(SecretVault::class)->decrypt((string) $connection->getRawOriginal('encrypted_secrets'))['password'])->toBe($server['password']);
    } finally {
        $admin->exec('DROP DATABASE `'.$database.'`');
    }
});

it('runs queries against the selected mysql database instead of the connection default', function () {
    $server = mysqlServer();
    $default = 'rowdeck_query_default_'.bin2hex(random_bytes(4));
    $selected = 'rowdeck_query_selected_'.bin2hex(random_bytes(4));
    $admin = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $server['host'], $server['port']),
        $server['username'],
        $server['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
    );
    $admin->exec('CREATE DATABASE `'.$default.'`');
    $admin->exec('CREATE DATABASE `'.$selected.'`');
    $admin->exec('CREATE TABLE `'.$default.'`.from_default (id INT PRIMARY KEY, name VARCHAR(50) NOT NULL)');
    $admin->exec('CREATE TABLE `'.$selected.'`.from_selected (id INT PRIMARY KEY, name VARCHAR(50) NOT NULL)');
    $admin->exec("INSERT INTO `{$default}`.from_default (id, name) VALUES (1, 'default-row')");
    $admin->exec("INSERT INTO `{$selected}`.from_selected (id, name) VALUES (1, 'selected-row')");

    try {
        $engine = PdoEngine::mysql($server['host'], $server['port'], $server['username'], $server['password'], $default);
        $engine->connect();

        $againstDefault = $engine->query('SELECT name FROM from_selected');
        $againstSelected = $engine->query('SELECT name FROM from_selected', $selected);
        $databaseName = $engine->query('SELECT DATABASE() AS db', $selected);

        expect($againstDefault->ok)->toBeFalse()
            ->and($againstSelected->ok)->toBeTrue()
            ->and($againstSelected->rows[0]['name'])->toBe('selected-row')
            ->and($databaseName->ok)->toBeTrue()
            ->and($databaseName->rows[0]['db'])->toBe($selected);

        $bare = PdoEngine::mysql($server['host'], $server['port'], $server['username'], $server['password'], null);
        $bare->connect();
        $fromBare = $bare->query('SELECT name FROM from_selected', $selected);

        expect($fromBare->ok)->toBeTrue()
            ->and($fromBare->rows[0]['name'])->toBe('selected-row');
    } finally {
        $admin->exec('DROP DATABASE `'.$default.'`');
        $admin->exec('DROP DATABASE `'.$selected.'`');
    }
});

it('runs a use plus select script against mysql', function () {
    $server = mysqlServer();
    $ignored = 'rowdeck_use_ignored_'.bin2hex(random_bytes(4));
    $carf = 'rowdeck_use_carf_'.bin2hex(random_bytes(4));
    $admin = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $server['host'], $server['port']),
        $server['username'],
        $server['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
    );
    $admin->exec('CREATE DATABASE `'.$ignored.'`');
    $admin->exec('CREATE DATABASE `'.$carf.'`');
    $admin->exec('CREATE TABLE `'.$carf.'`.accounts (id INT PRIMARY KEY, name VARCHAR(50) NOT NULL)');
    $admin->exec("INSERT INTO `{$carf}`.accounts (id, name) VALUES (1, 'acct')");

    try {
        $engine = PdoEngine::mysql($server['host'], $server['port'], $server['username'], $server['password'], $ignored);
        $engine->connect();

        $script = "use {$carf};\nselect * from accounts;";
        $result = $engine->query($script);

        expect($result->ok)->toBeTrue()
            ->and($result->error)->toBeNull()
            ->and($result->columns)->toBe(['id', 'name'])
            ->and($result->rows[0]['name'])->toBe('acct');
    } finally {
        $admin->exec('DROP DATABASE `'.$ignored.'`');
        $admin->exec('DROP DATABASE `'.$carf.'`');
    }
});
