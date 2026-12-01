@php
    $native = (bool) config('nativephp-internal.running');
@endphp

<div class="relative flex h-full min-h-0 flex-col">
    <header
        data-titlebar
        class="rd-titlebar flex h-11 shrink-0 items-center gap-3 border-b border-line bg-surface px-3 text-sm {{ $native ? 'rd-titlebar-native' : '' }}"
    >
        <x-mark :size="20" />
        <div class="min-w-0 flex-1 truncate text-ink">
            @if ($connected)
                {{ $connected->name }}
                @if ($selectedDatabase)
                    <span class="text-subtle">/</span> {{ $selectedDatabase }}
                @endif
                @if ($selectedTable)
                    <span class="text-subtle">/</span> {{ $selectedTable }}
                @endif
            @else
                <span class="text-subtle">Select a connection</span>
            @endif
        </div>
        <div class="ml-auto flex shrink-0 items-center gap-3">
            @if ($connectionId)
                <button type="button" wire:click="disconnect" class="rd-no-drag text-xs text-muted hover:text-ink">Disconnect</button>
                <span data-connection-status="connected" class="text-xs font-medium text-success">Connected</span>
            @endif
        </div>
    </header>

    <div class="relative flex min-h-0 flex-1">
        <aside
            data-pane="connections"
            @class([
                'flex shrink-0 flex-col border-r border-line bg-surface',
                'items-center' => $connectionsCollapsed,
            ])
            style="width: {{ $connectionsCollapsed ? \App\Livewire\Workspace::COLLAPSED_SIDEBAR_WIDTH : $sidebarWidth }}px"
        >
            <div @class([
                'flex border-b border-line',
                'w-full flex-col items-center gap-2 px-1 py-2' => $connectionsCollapsed,
                'items-center justify-between px-3 py-3' => ! $connectionsCollapsed,
            ])>
                <div @class([
                    'flex min-w-0 items-center gap-2',
                    'flex-col' => $connectionsCollapsed,
                ])>
                    <x-mark :size="24" />
                    <div @class(['min-w-0', 'hidden' => $connectionsCollapsed])>
                        <p class="text-sm font-semibold tracking-wide">Rowdeck</p>
                        <p class="text-[11px] text-subtle">Local database client</p>
                    </div>
                </div>
                <div @class([
                    'flex items-center gap-1',
                    'flex-col' => $connectionsCollapsed,
                ])>
                    <button
                        type="button"
                        wire:click="toggleConnections"
                        aria-expanded="{{ $connectionsCollapsed ? 'false' : 'true' }}"
                        aria-controls="connection-list"
                        title="{{ $connectionsCollapsed ? 'Expand connections' : 'Collapse connections' }}"
                        class="rounded px-1.5 py-1 text-muted hover:bg-fill hover:text-ink"
                    >
                        @if ($connectionsCollapsed)
                            <span class="sr-only">Expand connections</span>
                            <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                <path d="M6 3.5 11 8 6 12.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        @else
                            <span class="sr-only">Collapse connections</span>
                            <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                <path d="M10 3.5 5 8l5 4.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        @endif
                    </button>
                    <button type="button" wire:click="createConnection" class="rounded bg-accent px-2 py-1 text-xs font-medium text-white hover:bg-accent-hover">
                        {{ $connectionsCollapsed ? '+' : 'New' }}
                    </button>
                </div>
            </div>
            <div id="connection-list" class="min-h-0 flex-1 overflow-y-auto p-2">
                @unless ($connectionsCollapsed)
                    @forelse ($connections as $connection)
                        <div class="mb-1" data-connection-node="{{ $connection->id }}">
                            <div class="group flex items-center rounded px-2 py-2 text-sm {{ $connectionId === $connection->id ? 'bg-fill text-ink' : 'text-muted hover:bg-fill' }}">
                                <button type="button" wire:click="connect({{ $connection->id }})" class="min-w-0 flex-1 text-left">
                                    <span class="block truncate">{{ $connection->name }}</span>
                                    <span class="block text-[11px] uppercase tracking-wide text-subtle">{{ $connection->driver->value }}</span>
                                </button>
                                <button type="button" wire:click="editConnection({{ $connection->id }})" class="hidden rounded px-1 text-xs text-subtle group-hover:inline hover:text-ink">Edit</button>
                                <button type="button" wire:click="deleteConnection({{ $connection->id }})" wire:confirm="Remove this saved connection?" class="hidden rounded px-1 text-xs text-subtle group-hover:inline hover:text-danger">Del</button>
                            </div>
                            @if ($connectionId === $connection->id)
                                <ul class="ml-3 border-l border-line py-1" data-schema-tree>
                                    @forelse ($databases as $database)
                                        <li class="mb-0.5" data-database-node="{{ $database }}">
                                            <div class="flex items-center rounded {{ $selectedDatabase === $database ? 'bg-fill text-ink' : 'text-muted hover:bg-fill hover:text-ink' }}">
                                                <button type="button" wire:click="toggleDatabaseExpanded({{ \Illuminate\Support\Js::from($database) }})" class="px-1 text-[10px] text-subtle hover:text-ink" aria-label="{{ in_array($database, $expandedDatabases, true) ? 'Collapse' : 'Expand' }} {{ $database }}">
                                                    {{ in_array($database, $expandedDatabases, true) ? '▾' : '▸' }}
                                                </button>
                                                <button type="button" wire:click="selectDatabase({{ \Illuminate\Support\Js::from($database) }})" class="min-w-0 flex-1 truncate py-1 pr-2 text-left text-sm">
                                                    {{ $database }}
                                                </button>
                                            </div>
                                            @if (in_array($database, $expandedDatabases, true))
                                                <ul class="ml-3 border-l border-line">
                                                    @forelse ($tablesByDatabase[$database] ?? [] as $table)
                                                        <li>
                                                            <button type="button" wire:click="selectTable({{ \Illuminate\Support\Js::from($table) }}, {{ \Illuminate\Support\Js::from($database) }})" data-table-node="{{ $table }}" data-parent-database="{{ $database }}" class="mb-0.5 block w-full truncate rounded py-1 pl-3 pr-2 text-left text-sm {{ $selectedTable === $table && $selectedDatabase === $database ? 'bg-selected text-selected-ink' : 'text-muted hover:bg-fill hover:text-ink' }}">
                                                                {{ $table }}
                                                            </button>
                                                        </li>
                                                    @empty
                                                        <li class="px-3 py-1 text-xs text-subtle">No tables</li>
                                                    @endforelse
                                                </ul>
                                            @endif
                                        </li>
                                    @empty
                                        <li class="px-2 py-1 text-xs text-subtle">No databases</li>
                                    @endforelse
                                </ul>
                            @endif
                        </div>
                    @empty
                        <p class="px-2 py-6 text-center text-xs text-subtle">No saved connections yet.</p>
                    @endforelse
                @endunless
            </div>
            @unless ($connectionsCollapsed)
                <div class="border-t border-line px-3 py-3">
                    <p class="text-sm font-medium text-ink">About Rowdeck</p>
                    <p class="text-[11px] text-subtle">v{{ config('nativephp.version') }} · SQLite and MySQL</p>
                </div>
            @endunless
        </aside>
        @unless ($connectionsCollapsed)
            <x-pane-resizer
                pane="sidebar"
                :current="$sidebarWidth"
                :min="\App\Livewire\Workspace::SIDEBAR_MIN"
                :max="\App\Livewire\Workspace::SIDEBAR_MAX"
            />
        @endunless

        <div class="flex min-w-0 flex-1 flex-col bg-canvas">
            @if ($flash)
                <div class="border-b border-line bg-success-bg px-4 py-2 text-sm text-success">{{ $flash }}</div>
            @endif
            @if ($error)
                <div class="border-b border-line bg-danger-bg px-4 py-2 text-sm text-danger">{{ $error }}</div>
            @endif

            @if ($connectionId)
                <div class="flex min-h-0 flex-1">
                    <section class="flex min-w-0 flex-1 flex-col">
                        <div class="flex gap-1 border-b border-line bg-surface px-3 py-2 text-xs">
                            <button type="button" wire:click="$set('tab', 'browse')" class="rounded px-3 py-1 {{ $tab === 'browse' ? 'bg-fill text-ink' : 'text-muted hover:text-ink' }}">Browse</button>
                            <button type="button" wire:click="$set('tab', 'structure')" class="rounded px-3 py-1 {{ $tab === 'structure' ? 'bg-fill text-ink' : 'text-muted hover:text-ink' }}">Structure</button>
                            <button type="button" wire:click="$set('tab', 'query')" class="rounded px-3 py-1 {{ $tab === 'query' ? 'bg-fill text-ink' : 'text-muted hover:text-ink' }}">Query</button>
                        </div>

                        <div @class(['flex min-h-0 flex-1 flex-col', 'hidden' => $tab !== 'browse'])>
                            @if ($selectedTable && $rowPage)
                                <div class="flex items-center justify-between border-b border-line bg-surface px-3 py-2 text-xs text-muted">
                                    <div class="flex items-center gap-2">
                                        <button type="button" wire:click="startInsert" class="rounded bg-fill px-2 py-1 text-ink hover:bg-fill-strong">Insert</button>
                                        <span>{{ $rowPage->total }} rows</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <button type="button" wire:click="previousPage" @disabled($rowPage->page <= 1) class="rounded px-2 py-1 hover:bg-fill disabled:opacity-40">Prev</button>
                                        <span>Page {{ $rowPage->page }} / {{ $rowPage->lastPage() }}</span>
                                        <button type="button" wire:click="nextPage" @disabled($rowPage->page >= $rowPage->lastPage()) class="rounded px-2 py-1 hover:bg-fill disabled:opacity-40">Next</button>
                                    </div>
                                </div>
                                <div data-pane="browse" class="min-h-0 flex-1 overflow-auto">
                                    <table class="min-w-full text-left text-xs">
                                        <thead class="sticky top-0 bg-surface text-muted">
                                            <tr>
                                                <th class="px-2 py-2 font-medium"> </th>
                                                @foreach ($rowPage->columns as $column)
                                                    <th class="whitespace-nowrap px-2 py-2 font-medium">{{ $column }}</th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($rowPage->rows as $index => $row)
                                                <tr class="border-t border-line hover:bg-fill">
                                                    <td class="px-2 py-1">
                                                        <button type="button" wire:click="startEdit({{ $index }})" class="text-accent hover:underline">Edit</button>
                                                        <button type="button" wire:click="requestDelete({{ $index }})" class="ml-1 text-danger hover:underline">Del</button>
                                                    </td>
                                                    @foreach ($rowPage->columns as $column)
                                                        <td class="max-w-xs truncate px-2 py-1 font-mono text-ink" title="{{ $row[$column] }}">{{ $row[$column] === null ? 'NULL' : $row[$column] }}</td>
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="flex flex-1 items-center justify-center text-sm text-subtle">Select a table to browse rows.</div>
                            @endif
                        </div>
                        <div @class(['flex min-h-0 flex-1 flex-col', 'hidden' => $tab !== 'structure'])>
                            @if ($selectedTable)
                                <div data-pane="structure" class="flex-1 overflow-auto p-3">
                                    <table class="min-w-full text-left text-sm">
                                        <thead class="text-xs uppercase tracking-wide text-subtle">
                                            <tr>
                                                <th class="px-2 py-2">Column</th>
                                                <th class="px-2 py-2">Type</th>
                                                <th class="px-2 py-2">Null</th>
                                                <th class="px-2 py-2">Default</th>
                                                <th class="px-2 py-2">Key</th>
                                                <th class="px-2 py-2">Extra</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($columns as $column)
                                                <tr class="border-t border-line font-mono text-xs">
                                                    <td class="px-2 py-2">{{ $column->name }}</td>
                                                    <td class="px-2 py-2 text-ink">{{ $column->type }}</td>
                                                    <td class="px-2 py-2">{{ $column->nullable ? 'YES' : 'NO' }}</td>
                                                    <td class="px-2 py-2 text-muted">{{ $column->default === null ? 'NULL' : $column->default }}</td>
                                                    <td class="px-2 py-2">{{ $column->primary ? 'PRI' : '' }}</td>
                                                    <td class="px-2 py-2 text-muted">{{ $column->extra }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="flex flex-1 items-center justify-center text-sm text-subtle">Select a table to inspect its structure.</div>
                            @endif
                        </div>
                        <form
                            wire:submit.prevent="runQuery"
                            x-on:submit="$wire.sql = $refs.querySql.value"
                            @class(['flex min-h-0 flex-1 flex-col', 'hidden' => $tab !== 'query'])
                        >
                            <textarea
                                x-ref="querySql"
                                data-pane="query"
                                data-query-sql
                                wire:model.live.blur="sql"
                                x-on:keydown.meta.enter.prevent="$wire.sql = $el.value; $wire.runQuery()"
                                x-on:keydown.ctrl.enter.prevent="$wire.sql = $el.value; $wire.runQuery()"
                                placeholder="SELECT * FROM ..."
                                class="w-full shrink-0 resize-none border-b border-line bg-raised px-3 py-3 font-mono text-sm text-ink outline-none"
                                style="height: {{ $queryHeight }}px"
                            >{{ $sql }}</textarea>
                            <x-pane-resizer
                                pane="query"
                                direction="vertical"
                                :current="$queryHeight"
                                :min="\App\Livewire\Workspace::QUERY_MIN"
                                :max="\App\Livewire\Workspace::QUERY_MAX"
                            />
                            <div class="flex items-center justify-between border-b border-line bg-surface px-3 py-2">
                                <span class="text-xs text-subtle">⌘/Ctrl + Enter to run</span>
                                <button
                                    type="submit"
                                    data-query-run
                                    wire:loading.attr="disabled"
                                    wire:loading.class="opacity-60 cursor-wait"
                                    wire:target="runQuery"
                                    x-on:mousedown="$wire.sql = $refs.querySql.value"
                                    class="rounded bg-accent px-3 py-1 text-sm text-white hover:bg-accent-hover disabled:cursor-wait disabled:opacity-60"
                                >
                                    <span wire:loading.remove wire:target="runQuery">Run</span>
                                    <span wire:loading wire:target="runQuery">Running…</span>
                                </button>
                            </div>
                            <div data-pane="results" class="flex min-h-0 flex-1 flex-col">
                                @if ($queryError)
                                    <pre class="flex-1 overflow-auto p-3 text-sm text-danger">{{ $queryError }}</pre>
                                @elseif ($queryColumns !== null)
                                    <div class="flex items-center justify-between px-3 py-2 text-xs text-subtle">
                                        {{ $queryAffected }} row(s)
                                        @if ($queryTruncated)
                                            <span data-query-truncated>showing first {{ \App\Database\PdoEngine::QUERY_MAX_ROWS }}</span>
                                        @endif
                                    </div>
                                    <div class="min-h-0 flex-1 overflow-auto">
                                        <table class="min-w-full text-left text-xs">
                                            <thead class="sticky top-0 bg-surface text-muted">
                                                <tr>
                                                    @foreach ($queryColumns as $column)
                                                        <th class="px-2 py-2 font-medium">{{ $column }}</th>
                                                    @endforeach
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($queryRows as $row)
                                                    <tr class="border-t border-line">
                                                        @foreach ($queryColumns as $column)
                                                            <td class="max-w-xs truncate px-2 py-1 font-mono">{{ $row[$column] === null ? 'NULL' : (is_scalar($row[$column]) ? $row[$column] : json_encode($row[$column])) }}</td>
                                                        @endforeach
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="flex flex-1 items-center justify-center text-sm text-subtle">Run a query to see results.</div>
                                @endif
                            </div>
                        </form>
                    </section>
                </div>
            @else
                <div class="flex flex-1 items-center justify-center text-sm text-subtle">
                    Save a SQLite or MySQL connection to get started.
                </div>
            @endif
        </div>

        @if ($showForm)
            <div class="absolute inset-0 z-20 flex items-start justify-center p-8" style="background: var(--rd-overlay)">
                <livewire:connection-form :editing-id="$editingConnectionId" :key="'form-'.($editingConnectionId ?? 'new')" />
            </div>
        @endif

        @if ($inserting || $selectedPrimaryKey)
            <div
                data-pane="editor"
                class="absolute inset-x-0 bottom-0 z-10 flex flex-col border-t border-line bg-surface"
                style="height: {{ $editorHeight }}px"
            >
                <x-pane-resizer
                    pane="editor"
                    direction="vertical"
                    invert
                    target="parent"
                    :current="$editorHeight"
                    :min="\App\Livewire\Workspace::EDITOR_MIN"
                    :max="\App\Livewire\Workspace::EDITOR_MAX"
                />
                <div class="flex items-center justify-between px-4 py-2 text-sm">
                    <span>{{ $inserting ? 'Insert row' : 'Edit row' }}</span>
                    <div class="flex gap-2">
                        <button type="button" wire:click="cancelEditor" class="rounded px-2 py-1 text-muted hover:bg-fill">Cancel</button>
                        <button type="button" wire:click="requestSave" class="rounded bg-accent px-3 py-1 text-white hover:bg-accent-hover">Save</button>
                    </div>
                </div>
                <div class="grid min-h-0 flex-1 grid-cols-3 gap-3 overflow-auto px-4 pb-4">
                    @foreach ($editValues as $column => $value)
                        <label class="text-xs text-muted">
                            {{ $column }}
                            <input wire:model="editValues.{{ $column }}" class="mt-1 w-full rounded border border-line bg-raised px-2 py-1 font-mono text-sm text-ink" />
                        </label>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($confirming)
            <div class="absolute inset-0 z-30 flex items-center justify-center" style="background: var(--rd-overlay)">
                <div class="w-full max-w-sm rounded-lg border border-line bg-surface p-4">
                    <p class="text-sm text-ink">{{ $confirmMessage }}</p>
                    <div class="mt-4 flex justify-end gap-2">
                        <button type="button" wire:click="cancelConfirm" class="rounded px-3 py-1 text-sm text-muted hover:bg-fill">Cancel</button>
                        <button type="button" wire:click="confirmMutation" class="rounded bg-accent px-3 py-1 text-sm text-white hover:bg-accent-hover">Confirm</button>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
