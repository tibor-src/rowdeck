<div class="relative flex h-full min-h-0">
    <aside
        data-pane="connections"
        @class([
            'flex shrink-0 flex-col border-r border-zinc-800 bg-zinc-900',
            'items-center' => $connectionsCollapsed,
        ])
        style="width: {{ $connectionsCollapsed ? \App\Livewire\Workspace::COLLAPSED_SIDEBAR_WIDTH : $sidebarWidth }}px"
    >
        <div @class([
            'flex border-b border-zinc-800',
            'w-full flex-col items-center gap-2 px-1 py-2' => $connectionsCollapsed,
            'items-center justify-between px-3 py-3' => ! $connectionsCollapsed,
        ])>
            <div @class([
                'flex min-w-0 items-center gap-2',
                'flex-col' => $connectionsCollapsed,
            ])>
                <x-mark class="h-7 w-7" />
                <div @class(['min-w-0', 'hidden' => $connectionsCollapsed])>
                    <p class="text-sm font-semibold tracking-wide">Rowdeck</p>
                    <p class="text-[11px] text-zinc-500">Local database client</p>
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
                    class="rounded px-1.5 py-1 text-zinc-400 hover:bg-zinc-800 hover:text-white"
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
                <button type="button" wire:click="createConnection" class="rounded bg-sky-600 px-2 py-1 text-xs font-medium text-white hover:bg-sky-500">
                    {{ $connectionsCollapsed ? '+' : 'New' }}
                </button>
            </div>
        </div>
        <div id="connection-list" class="min-h-0 flex-1 overflow-y-auto p-2">
            @unless ($connectionsCollapsed)
                @forelse ($connections as $connection)
                    <div class="mb-1" data-connection-node="{{ $connection->id }}">
                        <div class="group flex items-center rounded px-2 py-2 text-sm {{ $connectionId === $connection->id ? 'bg-zinc-800 text-white' : 'text-zinc-300 hover:bg-zinc-800/70' }}">
                            <button type="button" wire:click="connect({{ $connection->id }})" class="min-w-0 flex-1 text-left">
                                <span class="block truncate">{{ $connection->name }}</span>
                                <span class="block text-[11px] uppercase tracking-wide text-zinc-500">{{ $connection->driver->value }}</span>
                            </button>
                            <button type="button" wire:click="editConnection({{ $connection->id }})" class="hidden rounded px-1 text-xs text-zinc-400 group-hover:inline hover:text-white">Edit</button>
                            <button type="button" wire:click="deleteConnection({{ $connection->id }})" wire:confirm="Remove this saved connection?" class="hidden rounded px-1 text-xs text-zinc-400 group-hover:inline hover:text-red-400">Del</button>
                        </div>
                        @if ($connectionId === $connection->id)
                            <ul class="ml-3 border-l border-zinc-800 py-1" data-schema-tree>
                                @forelse ($databases as $database)
                                    <li class="mb-0.5" data-database-node="{{ $database }}">
                                        <div class="flex items-center rounded {{ $selectedDatabase === $database ? 'bg-zinc-800 text-white' : 'text-zinc-400 hover:bg-zinc-800/70 hover:text-zinc-100' }}">
                                            <button type="button" wire:click="toggleDatabaseExpanded({{ \Illuminate\Support\Js::from($database) }})" class="px-1 text-[10px] text-zinc-500 hover:text-zinc-200" aria-label="{{ in_array($database, $expandedDatabases, true) ? 'Collapse' : 'Expand' }} {{ $database }}">
                                                {{ in_array($database, $expandedDatabases, true) ? '▾' : '▸' }}
                                            </button>
                                            <button type="button" wire:click="selectDatabase({{ \Illuminate\Support\Js::from($database) }})" class="min-w-0 flex-1 truncate py-1 pr-2 text-left text-sm">
                                                {{ $database }}
                                            </button>
                                        </div>
                                        @if (in_array($database, $expandedDatabases, true))
                                            <ul class="ml-3 border-l border-zinc-800">
                                                @forelse ($tablesByDatabase[$database] ?? [] as $table)
                                                    <li>
                                                        <button type="button" wire:click="selectTable({{ \Illuminate\Support\Js::from($table) }}, {{ \Illuminate\Support\Js::from($database) }})" data-table-node="{{ $table }}" data-parent-database="{{ $database }}" class="mb-0.5 block w-full truncate rounded py-1 pl-3 pr-2 text-left text-sm {{ $selectedTable === $table && $selectedDatabase === $database ? 'bg-sky-950 text-sky-100' : 'text-zinc-400 hover:bg-zinc-900 hover:text-zinc-100' }}">
                                                            {{ $table }}
                                                        </button>
                                                    </li>
                                                @empty
                                                    <li class="px-3 py-1 text-xs text-zinc-600">No tables</li>
                                                @endforelse
                                            </ul>
                                        @endif
                                    </li>
                                @empty
                                    <li class="px-2 py-1 text-xs text-zinc-600">No databases</li>
                                @endforelse
                            </ul>
                        @endif
                    </div>
                @empty
                    <p class="px-2 py-6 text-center text-xs text-zinc-500">No saved connections yet.</p>
                @endforelse
            @endunless
        </div>
        <div @class([
            'border-t border-zinc-800',
            'px-1 py-2' => $connectionsCollapsed,
            'px-3 py-3' => ! $connectionsCollapsed,
        ])>
            <div @class([
                'flex items-center',
                'justify-center' => $connectionsCollapsed,
                'gap-2.5' => ! $connectionsCollapsed,
            ])>
                <x-mark class="h-8 w-8" />
                <div @class(['min-w-0', 'hidden' => $connectionsCollapsed])>
                    <p class="text-sm font-medium text-zinc-200">About Rowdeck</p>
                    <p class="text-[11px] text-zinc-500">v{{ config('nativephp.version') }} · SQLite and MySQL</p>
                </div>
            </div>
        </div>
    </aside>
    @unless ($connectionsCollapsed)
        <x-pane-resizer
            pane="sidebar"
            :current="$sidebarWidth"
            :min="\App\Livewire\Workspace::SIDEBAR_MIN"
            :max="\App\Livewire\Workspace::SIDEBAR_MAX"
        />
    @endunless

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="flex items-center justify-between border-b border-zinc-800 px-4 py-2 text-sm">
            <div class="flex min-w-0 items-center gap-2 text-zinc-300">
                <x-mark class="h-5 w-5" />
                <div class="truncate">
                @if ($connected)
                    {{ $connected->name }}
                    @if ($selectedDatabase)
                        <span class="text-zinc-500">/</span> {{ $selectedDatabase }}
                    @endif
                    @if ($selectedTable)
                        <span class="text-zinc-500">/</span> {{ $selectedTable }}
                    @endif
                @else
                    <span class="text-zinc-500">Select a connection</span>
                @endif
                </div>
            </div>
            @if ($connectionId)
                <button type="button" wire:click="disconnect" class="text-xs text-zinc-400 hover:text-white">Disconnect</button>
            @endif
        </header>

        @if ($flash)
            <div class="border-b border-emerald-900 bg-emerald-950/40 px-4 py-2 text-sm text-emerald-300">{{ $flash }}</div>
        @endif
        @if ($error)
            <div class="border-b border-red-900 bg-red-950/40 px-4 py-2 text-sm text-red-300">{{ $error }}</div>
        @endif

        @if ($connectionId)
            <div class="flex min-h-0 flex-1">
                <section class="flex min-w-0 flex-1 flex-col">
                    <div class="flex gap-1 border-b border-zinc-800 px-3 py-2 text-xs">
                        <button type="button" wire:click="$set('tab', 'browse')" class="rounded px-3 py-1 {{ $tab === 'browse' ? 'bg-zinc-800 text-white' : 'text-zinc-400 hover:text-white' }}">Browse</button>
                        <button type="button" wire:click="$set('tab', 'structure')" class="rounded px-3 py-1 {{ $tab === 'structure' ? 'bg-zinc-800 text-white' : 'text-zinc-400 hover:text-white' }}">Structure</button>
                        <button type="button" wire:click="$set('tab', 'query')" class="rounded px-3 py-1 {{ $tab === 'query' ? 'bg-zinc-800 text-white' : 'text-zinc-400 hover:text-white' }}">Query</button>
                    </div>

                    @if ($tab === 'browse')
                        @if ($selectedTable && $rowPage)
                            <div class="flex items-center justify-between border-b border-zinc-800 px-3 py-2 text-xs text-zinc-400">
                                <div class="flex items-center gap-2">
                                    <button type="button" wire:click="startInsert" class="rounded bg-zinc-800 px-2 py-1 text-zinc-100 hover:bg-zinc-700">Insert</button>
                                    <span>{{ $rowPage->total }} rows</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="button" wire:click="previousPage" @disabled($rowPage->page <= 1) class="rounded px-2 py-1 hover:bg-zinc-800 disabled:opacity-40">Prev</button>
                                    <span>Page {{ $rowPage->page }} / {{ $rowPage->lastPage() }}</span>
                                    <button type="button" wire:click="nextPage" @disabled($rowPage->page >= $rowPage->lastPage()) class="rounded px-2 py-1 hover:bg-zinc-800 disabled:opacity-40">Next</button>
                                </div>
                            </div>
                            <div data-pane="browse" class="min-h-0 flex-1 overflow-auto">
                                <table class="min-w-full text-left text-xs">
                                    <thead class="sticky top-0 bg-zinc-900 text-zinc-400">
                                        <tr>
                                            <th class="px-2 py-2 font-medium"> </th>
                                            @foreach ($rowPage->columns as $column)
                                                <th class="whitespace-nowrap px-2 py-2 font-medium">{{ $column }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($rowPage->rows as $index => $row)
                                            <tr class="border-t border-zinc-800/80 hover:bg-zinc-900">
                                                <td class="px-2 py-1">
                                                    <button type="button" wire:click="startEdit({{ $index }})" class="text-sky-400 hover:underline">Edit</button>
                                                    <button type="button" wire:click="requestDelete({{ $index }})" class="ml-1 text-red-400 hover:underline">Del</button>
                                                </td>
                                                @foreach ($rowPage->columns as $column)
                                                    <td class="max-w-xs truncate px-2 py-1 font-mono text-zinc-200" title="{{ $row[$column] }}">{{ $row[$column] === null ? 'NULL' : $row[$column] }}</td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="flex flex-1 items-center justify-center text-sm text-zinc-500">Select a table to browse rows.</div>
                        @endif
                    @elseif ($tab === 'structure')
                        @if ($selectedTable)
                            <div data-pane="structure" class="flex-1 overflow-auto p-3">
                                <table class="min-w-full text-left text-sm">
                                    <thead class="text-xs uppercase tracking-wide text-zinc-500">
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
                                            <tr class="border-t border-zinc-800 font-mono text-xs">
                                                <td class="px-2 py-2">{{ $column->name }}</td>
                                                <td class="px-2 py-2 text-zinc-300">{{ $column->type }}</td>
                                                <td class="px-2 py-2">{{ $column->nullable ? 'YES' : 'NO' }}</td>
                                                <td class="px-2 py-2 text-zinc-400">{{ $column->default === null ? 'NULL' : $column->default }}</td>
                                                <td class="px-2 py-2">{{ $column->primary ? 'PRI' : '' }}</td>
                                                <td class="px-2 py-2 text-zinc-400">{{ $column->extra }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="flex flex-1 items-center justify-center text-sm text-zinc-500">Select a table to inspect its structure.</div>
                        @endif
                    @else
                        <div class="flex min-h-0 flex-1 flex-col">
                            <textarea
                                data-pane="query"
                                wire:model="sql"
                                wire:keydown.meta.enter="runQuery"
                                wire:keydown.ctrl.enter="runQuery"
                                placeholder="SELECT * FROM ..."
                                class="w-full shrink-0 resize-none border-b border-zinc-800 bg-zinc-950 px-3 py-3 font-mono text-sm text-zinc-100 outline-none"
                                style="height: {{ $queryHeight }}px"
                            ></textarea>
                            <x-pane-resizer
                                pane="query"
                                direction="vertical"
                                :current="$queryHeight"
                                :min="\App\Livewire\Workspace::QUERY_MIN"
                                :max="\App\Livewire\Workspace::QUERY_MAX"
                            />
                            <div class="flex items-center justify-between border-b border-zinc-800 px-3 py-2">
                                <span class="text-xs text-zinc-500">⌘/Ctrl + Enter to run</span>
                                <button type="button" wire:click="runQuery" class="rounded bg-sky-600 px-3 py-1 text-sm text-white hover:bg-sky-500">Run</button>
                            </div>
                            <div data-pane="results" class="flex min-h-0 flex-1 flex-col">
                                @if ($queryError)
                                    <pre class="flex-1 overflow-auto p-3 text-sm text-red-400">{{ $queryError }}</pre>
                                @elseif ($queryColumns !== null)
                                    <div class="flex items-center justify-between px-3 py-2 text-xs text-zinc-500">
                                        {{ $queryAffected }} row(s)
                                        @if ($queryTruncated)
                                            <span data-query-truncated>showing first {{ \App\Database\PdoEngine::QUERY_MAX_ROWS }}</span>
                                        @endif
                                    </div>
                                    <div class="min-h-0 flex-1 overflow-auto">
                                        <table class="min-w-full text-left text-xs">
                                            <thead class="sticky top-0 bg-zinc-900 text-zinc-400">
                                                <tr>
                                                    @foreach ($queryColumns as $column)
                                                        <th class="px-2 py-2 font-medium">{{ $column }}</th>
                                                    @endforeach
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($queryRows as $row)
                                                    <tr class="border-t border-zinc-800">
                                                        @foreach ($queryColumns as $column)
                                                            <td class="max-w-xs truncate px-2 py-1 font-mono">{{ $row[$column] === null ? 'NULL' : (is_scalar($row[$column]) ? $row[$column] : json_encode($row[$column])) }}</td>
                                                        @endforeach
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="flex flex-1 items-center justify-center text-sm text-zinc-500">Run a query to see results.</div>
                                @endif
                            </div>
                        </div>
                    @endif
                </section>
            </div>
        @else
            <div class="flex flex-1 items-center justify-center text-sm text-zinc-500">
                Save a SQLite or MySQL connection to get started.
            </div>
        @endif
    </div>

    @if ($showForm)
        <div class="absolute inset-0 z-20 flex items-start justify-center bg-black/60 p-8">
            <livewire:connection-form :editing-id="$editingConnectionId" :key="'form-'.($editingConnectionId ?? 'new')" />
        </div>
    @endif

    @if ($inserting || $selectedPrimaryKey)
        <div
            data-pane="editor"
            class="absolute inset-x-0 bottom-0 z-10 flex flex-col border-t border-zinc-800 bg-zinc-900"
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
                    <button type="button" wire:click="cancelEditor" class="rounded px-2 py-1 text-zinc-400 hover:bg-zinc-800">Cancel</button>
                    <button type="button" wire:click="requestSave" class="rounded bg-sky-600 px-3 py-1 text-white hover:bg-sky-500">Save</button>
                </div>
            </div>
            <div class="grid min-h-0 flex-1 grid-cols-3 gap-3 overflow-auto px-4 pb-4">
                @foreach ($editValues as $column => $value)
                    <label class="text-xs text-zinc-400">
                        {{ $column }}
                        <input wire:model="editValues.{{ $column }}" class="mt-1 w-full rounded border border-zinc-700 bg-zinc-950 px-2 py-1 font-mono text-sm text-zinc-100" />
                    </label>
                @endforeach
            </div>
        </div>
    @endif

    @if ($confirming)
        <div class="absolute inset-0 z-30 flex items-center justify-center bg-black/70">
            <div class="w-full max-w-sm rounded-lg border border-zinc-700 bg-zinc-900 p-4">
                <p class="text-sm text-zinc-200">{{ $confirmMessage }}</p>
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" wire:click="cancelConfirm" class="rounded px-3 py-1 text-sm text-zinc-400 hover:bg-zinc-800">Cancel</button>
                    <button type="button" wire:click="confirmMutation" class="rounded bg-sky-600 px-3 py-1 text-sm text-white hover:bg-sky-500">Confirm</button>
                </div>
            </div>
        </div>
    @endif
</div>
