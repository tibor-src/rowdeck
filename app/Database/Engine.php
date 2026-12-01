<?php

namespace App\Database;

interface Engine
{
    public function connect(): void;

    public function disconnect(): void;

    /**
     * @return list<string>
     */
    public function databases(): array;

    /**
     * @return list<string>
     */
    public function tables(?string $database): array;

    /**
     * @return list<Column>
     */
    public function columns(string $table, ?string $database): array;

    /**
     * @return list<string>
     */
    public function primaryKey(string $table, ?string $database): array;

    public function rows(string $table, ?string $database, int $page, int $perPage): RowPage;

    /**
     * @param  array<string, mixed>  $values
     */
    public function insert(string $table, ?string $database, array $values): void;

    /**
     * @param  array<string, mixed>  $primaryKey
     * @param  array<string, mixed>  $values
     */
    public function update(string $table, ?string $database, array $primaryKey, array $values): int;

    /**
     * @param  array<string, mixed>  $primaryKey
     */
    public function delete(string $table, ?string $database, array $primaryKey): int;

    public function query(string $sql, ?string $database = null): QueryResult;
}
