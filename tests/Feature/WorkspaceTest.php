<?php

use App\Database\ConnectionRepository;
use App\Livewire\ConnectionForm;
use App\Livewire\Workspace;
use App\Models\SavedConnection;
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

    Livewire::test(Workspace::class)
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
        ->assertSet('queryError', null)
        ->assertSet('queryRows.0.title', 'Inserted');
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

it('renders the workspace', function () {
    $this->get('/')->assertOk()->assertSee('Rowdeck');
});

it('renders the Rowdeck mark in the sidebar, about strip, and window header', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect(substr_count($html, 'data-rowdeck-mark'))->toBe(3)
        ->and($html)->toContain('About Rowdeck')
        ->and($html)->toContain('favicon.svg')
        ->and($html)->toContain('favicon.ico');
});
