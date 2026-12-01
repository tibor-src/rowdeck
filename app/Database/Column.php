<?php

namespace App\Database;

final readonly class Column
{
    public function __construct(
        public string $name,
        public string $type,
        public bool $nullable,
        public mixed $default,
        public bool $primary,
        public string $extra = '',
    ) {}
}
