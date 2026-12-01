<?php

namespace App\Database;

use App\Models\SavedConnection;

final class ConnectionRepository
{
    public function __construct(private SecretVault $secrets) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, string|null>  $secrets
     */
    public function create(array $attributes, array $secrets): SavedConnection
    {
        $attributes['encrypted_secrets'] = $this->secrets->encrypt($this->normalizeSecrets($secrets));

        return SavedConnection::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, string|null>  $secrets
     */
    public function update(SavedConnection $connection, array $attributes, array $secrets): SavedConnection
    {
        $current = $connection->encrypted_secrets
            ? $this->secrets->decrypt($connection->encrypted_secrets)
            : [];

        $merged = $current;

        foreach ($this->normalizeSecrets($secrets) as $key => $value) {
            if ($value !== null && $value !== '') {
                $merged[$key] = $value;
            }
        }

        $attributes['encrypted_secrets'] = $this->secrets->encrypt($merged);
        $connection->fill($attributes);
        $connection->save();

        return $connection->refresh();
    }

    /**
     * @param  array<string, string|null>  $secrets
     * @return array<string, string|null>
     */
    private function normalizeSecrets(array $secrets): array
    {
        return [
            'password' => $secrets['password'] ?? null,
            'ssh_password' => $secrets['ssh_password'] ?? null,
            'ssh_key_passphrase' => $secrets['ssh_key_passphrase'] ?? null,
        ];
    }
}
