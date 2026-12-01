<?php

use App\Desktop\FilePicker;
use App\Livewire\ConnectionForm;
use App\Models\SavedConnection;
use Livewire\Livewire;
use Mockery\MockInterface;

it('opens the native file dialog when the sqlite path field is clicked', function () {
    $this->mock(FilePicker::class, function (MockInterface $picker): void {
        $picker->shouldReceive('pickFile')
            ->once()
            ->with('Select SQLite database', ['SQLite' => ['sqlite', 'db']], null)
            ->andReturn('/tmp/picked.sqlite');
    });

    Livewire::test(ConnectionForm::class)
        ->assertSeeHtml('data-sqlite-path-picker')
        ->assertSeeHtml('wire:click="pickSqliteFile"')
        ->call('pickSqliteFile')
        ->assertSet('database', '/tmp/picked.sqlite');
});

it('keeps the current sqlite path when the file dialog is cancelled', function () {
    $this->mock(FilePicker::class, function (MockInterface $picker): void {
        $picker->shouldReceive('pickFile')
            ->once()
            ->with('Select SQLite database', ['SQLite' => ['sqlite', 'db']], '/tmp/existing.sqlite')
            ->andReturn(null);
    });

    Livewire::test(ConnectionForm::class)
        ->set('database', '/tmp/existing.sqlite')
        ->call('pickSqliteFile')
        ->assertSet('database', '/tmp/existing.sqlite');
});

it('stores the selected sqlite path on the connection form', function () {
    $path = sqliteFixture();

    $this->mock(FilePicker::class, function (MockInterface $picker) use ($path): void {
        $picker->shouldReceive('pickFile')
            ->once()
            ->andReturn($path);
    });

    Livewire::test(ConnectionForm::class)
        ->set('name', 'Picked')
        ->set('driver', 'sqlite')
        ->call('pickSqliteFile')
        ->assertSet('database', $path)
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('connection-saved');

    expect(SavedConnection::query()->firstOrFail()->database)->toBe($path);
});

it('still accepts a sqlite path typed by hand', function () {
    $path = sqliteFixture();

    Livewire::test(ConnectionForm::class)
        ->assertSeeHtml('wire:model="database"')
        ->set('name', 'Typed')
        ->set('driver', 'sqlite')
        ->set('database', $path)
        ->assertSet('database', $path)
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('connection-saved');

    expect(SavedConnection::query()->firstOrFail()->database)->toBe($path);
});
