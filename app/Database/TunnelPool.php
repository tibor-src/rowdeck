<?php

namespace App\Database;

use App\Models\SavedConnection;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

final class TunnelPool
{
    public function __construct(private OpenSshTunnel $tunnels) {}

    /**
     * @param  array<string, string|null>  $secrets
     */
    public function acquire(SavedConnection $connection, array $secrets): int
    {
        $lease = Cache::get($this->key($connection->id));

        if (is_array($lease) && $this->leaseIsAlive($lease)) {
            return (int) $lease['port'];
        }

        if (is_array($lease) && isset($lease['pid'])) {
            $this->tunnels->stop((int) $lease['pid']);
        }

        $auth = $connection->ssh_auth ?? SshAuthMethod::Key;
        $password = $auth === SshAuthMethod::Password
            ? ($secrets['ssh_password'] ?? null)
            : ($secrets['ssh_key_passphrase'] ?? null);

        $config = new SshTunnelConfig(
            host: (string) $connection->ssh_host,
            port: $connection->ssh_port ?: 22,
            username: (string) $connection->ssh_username,
            auth: $auth,
            keyPath: $connection->ssh_key_path,
            password: $password,
        );

        $started = $this->tunnels->start(
            $config,
            (string) $connection->host,
            $connection->port ?: 3306,
            storage_path('logs/ssh-tunnel-'.$connection->id.'.log'),
        );

        Cache::put($this->key($connection->id), $started);

        return $started['port'];
    }

    public function release(int $connectionId): void
    {
        $lease = Cache::pull($this->key($connectionId));

        if (is_array($lease) && isset($lease['pid'])) {
            $this->tunnels->stop((int) $lease['pid']);
        }
    }

    /**
     * @param  array<string, mixed>  $lease
     */
    private function leaseIsAlive(array $lease): bool
    {
        $pid = (int) ($lease['pid'] ?? 0);
        $port = (int) ($lease['port'] ?? 0);

        return $pid > 0 && $port > 0 && $this->tunnels->isRunning($pid) && $this->tunnels->isListening($port);
    }

    private function key(int $connectionId): string
    {
        if ($connectionId < 1) {
            throw new RuntimeException('A saved connection is required before opening an SSH tunnel.');
        }

        return 'rowdeck.ssh-tunnel.'.$connectionId;
    }
}
