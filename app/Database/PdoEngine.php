<?php

namespace App\Database;

use InvalidArgumentException;
use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;

final class PdoEngine implements Engine
{
    public const QUERY_MAX_ROWS = 500;

    public const QUERY_MAX_CELL_BYTES = 512;

    private ?PDO $pdo = null;

    public function __construct(
        private Driver $driver,
        private string $dsn,
        private ?string $username = null,
        private ?string $password = null,
        private ?string $defaultDatabase = null,
    ) {}

    public static function sqlite(string $path): self
    {
        $resolved = self::expandHome($path);

        if ($resolved !== ':memory:' && ! is_file($resolved)) {
            throw new InvalidArgumentException("SQLite file does not exist: {$resolved}");
        }

        return new self(Driver::Sqlite, 'sqlite:'.$resolved, defaultDatabase: $resolved);
    }

    public static function mysql(string $host, int $port, string $username, string $password, ?string $database): self
    {
        $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $host, $port);

        if (is_string($database) && $database !== '') {
            $dsn .= ';dbname='.$database;
        }

        return new self(Driver::Mysql, $dsn, $username, $password, $database);
    }

    public function connect(): void
    {
        if ($this->driver === Driver::Mysql && ! extension_loaded('pdo_mysql')) {
            throw new RuntimeException(
                'This Rowdeck build cannot connect to MySQL because PHP is missing the pdo_mysql extension.',
            );
        }

        $this->pdo = new PDO($this->dsn, $this->username, $this->password, self::pdoOptions($this->driver));
    }

    /**
     * @return array<int, mixed>
     */
    public static function pdoOptions(Driver $driver): array
    {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        if ($driver !== Driver::Mysql) {
            return $options;
        }

        $multiStatements = self::mysqlMultiStatementsAttribute();

        if ($multiStatements !== null) {
            $options[$multiStatements] = false;
        }

        return $options;
    }

    private static function mysqlMultiStatementsAttribute(): ?int
    {
        if (defined('Pdo\\Mysql::ATTR_MULTI_STATEMENTS')) {
            $value = constant('Pdo\\Mysql::ATTR_MULTI_STATEMENTS');

            return is_int($value) ? $value : null;
        }

        if (defined('PDO::MYSQL_ATTR_MULTI_STATEMENTS')) {
            $value = constant('PDO::MYSQL_ATTR_MULTI_STATEMENTS');

            return is_int($value) ? $value : null;
        }

        return null;
    }

    public function disconnect(): void
    {
        $this->pdo = null;
    }

    public function databases(): array
    {
        return match ($this->driver) {
            Driver::Sqlite => ['main'],
            Driver::Mysql => array_values(array_map(
                static fn (array $row): string => (string) $row['Database'],
                $this->pdo()->query('SHOW DATABASES')->fetchAll(),
            )),
        };
    }

    public function tables(?string $database): array
    {
        return match ($this->driver) {
            Driver::Sqlite => array_values(array_map(
                static fn (array $row): string => (string) $row['name'],
                $this->pdo()->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(),
            )),
            Driver::Mysql => $this->mysqlTables($database),
        };
    }

    public function columns(string $table, ?string $database): array
    {
        return match ($this->driver) {
            Driver::Sqlite => $this->sqliteColumns($table),
            Driver::Mysql => $this->mysqlColumns($table, $database),
        };
    }

    public function primaryKey(string $table, ?string $database): array
    {
        return array_values(array_map(
            static fn (Column $column): string => $column->name,
            array_filter(
                $this->columns($table, $database),
                static fn (Column $column): bool => $column->primary,
            ),
        ));
    }

    public function rows(string $table, ?string $database, int $page, int $perPage): RowPage
    {
        $page = max(1, $page);
        $perPage = max(1, min(500, $perPage));
        $qualified = $this->qualify($table, $database);

        $count = (int) $this->pdo()->query('SELECT COUNT(*) FROM '.$qualified)->fetchColumn();
        $offset = ($page - 1) * $perPage;
        $rows = $this->pdo()->query("SELECT * FROM {$qualified} LIMIT {$perPage} OFFSET {$offset}")->fetchAll();
        $columns = $rows !== []
            ? array_keys($rows[0])
            : array_map(static fn (Column $column): string => $column->name, $this->columns($table, $database));

        return new RowPage($columns, $rows, $count, $page, $perPage);
    }

    public function insert(string $table, ?string $database, array $values): void
    {
        if ($values === []) {
            throw new InvalidArgumentException('Insert requires at least one column.');
        }

        $qualified = $this->qualify($table, $database);
        $columns = [];
        $placeholders = [];
        $bindings = [];

        foreach ($values as $column => $value) {
            $columns[] = Identifier::quote((string) $column, $this->driver);
            $placeholders[] = '?';
            $bindings[] = $value;
        }

        $sql = 'INSERT INTO '.$qualified.' ('.implode(', ', $columns).') VALUES ('.implode(', ', $placeholders).')';
        $this->pdo()->prepare($sql)->execute($bindings);
    }

    public function update(string $table, ?string $database, array $primaryKey, array $values): int
    {
        $this->assertPrimaryKey($primaryKey);

        if ($values === []) {
            return 0;
        }

        $assignments = [];
        $bindings = [];

        foreach ($values as $column => $value) {
            $assignments[] = Identifier::quote((string) $column, $this->driver).' = ?';
            $bindings[] = $value;
        }

        $sql = 'UPDATE '.$this->qualify($table, $database).' SET '.implode(', ', $assignments).' WHERE '.$this->wherePrimaryKey($primaryKey, $bindings);
        $statement = $this->pdo()->prepare($sql);
        $statement->execute($bindings);

        return $statement->rowCount();
    }

    public function delete(string $table, ?string $database, array $primaryKey): int
    {
        $this->assertPrimaryKey($primaryKey);

        $bindings = [];
        $sql = 'DELETE FROM '.$this->qualify($table, $database).' WHERE '.$this->wherePrimaryKey($primaryKey, $bindings);
        $statement = $this->pdo()->prepare($sql);
        $statement->execute($bindings);

        return $statement->rowCount();
    }

    public function query(string $sql, ?string $database = null): QueryResult
    {
        $statements = SqlStatements::split($sql);

        if ($statements === []) {
            return QueryResult::failed('SQL is empty.');
        }

        try {
            $this->useDatabase($database);

            $result = QueryResult::succeeded([], [], 0);

            foreach ($statements as $statement) {
                $result = $this->executeStatement($statement);

                if (! $result->ok) {
                    return $result;
                }
            }

            return $result;
        } catch (PDOException $e) {
            return QueryResult::failed($e->getMessage());
        }
    }

    private function executeStatement(string $sql): QueryResult
    {
        $statement = $this->pdo()->query($sql);

        if ($statement === false) {
            return QueryResult::failed('The query failed.');
        }

        if ($statement->columnCount() === 0) {
            return QueryResult::succeeded([], [], $statement->rowCount());
        }

        $columns = $this->statementColumns($statement);
        $rows = [];
        $truncated = false;

        while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
            if (count($rows) >= self::QUERY_MAX_ROWS) {
                $truncated = true;
                break;
            }

            $rows[] = $this->displayRow($row);
        }

        $statement->closeCursor();

        if ($rows !== []) {
            $columns = array_keys($rows[0]);
        }

        return QueryResult::succeeded($columns, $rows, count($rows), $truncated);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function displayRow(array $row): array
    {
        $displayed = [];

        foreach ($row as $column => $value) {
            $displayed[(string) $column] = $this->displayValue($value);
        }

        return $displayed;
    }

    private function displayValue(mixed $value): mixed
    {
        if ($value === null || is_int($value) || is_float($value)) {
            return $value;
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_string($value)) {
            if (str_contains($value, "\0")) {
                return '(binary '.strlen($value).' bytes)';
            }

            if (strlen($value) > self::QUERY_MAX_CELL_BYTES) {
                return substr($value, 0, self::QUERY_MAX_CELL_BYTES).'…';
            }

            return $value;
        }

        if (is_array($value)) {
            $json = json_encode($value, JSON_UNESCAPED_UNICODE);

            return is_string($json) ? $this->displayValue($json) : '(array)';
        }

        return '(unprintable)';
    }

    /**
     * @return list<string>
     */
    private function mysqlTables(?string $database): array
    {
        $schema = $database ?: $this->defaultDatabase;

        if ($schema === null || $schema === '') {
            throw new RuntimeException('Select a database first.');
        }

        $statement = $this->pdo()->prepare(
            "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME",
        );
        $statement->execute([$schema]);

        return array_values(array_map(
            static fn (array $row): string => (string) $row['TABLE_NAME'],
            $statement->fetchAll(),
        ));
    }

    /**
     * @return list<Column>
     */
    private function sqliteColumns(string $table): array
    {
        $quoted = Identifier::quote($table, Driver::Sqlite);
        $rows = $this->pdo()->query('PRAGMA table_info('.$quoted.')')->fetchAll();

        return array_values(array_map(static fn (array $row): Column => new Column(
            name: (string) $row['name'],
            type: (string) $row['type'],
            nullable: ((int) $row['notnull']) === 0,
            default: $row['dflt_value'],
            primary: ((int) $row['pk']) > 0,
        ), $rows));
    }

    /**
     * @return list<Column>
     */
    private function mysqlColumns(string $table, ?string $database): array
    {
        $schema = $database ?: $this->defaultDatabase;

        if ($schema === null || $schema === '') {
            throw new RuntimeException('Select a database first.');
        }

        $statement = $this->pdo()->prepare(
            'SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, COLUMN_KEY, EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION',
        );
        $statement->execute([$schema, $table]);

        return array_values(array_map(static fn (array $row): Column => new Column(
            name: (string) $row['COLUMN_NAME'],
            type: (string) $row['COLUMN_TYPE'],
            nullable: $row['IS_NULLABLE'] === 'YES',
            default: $row['COLUMN_DEFAULT'],
            primary: $row['COLUMN_KEY'] === 'PRI',
            extra: (string) $row['EXTRA'],
        ), $statement->fetchAll()));
    }

    private function useDatabase(?string $database): void
    {
        if ($this->driver !== Driver::Mysql) {
            return;
        }

        $schema = $database ?: $this->defaultDatabase;

        if ($schema === null || $schema === '') {
            return;
        }

        $this->pdo()->exec('USE '.Identifier::quote($schema, $this->driver));
    }

    private function qualify(string $table, ?string $database): string
    {
        $quotedTable = Identifier::quote($table, $this->driver);

        if ($this->driver === Driver::Mysql) {
            $schema = $database ?: $this->defaultDatabase;

            if ($schema === null || $schema === '') {
                throw new RuntimeException('Select a database first.');
            }

            return Identifier::quote($schema, $this->driver).'.'.$quotedTable;
        }

        return $quotedTable;
    }

    /**
     * @param  array<string, mixed>  $primaryKey
     * @param  list<mixed>  $bindings
     */
    private function wherePrimaryKey(array $primaryKey, array &$bindings): string
    {
        $parts = [];

        foreach ($primaryKey as $column => $value) {
            $parts[] = Identifier::quote((string) $column, $this->driver).' = ?';
            $bindings[] = $value;
        }

        return implode(' AND ', $parts);
    }

    /**
     * @param  array<string, mixed>  $primaryKey
     */
    private function assertPrimaryKey(array $primaryKey): void
    {
        if ($primaryKey === []) {
            throw new RuntimeException('This table has no primary key, so rows cannot be edited that way.');
        }
    }

    /**
     * @return list<string>
     */
    private function statementColumns(PDOStatement $statement): array
    {
        $columns = [];

        for ($i = 0; $i < $statement->columnCount(); $i++) {
            $meta = $statement->getColumnMeta($i);
            $columns[] = is_array($meta) ? (string) $meta['name'] : 'column_'.$i;
        }

        return $columns;
    }

    private function pdo(): PDO
    {
        if (! $this->pdo instanceof PDO) {
            $this->connect();
        }

        return $this->pdo;
    }

    private static function expandHome(string $path): string
    {
        if (str_starts_with($path, '~/')) {
            $home = $_SERVER['HOME'] ?? '';

            return rtrim($home, '/').substr($path, 1);
        }

        return $path;
    }
}
