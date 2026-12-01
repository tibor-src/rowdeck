<?php

namespace App\Database;

final readonly class OpenedConnection
{
    public function __construct(public Engine $engine) {}

    public function close(): void
    {
        $this->engine->disconnect();
    }
}
