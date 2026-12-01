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

    /**
     * @return array{ok: bool, columns: list<string>, rows: list<array<string, mixed>>, affectedRows: int, error: ?string, truncated: bool}
     */
    public function payload(): array
    {
        return [
            'ok' => $this->ok,
            'columns' => $this->columns,
            'rows' => $this->rows,
            'affectedRows' => $this->affectedRows,
            'error' => $this->error,
            'truncated' => $this->truncated,
        ];
    }

    public static function fromStored(mixed $stored): ?self
    {
        if ($stored instanceof self) {
            return $stored;
        }

        if (! is_array($stored)) {
            return null;
        }

        $columns = $stored['columns'] ?? null;
        $rows = $stored['rows'] ?? null;

        if (! is_array($columns) || ! is_array($rows)) {
            return null;
        }

        /** @var list<string> $columns */
        /** @var list<array<string, mixed>> $rows */
        if (($stored['ok'] ?? true) === false) {
            $error = $stored['error'] ?? 'Query failed.';

            return self::failed(is_string($error) ? $error : 'Query failed.');
        }

        return self::succeeded(
            $columns,
            $rows,
            (int) ($stored['affectedRows'] ?? 0),
            (bool) ($stored['truncated'] ?? false),
        );
    }
}
