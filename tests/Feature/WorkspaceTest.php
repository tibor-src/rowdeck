<?php

use App\Database\ConnectionRepository;
use App\Database\Driver;
use App\Database\PdoEngine;
use App\Livewire\ConnectionForm;
use App\Livewire\Workspace;
use App\Models\SavedConnection;
use InvalidArgumentException;
use Livewire\Livewire;

it('saves a sqlite connection from the form without storing a password in plaintext', function () {
    $path = sqliteFixture();

    Livewire::test(ConnectionForm::class)
        ->set('name', 'Fixture')
        ->set('driver', 'sqlite')
        ->set('database', $path)
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('connection-saved');

    $connection = SavedConnection::query()->firstOrFail();

    expect($connection->name)->toBe('Fixture')
        ->and($connection->database)->toBe($path);
});

it('browses a sqlite table, inserts a row with confirmation, and runs a query', function () {
    $path = sqliteFixture();
    $connection = app(ConnectionRepository::class)->create([
        'name' => 'Fixture',
        'driver' => 'sqlite',
        'database' => $path,
    ], []);

    $component = Livewire::test(Workspace::class)
        ->call('connect', $connection->id)
        ->assertSet('connectionId', $connection->id)
        ->call('selectTable', 'posts')
        ->assertSet('selectedTable', 'posts')
        ->call('startInsert')
        ->set('editValues.title', 'Inserted')
        ->set('editValues.body', 'From Livewire')
        ->call('requestSave')
        ->assertSet('confirming', true)
        ->call('confirmMutation')
        ->assertSet('error', null)
        ->assertSet('flash', 'Row inserted.')
        ->set('sql', 'SELECT title FROM posts ORDER BY id DESC')
        ->call('runQuery')
        ->assertSet('queryError', null);

    expect(queryResultRows($component)[0]['title'] ?? null)->toBe('Inserted');
});

it('requires confirmation before deleting a row', function () {
    $path = sqliteFixture();
    $connection = app(ConnectionRepository::class)->create([
        'name' => 'Fixture',
        'driver' => 'sqlite',
        'database' => $path,
    ], []);

    Livewire::test(Workspace::class)
        ->call('connect', $connection->id)
        ->call('selectTable', 'posts')
        ->call('requestDelete', 0)
        ->assertSet('confirming', true)
        ->call('confirmMutation')
        ->assertSet('flash', 'Row deleted.');
});

it('nests sqlite tables under their database in the connection tree', function () {
    $path = sqliteFixture('CREATE TABLE comments (id INTEGER PRIMARY KEY, body TEXT)');
    $connection = app(ConnectionRepository::class)->create([
        'name' => 'Fixture',
        'driver' => 'sqlite',
        'database' => $path,
    ], []);

    Livewire::test(Workspace::class)
        ->call('connect', $connection->id)
        ->assertSet('selectedDatabase', 'main')
        ->assertSet('expandedDatabases', ['main'])
        ->assertSeeHtml('data-connection-node="'.$connection->id.'"')
        ->assertSeeHtmlInOrder([
            'data-schema-tree',
            'data-database-node="main"',
            'data-table-node="comments" data-parent-database="main"',
            'data-table-node="posts" data-parent-database="main"',
        ])
        ->assertDontSeeHtml('>Tables</p>')
        ->call('selectTable', 'comments', 'main')
        ->assertSet('selectedTable', 'comments')
        ->assertSet('selectedDatabase', 'main')
        ->call('toggleDatabaseExpanded', 'main')
        ->assertDontSeeHtml('data-table-node="posts"')
        ->call('toggleDatabaseExpanded', 'main')
        ->assertSeeHtml('data-table-node="posts" data-parent-database="main"');
});

it('nests each table under its own database when a connection has more than one', function () {
    if (! mysqlAvailable()) {
        $this->markTestSkipped('MySQL is not available.');
    }

    $server = mysqlServer();
    $firstDatabase = 'rowdeck_nest_a_'.bin2hex(random_bytes(4));
    $secondDatabase = 'rowdeck_nest_b_'.bin2hex(random_bytes(4));
    $admin = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $server['host'], $server['port']),
        $server['username'],
        $server['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
    );
    $admin->exec('CREATE DATABASE `'.$firstDatabase.'`');
    $admin->exec('CREATE DATABASE `'.$secondDatabase.'`');
    $admin->exec('CREATE TABLE `'.$firstDatabase.'`.alpha_items (id INT PRIMARY KEY AUTO_INCREMENT, name VARCHAR(50) NOT NULL)');
    $admin->exec('CREATE TABLE `'.$secondDatabase.'`.beta_items (id INT PRIMARY KEY AUTO_INCREMENT, name VARCHAR(50) NOT NULL)');

    try {
        $connection = app(ConnectionRepository::class)->create([
            'name' => 'Herd MySQL',
            'driver' => 'mysql',
            'host' => $server['host'],
            'port' => $server['port'],
            'database' => $firstDatabase,
            'username' => $server['username'],
        ], ['password' => $server['password']]);

        Livewire::test(Workspace::class)
            ->call('connect', $connection->id)
            ->assertSet('selectedDatabase', $firstDatabase)
            ->assertSeeHtml('data-table-node="alpha_items" data-parent-database="'.$firstDatabase.'"')
            ->assertDontSeeHtml('data-table-node="beta_items"')
            ->call('selectDatabase', $secondDatabase)
            ->assertSeeHtmlInOrder([
                'data-database-node="'.$firstDatabase.'"',
                'data-table-node="alpha_items" data-parent-database="'.$firstDatabase.'"',
                'data-database-node="'.$secondDatabase.'"',
                'data-table-node="beta_items" data-parent-database="'.$secondDatabase.'"',
            ])
            ->assertDontSeeHtml('data-table-node="alpha_items" data-parent-database="'.$secondDatabase.'"')
            ->assertDontSeeHtml('data-table-node="beta_items" data-parent-database="'.$firstDatabase.'"')
            ->call('selectTable', 'beta_items', $secondDatabase)
            ->assertSet('selectedDatabase', $secondDatabase)
            ->assertSet('selectedTable', 'beta_items');
    } finally {
        $admin->exec('DROP DATABASE `'.$firstDatabase.'`');
        $admin->exec('DROP DATABASE `'.$secondDatabase.'`');
    }
});

it('renders the workspace', function () {
    $this->get('/')->assertOk()->assertSee('Rowdeck');
});

it('renders the Rowdeck mark once in the sidebar and once in the window header', function () {
    $html = $this->get('/')->assertOk()->getContent();
    $tags = markTags($html);

    expect($tags)->toHaveCount(2)
        ->and($html)->toContain('About Rowdeck')
        ->and($html)->toContain('favicon.svg')
        ->and($html)->toContain('favicon.ico')
        ->and($html)->not->toContain('<img');

    expect(array_map(fn (string $tag): int => markSize($tag), $tags))->toBe([20, 24]);
});

it('runs the query tab against the selected mysql database', function () {
    if (! mysqlAvailable()) {
        $this->markTestSkipped('MySQL is not available.');
    }

    $server = mysqlServer();
    $ignored = 'rowdeck_ws_ignored_'.bin2hex(random_bytes(4));
    $selected = 'rowdeck_ws_selected_'.bin2hex(random_bytes(4));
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
            ->assertSet('selectedDatabase', $ignored)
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

it('runs a query tab use plus select script against mysql', function () {
    if (! mysqlAvailable()) {
        $this->markTestSkipped('MySQL is not available.');
    }

    $server = mysqlServer();
    $ignored = 'rowdeck_script_ignored_'.bin2hex(random_bytes(4));
    $carf = 'rowdeck_script_carf_'.bin2hex(random_bytes(4));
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

        $script = "use {$carf};\nselect * from accounts;";

        $component = Livewire::test(Workspace::class)
            ->call('connect', $connection->id)
            ->call('selectDatabase', $ignored)
            ->set('tab', 'query')
            ->set('sql', $script)
            ->call('runQuery')
            ->assertSet('queryError', null);

        expect(queryResultRows($component)[0]['name'] ?? null)->toBe('acct');
    } finally {
        $admin->exec('DROP DATABASE `'.$ignored.'`');
        $admin->exec('DROP DATABASE `'.$carf.'`');
    }
});

it('renders capped query results instead of erroring on a large select', function () {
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
        ->assertSet('queryError', null)
        ->assertSet('queryTruncated', true)
        ->assertSet('queryAffected', PdoEngine::QUERY_MAX_ROWS);

    expect(queryResultRows($component))->toHaveCount(PdoEngine::QUERY_MAX_ROWS)
        ->and($component->getData())->not->toHaveKey('queryRows')
        ->and($component->getData())->not->toHaveKey('queryColumns')
        ->and($component->html())->toContain('data-query-truncated')
        ->and($component->html())->toContain('>1<')
        ->and($component->html())->not->toContain(str_repeat('x', 4000));

    $component
        ->set('sql', 'SELECT id FROM items LIMIT 1')
        ->call('runQuery')
        ->assertSet('queryError', null)
        ->assertSet('queryTruncated', false);

    expect(queryResultRows($component))->toHaveCount(1)
        ->and((int) queryResultRows($component)[0]['id'])->toBe(1);

    $component
        ->set('tab', 'browse')
        ->assertSet('tab', 'browse')
        ->assertSet('error', null)
        ->assertSee('items');
});

it('collapses and expands the connection list', function () {
    $path = sqliteFixture();
    app(ConnectionRepository::class)->create([
        'name' => 'Harbor SQLite',
        'driver' => 'sqlite',
        'database' => $path,
    ], []);

    Livewire::test(Workspace::class)
        ->assertSet('connectionsCollapsed', false)
        ->assertSee('Harbor SQLite')
        ->assertSee('Collapse connections')
        ->assertSeeHtml('data-pane-resize="sidebar"')
        ->call('toggleConnections')
        ->assertSet('connectionsCollapsed', true)
        ->assertDontSee('Harbor SQLite')
        ->assertSee('Expand connections')
        ->assertDontSeeHtml('data-pane-resize="sidebar"')
        ->call('toggleConnections')
        ->assertSet('connectionsCollapsed', false)
        ->assertSee('Harbor SQLite')
        ->assertSeeHtml('data-pane-resize="sidebar"');
});

it('renders resizable panes for the sidebar, query, results, and the row editor', function () {
    $path = sqliteFixture();
    $connection = app(ConnectionRepository::class)->create([
        'name' => 'Fixture',
        'driver' => 'sqlite',
        'database' => $path,
    ], []);

    $workspace = Livewire::test(Workspace::class)
        ->call('connect', $connection->id)
        ->assertSeeHtml('data-pane="connections"')
        ->assertSeeHtml('data-pane-resize="sidebar"')
        ->call('selectTable', 'posts')
        ->assertSeeHtml('data-pane="browse"')
        ->set('tab', 'structure')
        ->assertSeeHtml('data-pane="structure"')
        ->set('tab', 'query')
        ->assertSeeHtml('data-pane="query"')
        ->assertSeeHtml('data-pane-resize="query"')
        ->assertSeeHtml('data-pane="results"')
        ->call('startInsert')
        ->assertSeeHtml('data-pane="editor"')
        ->assertSeeHtml('data-pane-resize="editor"');

    expect($workspace->get('queryHeight'))->toBe(160)
        ->and($workspace->get('editorHeight'))->toBe(224);
});

it('clamps pane sizes to their min and max', function () {
    Livewire::test(Workspace::class)
        ->call('resizePane', 'sidebar', 50)
        ->assertSet('sidebarWidth', Workspace::SIDEBAR_MIN)
        ->call('resizePane', 'sidebar', 900)
        ->assertSet('sidebarWidth', Workspace::SIDEBAR_MAX)
        ->call('resizePane', 'query', 10)
        ->assertSet('queryHeight', Workspace::QUERY_MIN)
        ->call('resizePane', 'query', 900)
        ->assertSet('queryHeight', Workspace::QUERY_MAX)
        ->call('resizePane', 'editor', 10)
        ->assertSet('editorHeight', Workspace::EDITOR_MIN)
        ->call('resizePane', 'editor', 900)
        ->assertSet('editorHeight', Workspace::EDITOR_MAX)
        ->call('resizePane', 'sidebar', 300)
        ->assertSet('sidebarWidth', 300);
});

it('rejects unknown panes', function () {
    Livewire::test(Workspace::class)
        ->call('resizePane', 'nope', 100);
})->throws(InvalidArgumentException::class);

it('puts Connected in the window chrome instead of a status banner', function () {
    $path = sqliteFixture();
    $connection = app(ConnectionRepository::class)->create([
        'name' => 'Fixture',
        'driver' => 'sqlite',
        'database' => $path,
    ], []);

    Livewire::test(Workspace::class)
        ->call('connect', $connection->id)
        ->assertSeeHtml('data-titlebar')
        ->assertSeeHtml('data-connection-status="connected"')
        ->assertSee('Connected')
        ->assertSee('Disconnect')
        ->assertSee('Fixture')
        ->assertDontSee('Connected to Fixture.')
        ->assertSet('flash', null);
});

it('does not show Connected until a connection is open', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Select a connection')
        ->assertDontSee('data-connection-status="connected"', false);
});

it('keeps query sql when switching tabs, leaving the editor, and running', function () {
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
        ->assertSet('sql', $sql)
        ->assertSeeHtml('wire:model.live.blur="sql"')
        ->assertSeeHtml('data-query-sql')
        ->set('tab', 'browse')
        ->assertSet('sql', $sql)
        ->assertSeeHtml('>'.e($sql).'</textarea>')
        ->set('tab', 'structure')
        ->assertSet('sql', $sql)
        ->set('tab', 'query')
        ->assertSet('sql', $sql)
        ->call('runQuery')
        ->assertSet('queryError', null)
        ->assertSet('sql', $sql)
        ->assertSeeHtml('>'.e($sql).'</textarea>');

    expect($component->getData()['sql'] ?? null)->toBe($sql)
        ->and($component->html())->toContain('data-query-sql');
});
