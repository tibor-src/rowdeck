<?php

namespace App\Database;

final class SshTunnelCommand
{
    /**
     * @return list<string>
     */
    public static function argv(
        SshTunnelConfig $config,
        string $destinationHost,
        int $destinationPort,
        int $localPort,
    ): array {
        $argv = [
            'ssh',
            '-N',
            '-o', 'ExitOnForwardFailure=yes',
            '-o', 'StrictHostKeyChecking=accept-new',
            '-o', 'ServerAliveInterval=30',
            '-o', 'ServerAliveCountMax=3',
            '-p', (string) $config->port,
            '-L', sprintf('%d:%s:%d', $localPort, $destinationHost, $destinationPort),
        ];

        if ($config->auth === SshAuthMethod::Key) {
            $argv[] = '-i';
            $argv[] = $config->keyPath ?? '';
            $argv[] = '-o';
            $argv[] = 'IdentitiesOnly=yes';

            if ($config->password === null || $config->password === '') {
                $argv[] = '-o';
                $argv[] = 'BatchMode=yes';
            }
        }

        $argv[] = sprintf('%s@%s', $config->username, $config->host);

        return $argv;
    }
}
