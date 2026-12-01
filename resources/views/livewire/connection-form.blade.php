<div class="flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-lg border border-line bg-surface shadow-2xl">
    <div class="flex items-center justify-between border-b border-line px-4 py-3">
        <h2 class="text-sm font-semibold">{{ $editingId ? 'Edit connection' : 'New connection' }}</h2>
        <button type="button" wire:click="$dispatch('close-connection-form')" class="rounded px-2 py-1 text-muted hover:bg-fill hover:text-ink">Close</button>
    </div>

    <form wire:submit="save" class="flex-1 overflow-y-auto px-4 py-4">
        <div class="grid grid-cols-2 gap-3">
            <label class="col-span-2 text-xs text-muted">
                Name
                <input wire:model="name" class="mt-1 w-full rounded border border-line bg-raised px-3 py-2 text-sm text-ink" />
                @error('name') <span class="text-danger">{{ $message }}</span> @enderror
            </label>

            <label class="col-span-2 text-xs text-muted">
                Driver
                <select wire:model.live="driver" class="mt-1 w-full rounded border border-line bg-raised px-3 py-2 text-sm text-ink">
                    <option value="sqlite">SQLite</option>
                    <option value="mysql">MySQL</option>
                </select>
            </label>

            @if ($driver === 'sqlite')
                <label class="col-span-2 text-xs text-muted">
                    File path
                    <input
                        wire:model="database"
                        wire:click="pickSqliteFile"
                        data-sqlite-path-picker
                        placeholder="/path/to/database.sqlite"
                        class="mt-1 w-full cursor-pointer rounded border border-line bg-raised px-3 py-2 font-mono text-sm text-ink"
                    />
                    @error('database') <span class="text-danger">{{ $message }}</span> @enderror
                </label>
            @else
                <label class="text-xs text-muted">
                    Host
                    <input wire:model="host" class="mt-1 w-full rounded border border-line bg-raised px-3 py-2 text-sm text-ink" />
                    @error('host') <span class="text-danger">{{ $message }}</span> @enderror
                </label>
                <label class="text-xs text-muted">
                    Port
                    <input wire:model="port" class="mt-1 w-full rounded border border-line bg-raised px-3 py-2 text-sm text-ink" />
                    @error('port') <span class="text-danger">{{ $message }}</span> @enderror
                </label>
                <label class="text-xs text-muted">
                    User
                    <input wire:model="username" class="mt-1 w-full rounded border border-line bg-raised px-3 py-2 text-sm text-ink" />
                    @error('username') <span class="text-danger">{{ $message }}</span> @enderror
                </label>
                <label class="text-xs text-muted">
                    Password
                    <input type="password" wire:model="password" placeholder="{{ $editingId ? 'unchanged' : '' }}" class="mt-1 w-full rounded border border-line bg-raised px-3 py-2 text-sm text-ink" />
                </label>
                <label class="col-span-2 text-xs text-muted">
                    Database (optional)
                    <input wire:model="database" class="mt-1 w-full rounded border border-line bg-raised px-3 py-2 text-sm text-ink" />
                </label>

                <label class="col-span-2 flex items-center gap-2 text-sm text-ink">
                    <input type="checkbox" wire:model.live="sshEnabled" class="rounded border-line bg-raised" />
                    SSH tunnel
                </label>

                @if ($sshEnabled)
                    <label class="text-xs text-muted">
                        SSH host
                        <input wire:model="sshHost" class="mt-1 w-full rounded border border-line bg-raised px-3 py-2 text-sm text-ink" />
                        @error('sshHost') <span class="text-danger">{{ $message }}</span> @enderror
                    </label>
                    <label class="text-xs text-muted">
                        SSH port
                        <input wire:model="sshPort" class="mt-1 w-full rounded border border-line bg-raised px-3 py-2 text-sm text-ink" />
                    </label>
                    <label class="col-span-2 text-xs text-muted">
                        SSH user
                        <input wire:model="sshUsername" class="mt-1 w-full rounded border border-line bg-raised px-3 py-2 text-sm text-ink" />
                        @error('sshUsername') <span class="text-danger">{{ $message }}</span> @enderror
                    </label>
                    <label class="col-span-2 text-xs text-muted">
                        SSH auth
                        <select wire:model.live="sshAuth" class="mt-1 w-full rounded border border-line bg-raised px-3 py-2 text-sm text-ink">
                            <option value="key">Private key</option>
                            <option value="password">Password</option>
                        </select>
                    </label>
                    @if ($sshAuth === 'key')
                        <label class="col-span-2 text-xs text-muted">
                            Key path
                            <input wire:model="sshKeyPath" placeholder="~/.ssh/id_ed25519" class="mt-1 w-full rounded border border-line bg-raised px-3 py-2 font-mono text-sm text-ink" />
                            @error('sshKeyPath') <span class="text-danger">{{ $message }}</span> @enderror
                        </label>
                        <label class="col-span-2 text-xs text-muted">
                            Key passphrase
                            <input type="password" wire:model="sshKeyPassphrase" placeholder="{{ $editingId ? 'unchanged' : '' }}" class="mt-1 w-full rounded border border-line bg-raised px-3 py-2 text-sm text-ink" />
                        </label>
                    @else
                        <label class="col-span-2 text-xs text-muted">
                            SSH password
                            <input type="password" wire:model="sshPassword" placeholder="{{ $editingId ? 'unchanged' : '' }}" class="mt-1 w-full rounded border border-line bg-raised px-3 py-2 text-sm text-ink" />
                            @error('sshPassword') <span class="text-danger">{{ $message }}</span> @enderror
                        </label>
                    @endif
                @endif
            @endif
        </div>

        @if ($status)
            <p class="mt-3 text-sm {{ $statusOk ? 'text-success' : 'text-danger' }}">{{ $status }}</p>
        @endif

        <div class="mt-4 flex items-center justify-end gap-2">
            <button type="button" wire:click="testConnection" class="rounded border border-line px-3 py-2 text-sm text-ink hover:bg-fill">Test</button>
            <button type="submit" class="rounded bg-accent px-3 py-2 text-sm font-medium text-white hover:bg-accent-hover">Save</button>
        </div>
    </form>
</div>
