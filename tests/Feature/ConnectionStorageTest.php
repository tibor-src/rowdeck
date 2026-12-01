<?php

use App\Database\ConnectionRepository;
use App\Database\Driver;
use App\Database\SecretVault;
use App\Models\SavedConnection;
use Illuminate\Support\Facades\DB;

it('stores connection secrets encrypted and never as plaintext', function () {
    $connection = app(ConnectionRepository::class)->create([
        'name' => 'Local SQLite',
        'driver' => Driver::Sqlite->value,
        'database' => '/tmp/app.sqlite',
    ], [
        'password' => 'super-secret-password',
        'ssh_password' => 'ssh-secret',
        'ssh_key_passphrase' => 'phrase',
    ]);

    $raw = (string) DB::table('saved_connections')->where('id', $connection->id)->value('encrypted_secrets');

    expect($raw)->not->toContain('super-secret-password')
        ->and($raw)->not->toContain('ssh-secret')
        ->and($raw)->not->toContain('phrase')
        ->and($raw)->toStartWith('crypt:');

    $secrets = app(SecretVault::class)->decrypt($raw);

    expect($secrets['password'])->toBe('super-secret-password')
        ->and($secrets['ssh_password'])->toBe('ssh-secret')
        ->and($secrets['ssh_key_passphrase'])->toBe('phrase');
});

it('keeps existing secrets when an update omits replacement values', function () {
    $repository = app(ConnectionRepository::class);
    $connection = $repository->create([
        'name' => 'MySQL',
        'driver' => Driver::Mysql->value,
        'host' => '127.0.0.1',
        'port' => 3306,
        'username' => 'root',
        'database' => 'app',
    ], ['password' => 'original']);

    $repository->update($connection, ['name' => 'MySQL prod'], ['password' => '']);

    $raw = (string) DB::table('saved_connections')->where('id', $connection->id)->value('encrypted_secrets');

    expect(app(SecretVault::class)->decrypt($raw)['password'])->toBe('original')
        ->and($connection->fresh()->name)->toBe('MySQL prod');
});

it('hides encrypted secrets when the model is serialized', function () {
    $connection = SavedConnection::factory()->create([
        'encrypted_secrets' => app(SecretVault::class)->encrypt(['password' => 'hidden']),
    ]);

    expect($connection->toArray())->not->toHaveKey('encrypted_secrets');
});
