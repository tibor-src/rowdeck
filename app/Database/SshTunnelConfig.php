<?php

namespace App\Database;

use InvalidArgumentException;

final readonly class SshTunnelConfig
{
    public function __construct(
        public string $host,
        public int $port,
        public string $username,
        public SshAuthMethod $auth,
        public ?string $keyPath = null,
        public ?string $password = null,
    ) {
        if ($this->host === '' || $this->username === '') {
            throw new InvalidArgumentException('SSH host and username are required.');
        }

        if ($this->port < 1 || $this->port > 65535) {
            throw new InvalidArgumentException('SSH port is invalid.');
        }

        if ($this->auth === SshAuthMethod::Key) {
            if ($this->keyPath === null || $this->keyPath === '') {
                throw new InvalidArgumentException('SSH key path is required for key authentication.');
            }

            if (! is_readable($this->keyPath)) {
                throw new InvalidArgumentException('SSH key file is not readable.');
            }
        }

        if ($this->auth === SshAuthMethod::Password && ($this->password === null || $this->password === '')) {
            throw new InvalidArgumentException('SSH password is required for password authentication.');
        }
    }
}
