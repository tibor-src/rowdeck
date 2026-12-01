<?php

use App\Database\ConnectionRepository;
use App\Database\Driver;
use App\Database\PdoEngine;
use App\Database\SqlStatements;
use App\Livewire\Workspace;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleRequests\HandleRequests;

it('caps unbounded select star results so the query tab does not http 500', function () {
    $path = sqliteFixture();
    $pdo = new PDO('sqlite:'.$path, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('CREATE TABLE items (id INTEGER PRIMARY KEY, body TEXT NOT NULL)');
    $insert = $pdo->prepare('INSERT INTO items (body) VALUES (?)');
    $long = str_repeat('x', 4000);

    $pdo->beginTransaction();
    for ($i = 0; $i < 600; $i++) {
        $insert->execute([$long]);
    }
    $pdo->commit();

    $connection = app(ConnectionRepository::class)->create([
        'name' => 'Fixture',
        'driver' => 'sqlite',
        'database' => $path,
    ], []);

    $component = Livewire::test(Workspace::class)
        ->call('connect', $connection->id)
        ->set('tab', 'query')
        ->set('sql', 'SELECT * FROM items')
        ->call('runQuery')
        ->assertSet('queryError', null)
        ->assertSet('queryTruncated', true)
        ->assertSet('queryAffected', PdoEngine::QUERY_MAX_ROWS)
        ->assertSeeHtml('data-query-truncated');

    expect(queryResultRows($component))->toHaveCount(PdoEngine::QUERY_MAX_ROWS)
        ->and($component->html())->not->toContain(str_repeat('x', 4000));
});

it('splits a use plus select script so mysql does not 1064 on the whole string', function () {
    expect(SqlStatements::split("use carf;\nselect * from accounts;"))->toBe([
        'use carf',
        'select * from accounts',
    ]);
});

it('runs a use plus select script against mysql without 1064', function () {
    if (! mysqlAvailable()) {
        $this->markTestSkipped('MySQL is not available.');
    }

    $server = mysqlServer();
    $ignored = 'rowdeck_qt_ignored_'.bin2hex(random_bytes(4));
    $carf = 'rowdeck_qt_carf_'.bin2hex(random_bytes(4));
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
        $connection = app(ConnectionRepository::class)->create([
            'name' => 'Herd MySQL',
            'driver' => Driver::Mysql->value,
            'host' => $server['host'],
            'port' => $server['port'],
            'database' => $ignored,
            'username' => $server['username'],
        ], ['password' => $server['password']]);

        $component = Livewire::test(Workspace::class)
            ->call('connect', $connection->id)
            ->call('selectDatabase', $ignored)
            ->set('tab', 'query')
            ->set('sql', "use {$carf};\nselect * from accounts;")
            ->call('runQuery')
            ->assertSet('queryError', null);

        expect(queryResultRows($component)[0]['name'] ?? null)->toBe('acct');
    } finally {
        $admin->exec('DROP DATABASE `'.$ignored.'`');
        $admin->exec('DROP DATABASE `'.$carf.'`');
    }
});

it('runs the query tab against the selected database not the connection default', function () {
    if (! mysqlAvailable()) {
        $this->markTestSkipped('MySQL is not available.');
    }

    $server = mysqlServer();
    $ignored = 'rowdeck_qt_conn_'.bin2hex(random_bytes(4));
    $selected = 'rowdeck_qt_sel_'.bin2hex(random_bytes(4));
    $admin = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $server['host'], $server['port']),
        $server['username'],
        $server['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
    );
    $admin->exec('CREATE DATABASE `'.$ignored.'`');
    $admin->exec('CREATE DATABASE `'.$selected.'`');
    $admin->exec('CREATE TABLE `'.$ignored.'`.ignored_items (id INT PRIMARY KEY, name VARCHAR(50) NOT NULL)');
    $admin->exec('CREATE TABLE `'.$selected.'`.selected_items (id INT PRIMARY KEY, name VARCHAR(50) NOT NULL)');
    $admin->exec("INSERT INTO `{$ignored}`.ignored_items (id, name) VALUES (1, 'ignored-row')");
    $admin->exec("INSERT INTO `{$selected}`.selected_items (id, name) VALUES (1, 'selected-row')");

    try {
        $connection = app(ConnectionRepository::class)->create([
            'name' => 'Herd MySQL',
            'driver' => Driver::Mysql->value,
            'host' => $server['host'],
            'port' => $server['port'],
            'database' => $ignored,
            'username' => $server['username'],
        ], ['password' => $server['password']]);

        $component = Livewire::test(Workspace::class)
            ->call('connect', $connection->id)
            ->call('selectDatabase', $selected)
            ->set('tab', 'query')
            ->set('sql', 'SELECT name FROM selected_items')
            ->call('runQuery')
            ->assertSet('queryError', null);

        expect(queryResultRows($component)[0]['name'] ?? null)->toBe('selected-row');

        $component
            ->set('sql', 'SELECT DATABASE() AS db')
            ->call('runQuery')
            ->assertSet('queryError', null);

        expect(queryResultRows($component)[0]['db'] ?? null)->toBe($selected);
    } finally {
        $admin->exec('DROP DATABASE `'.$ignored.'`');
        $admin->exec('DROP DATABASE `'.$selected.'`');
    }
});

it('does not put query rows in the livewire snapshot so a second query or browse cannot 500', function () {
    $path = sqliteFixture();
    $pdo = new PDO('sqlite:'.$path, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('CREATE TABLE items (id INTEGER PRIMARY KEY, body TEXT NOT NULL)');
    $insert = $pdo->prepare('INSERT INTO items (body) VALUES (?)');
    $long = str_repeat('x', 4000);

    $pdo->beginTransaction();
    for ($i = 0; $i < 600; $i++) {
        $insert->execute([$long]);
    }
    $pdo->commit();

    $connection = app(ConnectionRepository::class)->create([
        'name' => 'Fixture',
        'driver' => 'sqlite',
        'database' => $path,
    ], []);

    $component = Livewire::test(Workspace::class)
        ->call('connect', $connection->id)
        ->call('selectTable', 'items')
        ->set('tab', 'query')
        ->set('sql', 'SELECT id, body FROM items ORDER BY id')
        ->call('runQuery')
        ->assertSet('queryError', null);

    expect($component->getData())->not->toHaveKey('queryRows')
        ->and($component->getData())->not->toHaveKey('queryColumns')
        ->and(strlen((string) json_encode($component->getData())))->toBeLessThan(1024 * 1024);

    $component
        ->set('sql', 'SELECT id FROM items LIMIT 1')
        ->call('runQuery')
        ->assertSet('queryError', null)
        ->assertSet('tab', 'query');

    expect(queryResultRows($component))->toHaveCount(1);

    $component
        ->set('tab', 'browse')
        ->assertSet('tab', 'browse')
        ->assertSet('error', null);
});

it('keeps query sql across tab change, unfocus binding, and run', function () {
    $path = sqliteFixture();
    $connection = app(ConnectionRepository::class)->create([
        'name' => 'Fixture',
        'driver' => 'sqlite',
        'database' => $path,
    ], []);

    $sql = 'SELECT title FROM posts';

    $component = Livewire::test(Workspace::class)
        ->call('connect', $connection->id)
        ->call('selectTable', 'posts')
        ->set('tab', 'query')
        ->set('sql', $sql)
        ->assertSeeHtml('wire:model.live.blur="sql"')
        ->set('tab', 'browse')
        ->assertSet('sql', $sql)
        ->assertSeeHtml('>'.e($sql).'</textarea>')
        ->set('tab', 'query')
        ->call('runQuery')
        ->assertSet('queryError', null)
        ->assertSet('sql', $sql)
        ->assertSeeHtml('>'.e($sql).'</textarea>');

    expect($component->getData()['sql'] ?? null)->toBe($sql);
});

it('runs the query from the run control and shows results or an empty-sql error', function () {
    $path = sqliteFixture();
    $connection = app(ConnectionRepository::class)->create([
        'name' => 'Fixture',
        'driver' => 'sqlite',
        'database' => $path,
    ], []);

    $component = Livewire::test(Workspace::class)
        ->call('connect', $connection->id)
        ->set('tab', 'query')
        ->assertSeeHtml('data-query-run')
        ->assertSeeHtml('data-query-form')
        ->assertSeeHtml('$wire.runQuery($refs.querySql.value)')
        ->assertSeeHtml('$wire.runQuery($el.value)')
        ->assertSeeHtml('wire:loading.attr="disabled"')
        ->assertSeeHtml('wire:target="runQuery"')
        ->assertSeeHtml('Running…')
        ->assertSeeHtml('data-query-status="idle"')
        ->set('sql', '')
        ->call('runQuery')
        ->assertSet('queryError', 'SQL is empty.')
        ->assertSee('SQL is empty.')
        ->assertSeeHtml('data-query-status="error"')
        ->assertSeeHtml('data-query-error')
        ->call('runQuery', 'SELECT title FROM posts')
        ->assertSet('sql', 'SELECT title FROM posts')
        ->assertSet('queryError', null)
        ->assertSee('Hello')
        ->assertSeeHtml('data-query-status="rows"')
        ->assertSeeHtml('data-query-table')
        ->assertDontSee('Run a query to see results');

    expect(queryResultRows($component)[0]['title'] ?? null)->toBe('Hello');
});

it('executes sql from the run control even when the livewire sql property is empty', function () {
    $path = sqliteFixture();
    $connection = app(ConnectionRepository::class)->create([
        'name' => 'Fixture',
        'driver' => 'sqlite',
        'database' => $path,
    ], []);

    $component = Livewire::test(Workspace::class)
        ->call('connect', $connection->id)
        ->set('tab', 'query')
        ->set('sql', '')
        ->call('runQuery', 'SELECT title FROM posts')
        ->assertSet('sql', 'SELECT title FROM posts')
        ->assertSet('queryError', null)
        ->assertSee('Hello')
        ->assertSeeHtml('data-query-status="rows"')
        ->assertDontSee('Run a query to see results');

    expect(queryResultRows($component)[0]['title'] ?? null)->toBe('Hello');
});

it('shows query rows after run when results go through the database cache store', function () {
    config(['cache.default' => 'database']);
    Cache::setDefaultDriver('database');

    $path = sqliteFixture();
    $connection = app(ConnectionRepository::class)->create([
        'name' => 'Fixture',
        'driver' => 'sqlite',
        'database' => $path,
    ], []);

    $component = Livewire::test(Workspace::class)
        ->call('connect', $connection->id)
        ->set('tab', 'query')
        ->call('runQuery', 'SELECT title FROM posts')
        ->assertSet('queryError', null)
        ->assertSee('Hello')
        ->assertSeeHtml('data-query-status="rows"')
        ->assertDontSee('Run a query to see results');

    $cached = Cache::get('rowdeck.query-result.'.$component->instance()->getId());

    expect($cached)->toBeArray()
        ->and($cached['rows'][0]['title'] ?? null)->toBe('Hello');

    $bag = new ReflectionProperty(Workspace::class, 'queryResultBag');
    $bag->setValue(null, []);

    $component
        ->call('$refresh')
        ->assertSet('queryError', null)
        ->assertSee('Hello')
        ->assertSeeHtml('data-query-status="rows"')
        ->assertDontSee('Run a query to see results');

    expect(queryResultRows($component)[0]['title'] ?? null)->toBe('Hello');
});

it('shows the livewire payload error instead of a generic server error', function () {
    config(['app.debug' => false]);

    $uri = app(HandleRequests::class)->getUpdateUri();

    $this->withoutMiddleware(PreventRequestForgery::class)
        ->json('POST', $uri, [
            'pad' => str_repeat('a', (1024 * 1024) + 50),
        ], [
            'X-Livewire' => 'true',
        ])
        ->assertStatus(500)
        ->assertSee('Livewire request payload is too large', false)
        ->assertDontSee('Server Error', false);
});
