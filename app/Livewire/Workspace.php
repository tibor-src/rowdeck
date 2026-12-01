<?php

namespace App\Livewire;

use App\Database\Driver;
use App\Database\Engine;
use App\Database\EngineFactory;
use App\Database\QueryResult;
use App\Database\TunnelPool;
use App\Models\SavedConnection;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use RuntimeException;
use Throwable;

#[Layout('components.layouts.app')]
#[Title('Rowdeck')]
class Workspace extends Component
{
    public const COLLAPSED_SIDEBAR_WIDTH = 52;

    public const SIDEBAR_MIN = 180;

    public const SIDEBAR_MAX = 480;

    public const QUERY_MIN = 80;

    public const QUERY_MAX = 560;

    public const EDITOR_MIN = 120;

    public const EDITOR_MAX = 480;

    public ?int $connectionId = null;

    public ?string $selectedDatabase = null;

    public ?string $selectedTable = null;

    public string $tab = 'browse';

    public int $page = 1;

    public int $perPage = 50;

    public string $sql = '';

    public bool $showForm = false;

    public ?int $editingConnectionId = null;

    public ?string $flash = null;

    public ?string $error = null;

    /** @var array<int, string> */
    public array $primaryKeyColumns = [];

    /** @var array<string, mixed>|null */
    public ?array $selectedPrimaryKey = null;

    /** @var array<string, mixed> */
    public array $editValues = [];

    public bool $inserting = false;

    public bool $confirming = false;

    public string $confirmMessage = '';

    public string $confirmAction = '';

    /** @var list<string> */
    public array $expandedDatabases = [];

    public ?int $queryAffected = null;

    public ?string $queryError = null;

    public bool $queryTruncated = false;

    public bool $connectionsCollapsed = false;

    public int $sidebarWidth = 256;

    public int $queryHeight = 160;

    public int $editorHeight = 224;

    /**
     * @var array<string, QueryResult>
     */
    private static array $queryResultBag = [];

    public function createConnection(): void
    {
        $this->editingConnectionId = null;
        $this->showForm = true;
    }

    public function editConnection(int $id): void
    {
        $this->editingConnectionId = $id;
        $this->showForm = true;
    }

    #[On('close-connection-form')]
    public function closeForm(): void
    {
        $this->showForm = false;
        $this->editingConnectionId = null;
    }

    #[On('connection-saved')]
    public function onConnectionSaved(int $id): void
    {
        $this->showForm = false;
        $this->editingConnectionId = null;
        $this->connect($id);
    }

    public function connect(int $id): void
    {
        $this->resetWorkspaceState();

        try {
            $connection = SavedConnection::query()->findOrFail($id);
            $this->engineFor($connection);
            $this->connectionId = $id;
            $this->selectedDatabase = $connection->driver === Driver::Sqlite
                ? 'main'
                : ($connection->database ?: null);

            if ($this->selectedDatabase !== null) {
                $this->expandDatabase($this->selectedDatabase);
            }
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
        }
    }

    public function disconnect(): void
    {
        if ($this->connectionId) {
            app(TunnelPool::class)->release($this->connectionId);
        }

        $this->connectionId = null;
        $this->resetWorkspaceState();
    }

    public function deleteConnection(int $id): void
    {
        if ($this->connectionId === $id) {
            $this->disconnect();
        }

        SavedConnection::query()->whereKey($id)->delete();
        $this->flash = 'Connection removed.';
    }

    public function toggleConnections(): void
    {
        $this->connectionsCollapsed = ! $this->connectionsCollapsed;
    }

    public function resizePane(string $pane, int $size): void
    {
        $size = max(0, $size);

        match ($pane) {
            'sidebar' => $this->sidebarWidth = max(self::SIDEBAR_MIN, min(self::SIDEBAR_MAX, $size)),
            'query' => $this->queryHeight = max(self::QUERY_MIN, min(self::QUERY_MAX, $size)),
            'editor' => $this->editorHeight = max(self::EDITOR_MIN, min(self::EDITOR_MAX, $size)),
            default => throw new InvalidArgumentException("Unknown pane [{$pane}]."),
        };
    }

    public function selectDatabase(string $database): void
    {
        $this->selectedDatabase = $database;
        $this->expandDatabase($database);
        $this->selectedTable = null;
        $this->page = 1;
        $this->clearEditor();
    }

    public function toggleDatabaseExpanded(string $database): void
    {
        if (in_array($database, $this->expandedDatabases, true)) {
            $this->expandedDatabases = array_values(array_filter(
                $this->expandedDatabases,
                fn (string $name): bool => $name !== $database,
            ));

            return;
        }

        $this->expandDatabase($database);
    }

    public function selectTable(string $table, ?string $database = null): void
    {
        if ($database !== null) {
            $this->selectedDatabase = $database;
            $this->expandDatabase($database);
        }

        $this->selectedTable = $table;
        $this->page = 1;
        $this->tab = 'browse';
        $this->clearEditor();
        $this->primaryKeyColumns = $this->engine()->primaryKey($table, $this->selectedDatabase);
    }

    public function nextPage(): void
    {
        $this->page++;
        $this->clearEditor();
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
        $this->clearEditor();
    }

    public function startInsert(): void
    {
        if (! $this->selectedTable) {
            return;
        }

        $this->inserting = true;
        $this->selectedPrimaryKey = null;
        $this->editValues = [];

        foreach ($this->engine()->columns($this->selectedTable, $this->selectedDatabase) as $column) {
            $this->editValues[$column->name] = $column->default === null ? '' : (string) $column->default;
        }
    }

    public function startEdit(int $index): void
    {
        $row = $this->rowAt($index);

        if ($row === null) {
            return;
        }

        if ($this->primaryKeyColumns === []) {
            $this->error = 'This table has no primary key, so rows cannot be edited inline.';

            return;
        }

        $this->inserting = false;
        $this->selectedPrimaryKey = $this->primaryKeyFrom($row);
        $this->editValues = [];

        foreach ($row as $column => $value) {
            $this->editValues[$column] = $value === null ? '' : (string) $value;
        }
    }

    public function requestDelete(int $index): void
    {
        $row = $this->rowAt($index);

        if ($row === null) {
            return;
        }

        if ($this->primaryKeyColumns === []) {
            $this->error = 'This table has no primary key, so rows cannot be deleted that way.';

            return;
        }

        $this->selectedPrimaryKey = $this->primaryKeyFrom($row);
        $this->confirmAction = 'delete';
        $this->confirmMessage = 'Delete this row? This cannot be undone.';
        $this->confirming = true;
    }

    public function requestSave(): void
    {
        if ($this->inserting) {
            $this->confirmAction = 'insert';
            $this->confirmMessage = 'Insert this row?';
        } else {
            $this->confirmAction = 'update';
            $this->confirmMessage = 'Save these changes to the selected row?';
        }

        $this->confirming = true;
    }

    public function cancelEditor(): void
    {
        $this->clearEditor();
    }

    public function cancelConfirm(): void
    {
        $this->confirming = false;
        $this->confirmAction = '';
        $this->confirmMessage = '';
    }

    public function confirmMutation(): void
    {
        $action = $this->confirmAction;
        $this->cancelConfirm();

        try {
            match ($action) {
                'insert' => $this->performInsert(),
                'update' => $this->performUpdate(),
                'delete' => $this->performDelete(),
                default => null,
            };
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
        }
    }

    public function runQuery(?string $sql = null): void
    {
        if ($sql !== null) {
            $this->sql = $sql;
        }

        $this->forgetQueryResult();
        $this->queryAffected = null;
        $this->queryError = null;
        $this->queryTruncated = false;

        if (trim($this->sql) === '') {
            $this->queryError = 'SQL is empty.';

            return;
        }

        try {
            $result = $this->engine()->query($this->sql, $this->selectedDatabase);
            $this->applyQueryResult($result);
        } catch (Throwable $e) {
            $this->queryError = $e->getMessage();
        }
    }

    public function render(): View
    {
        $connections = SavedConnection::query()->orderBy('name')->get();
        $databases = [];
        $tablesByDatabase = [];
        $columns = [];
        $page = null;
        $connected = null;

        if ($this->connectionId) {
            try {
                $connected = SavedConnection::query()->find($this->connectionId);
                $engine = $this->engine();
                $databases = $engine->databases();
                $tablesByDatabase = $this->tablesForExpandedDatabases($engine, $databases);

                if ($this->selectedTable) {
                    $columns = $engine->columns($this->selectedTable, $this->selectedDatabase);
                    $this->primaryKeyColumns = $engine->primaryKey($this->selectedTable, $this->selectedDatabase);

                    if ($this->tab === 'browse') {
                        $page = $engine->rows($this->selectedTable, $this->selectedDatabase, $this->page, $this->perPage);
                    }
                }
            } catch (Throwable $e) {
                $this->error = $e->getMessage();
            }
        }

        $storedQuery = $this->storedQueryResult();

        if ($this->queryError === null && $this->queryAffected !== null && $storedQuery === null) {
            $this->queryError = 'Query ran but results could not be loaded.';
        }

        return view('livewire.workspace', [
            'connections' => $connections,
            'databases' => $databases,
            'tablesByDatabase' => $tablesByDatabase,
            'columns' => $columns,
            'rowPage' => $page,
            'connected' => $connected,
            'queryColumns' => $storedQuery?->columns,
            'queryRows' => $storedQuery === null ? [] : $storedQuery->rows,
        ]);
    }

    private function performInsert(): void
    {
        if (! $this->selectedTable) {
            return;
        }

        $values = $this->editValues;

        foreach ($this->primaryKeyColumns as $column) {
            if (($values[$column] ?? '') === '') {
                unset($values[$column]);
            }
        }

        $this->engine()->insert($this->selectedTable, $this->selectedDatabase, $values);
        $this->flash = 'Row inserted.';
        $this->clearEditor();
    }

    private function performUpdate(): void
    {
        if (! $this->selectedTable || $this->selectedPrimaryKey === null) {
            return;
        }

        $this->engine()->update($this->selectedTable, $this->selectedDatabase, $this->selectedPrimaryKey, $this->editValues);
        $this->flash = 'Row updated.';
        $this->clearEditor();
    }

    private function performDelete(): void
    {
        if (! $this->selectedTable || $this->selectedPrimaryKey === null) {
            return;
        }

        $this->engine()->delete($this->selectedTable, $this->selectedDatabase, $this->selectedPrimaryKey);
        $this->flash = 'Row deleted.';
        $this->clearEditor();
    }

    private function applyQueryResult(QueryResult $result): void
    {
        if (! $result->ok) {
            $this->forgetQueryResult();
            $this->queryError = $result->error;

            return;
        }

        $this->persistQueryResult($result);
        $this->queryAffected = $result->affectedRows;
        $this->queryTruncated = $result->truncated;
    }

    private function queryResultCacheKey(): string
    {
        return 'rowdeck.query-result.'.$this->getId();
    }

    private function persistQueryResult(QueryResult $result): void
    {
        $id = $this->getId();
        self::$queryResultBag[$id] = $result;
        Cache::put($this->queryResultCacheKey(), $result->payload(), now()->addDay());
    }

    private function storedQueryResult(): ?QueryResult
    {
        $id = $this->getId();

        if (isset(self::$queryResultBag[$id])) {
            return self::$queryResultBag[$id];
        }

        $hydrated = QueryResult::fromStored(Cache::get($this->queryResultCacheKey()));

        if ($hydrated instanceof QueryResult) {
            self::$queryResultBag[$id] = $hydrated;
        }

        return $hydrated;
    }

    private function forgetQueryResult(): void
    {
        unset(self::$queryResultBag[$this->getId()]);
        Cache::forget($this->queryResultCacheKey());
    }

    /**
     * @return array<string, mixed>|null
     */
    private function rowAt(int $index): ?array
    {
        if (! $this->selectedTable) {
            return null;
        }

        return $this->engine()->rows($this->selectedTable, $this->selectedDatabase, $this->page, $this->perPage)->rows[$index] ?? null;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function primaryKeyFrom(array $row): array
    {
        $keys = [];

        foreach ($this->primaryKeyColumns as $column) {
            if (! array_key_exists($column, $row)) {
                throw new RuntimeException("Primary key column {$column} is missing from the row.");
            }

            $keys[$column] = $row[$column];
        }

        return $keys;
    }

    private function engine(): Engine
    {
        if (! $this->connectionId) {
            throw new RuntimeException('Connect to a database first.');
        }

        return $this->engineFor(SavedConnection::query()->findOrFail($this->connectionId));
    }

    private function engineFor(SavedConnection $connection): Engine
    {
        return app(EngineFactory::class)->open($connection)->engine;
    }

    /**
     * @param  list<string>  $databases
     * @return array<string, list<string>>
     */
    private function tablesForExpandedDatabases(Engine $engine, array $databases): array
    {
        $tablesByDatabase = [];

        foreach ($this->expandedDatabases as $database) {
            if (! in_array($database, $databases, true)) {
                continue;
            }

            $tablesByDatabase[$database] = $engine->tables($database);
        }

        return $tablesByDatabase;
    }

    private function expandDatabase(string $database): void
    {
        if (! in_array($database, $this->expandedDatabases, true)) {
            $this->expandedDatabases[] = $database;
        }
    }

    private function resetWorkspaceState(): void
    {
        $this->selectedDatabase = null;
        $this->selectedTable = null;
        $this->expandedDatabases = [];
        $this->tab = 'browse';
        $this->page = 1;
        $this->sql = '';
        $this->flash = null;
        $this->error = null;
        $this->forgetQueryResult();
        $this->queryAffected = null;
        $this->queryError = null;
        $this->queryTruncated = false;
        $this->clearEditor();
    }

    private function clearEditor(): void
    {
        $this->inserting = false;
        $this->selectedPrimaryKey = null;
        $this->editValues = [];
        $this->confirming = false;
        $this->confirmAction = '';
        $this->confirmMessage = '';
    }
}
