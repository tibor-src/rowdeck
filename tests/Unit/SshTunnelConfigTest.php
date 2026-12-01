<?php

use App\Database\SshAuthMethod;
use App\Database\SshTunnelCommand;
use App\Database\SshTunnelConfig;

it('builds an ssh command for password authentication', function () {
    $config = new SshTunnelConfig('bastion.example', 2222, 'deploy', SshAuthMethod::Password, password: 'secret');

    expect(SshTunnelCommand::argv($config, '127.0.0.1', 3306, 54321))->toBe([
        'ssh',
        '-N',
        '-o', 'ExitOnForwardFailure=yes',
        '-o', 'StrictHostKeyChecking=accept-new',
        '-o', 'ServerAliveInterval=30',
        '-o', 'ServerAliveCountMax=3',
        '-p', '2222',
        '-L', '54321:127.0.0.1:3306',
        'deploy@bastion.example',
    ]);
});

it('builds an ssh command for key authentication', function () {
    $key = tempnam(sys_get_temp_dir(), 'rowdeck-key-');
    file_put_contents($key, 'fake-key');

    $config = new SshTunnelConfig('bastion.example', 22, 'deploy', SshAuthMethod::Key, keyPath: $key);

    $argv = SshTunnelCommand::argv($config, '10.0.0.8', 3306, 12345);

    expect($argv)->toContain('-i')
        ->and($argv)->toContain($key)
        ->and($argv)->toContain('IdentitiesOnly=yes')
        ->and($argv)->toContain('BatchMode=yes')
        ->and($argv)->toContain('deploy@bastion.example')
        ->and($argv)->toContain('12345:10.0.0.8:3306');

    unlink($key);
});

it('requires a readable key file for key authentication', function () {
    new SshTunnelConfig('bastion.example', 22, 'deploy', SshAuthMethod::Key, keyPath: '/tmp/missing-rowdeck-key');
})->throws(InvalidArgumentException::class, 'SSH key file is not readable.');

it('requires a password for password authentication', function () {
    new SshTunnelConfig('bastion.example', 22, 'deploy', SshAuthMethod::Password);
})->throws(InvalidArgumentException::class, 'SSH password is required for password authentication.');

it('requires host and username', function () {
    new SshTunnelConfig('', 22, '', SshAuthMethod::Password, password: 'x');
})->throws(InvalidArgumentException::class, 'SSH host and username are required.');
