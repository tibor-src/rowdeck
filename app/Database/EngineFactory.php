<?php

namespace App\Database;

use App\Models\SavedConnection;

final class EngineFactory
{
    public function __construct(
        private SecretVault $secrets,
        private TunnelPool $tunnels,
    ) {}

    public function open(SavedConnection $connection): OpenedConnection
    {
        $secrets = $connection->encrypted_secrets
            ? $this->secrets->decrypt($connection->encrypted_secrets)
            : [];

        $engine = match ($connection->driver) {
            Driver::Sqlite => PdoEngine::sqlite((string) $connection->database),
            Driver::Mysql => $this->mysql($connection, $secrets),
        };

        $engine->connect();

        return new OpenedConnection($engine);
    }

    /**
     * @param  array<string, string|null>  $secrets
     */
    private function mysql(SavedConnection $connection, array $secrets): PdoEngine
    {
        $host = (string) $connection->host;
        $port = $connection->port ?: 3306;

        if ($connection->ssh_enabled) {
            $port = $this->tunnels->acquire($connection, $secrets);
            $host = '127.0.0.1';
        }

        return PdoEngine::mysql(
            $host,
            $port,
            (string) $connection->username,
            (string) ($secrets['password'] ?? ''),
            $connection->database,
        );
    }
}
