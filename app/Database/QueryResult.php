<?php

namespace App\Database;

final readonly class QueryResult
{
    /**
     * @param  list<string>  $columns
     * @param  list<array<string, mixed>>  $rows
     */
    public function __construct(
        public bool $ok,
        public array $columns,
        public array $rows,
        public int $affectedRows,
        public ?string $error = null,
        public bool $truncated = false,
    ) {}

    /**
     * @param  list<string>  $columns
     * @param  list<array<string, mixed>>  $rows
     */
    public static function succeeded(array $columns, array $rows, int $affectedRows, bool $truncated = false): self
    {
        return new self(true, $columns, $rows, $affectedRows, truncated: $truncated);
    }

    public static function failed(string $error): self
    {
        return new self(false, [], [], 0, $error);
    }
}
