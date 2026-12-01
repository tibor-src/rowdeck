<div class="flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-lg border border-zinc-800 bg-zinc-900 shadow-2xl">
    <div class="flex items-center justify-between border-b border-zinc-800 px-4 py-3">
        <h2 class="text-sm font-semibold">{{ $editingId ? 'Edit connection' : 'New connection' }}</h2>
        <button type="button" wire:click="$dispatch('close-connection-form')" class="rounded px-2 py-1 text-zinc-400 hover:bg-zinc-800 hover:text-zinc-100">Close</button>
    </div>

    <form wire:submit="save" class="flex-1 overflow-y-auto px-4 py-4">
        <div class="grid grid-cols-2 gap-3">
            <label class="col-span-2 text-xs text-zinc-400">
                Name
                <input wire:model="name" class="mt-1 w-full rounded border border-zinc-700 bg-zinc-950 px-3 py-2 text-sm text-zinc-100" />
                @error('name') <span class="text-red-400">{{ $message }}</span> @enderror
            </label>

            <label class="col-span-2 text-xs text-zinc-400">
                Driver
                <select wire:model.live="driver" class="mt-1 w-full rounded border border-zinc-700 bg-zinc-950 px-3 py-2 text-sm text-zinc-100">
                    <option value="sqlite">SQLite</option>
                    <option value="mysql">MySQL</option>
                </select>
            </label>

            @if ($driver === 'sqlite')
                <label class="col-span-2 text-xs text-zinc-400">
                    File path
                    <input wire:model="database" placeholder="/path/to/database.sqlite" class="mt-1 w-full rounded border border-zinc-700 bg-zinc-950 px-3 py-2 font-mono text-sm text-zinc-100" />
                    @error('database') <span class="text-red-400">{{ $message }}</span> @enderror
                </label>
            @else
                <label class="text-xs text-zinc-400">
                    Host
                    <input wire:model="host" class="mt-1 w-full rounded border border-zinc-700 bg-zinc-950 px-3 py-2 text-sm text-zinc-100" />
                    @error('host') <span class="text-red-400">{{ $message }}</span> @enderror
                </label>
                <label class="text-xs text-zinc-400">
                    Port
                    <input wire:model="port" class="mt-1 w-full rounded border border-zinc-700 bg-zinc-950 px-3 py-2 text-sm text-zinc-100" />
                    @error('port') <span class="text-red-400">{{ $message }}</span> @enderror
                </label>
                <label class="text-xs text-zinc-400">
                    User
                    <input wire:model="username" class="mt-1 w-full rounded border border-zinc-700 bg-zinc-950 px-3 py-2 text-sm text-zinc-100" />
                    @error('username') <span class="text-red-400">{{ $message }}</span> @enderror
                </label>
                <label class="text-xs text-zinc-400">
                    Password
                    <input type="password" wire:model="password" placeholder="{{ $editingId ? 'unchanged' : '' }}" class="mt-1 w-full rounded border border-zinc-700 bg-zinc-950 px-3 py-2 text-sm text-zinc-100" />
                </label>
                <label class="col-span-2 text-xs text-zinc-400">
                    Database (optional)
                    <input wire:model="database" class="mt-1 w-full rounded border border-zinc-700 bg-zinc-950 px-3 py-2 text-sm text-zinc-100" />
                </label>

                <label class="col-span-2 flex items-center gap-2 text-sm text-zinc-200">
                    <input type="checkbox" wire:model.live="sshEnabled" class="rounded border-zinc-700 bg-zinc-950" />
                    SSH tunnel
                </label>

                @if ($sshEnabled)
                    <label class="text-xs text-zinc-400">
                        SSH host
                        <input wire:model="sshHost" class="mt-1 w-full rounded border border-zinc-700 bg-zinc-950 px-3 py-2 text-sm text-zinc-100" />
                        @error('sshHost') <span class="text-red-400">{{ $message }}</span> @enderror
                    </label>
                    <label class="text-xs text-zinc-400">
                        SSH port
                        <input wire:model="sshPort" class="mt-1 w-full rounded border border-zinc-700 bg-zinc-950 px-3 py-2 text-sm text-zinc-100" />
                    </label>
                    <label class="col-span-2 text-xs text-zinc-400">
                        SSH user
                        <input wire:model="sshUsername" class="mt-1 w-full rounded border border-zinc-700 bg-zinc-950 px-3 py-2 text-sm text-zinc-100" />
                        @error('sshUsername') <span class="text-red-400">{{ $message }}</span> @enderror
                    </label>
                    <label class="col-span-2 text-xs text-zinc-400">
                        SSH auth
                        <select wire:model.live="sshAuth" class="mt-1 w-full rounded border border-zinc-700 bg-zinc-950 px-3 py-2 text-sm text-zinc-100">
                            <option value="key">Private key</option>
                            <option value="password">Password</option>
                        </select>
                    </label>
                    @if ($sshAuth === 'key')
                        <label class="col-span-2 text-xs text-zinc-400">
                            Key path
                            <input wire:model="sshKeyPath" placeholder="~/.ssh/id_ed25519" class="mt-1 w-full rounded border border-zinc-700 bg-zinc-950 px-3 py-2 font-mono text-sm text-zinc-100" />
                            @error('sshKeyPath') <span class="text-red-400">{{ $message }}</span> @enderror
                        </label>
                        <label class="col-span-2 text-xs text-zinc-400">
                            Key passphrase
                            <input type="password" wire:model="sshKeyPassphrase" placeholder="{{ $editingId ? 'unchanged' : '' }}" class="mt-1 w-full rounded border border-zinc-700 bg-zinc-950 px-3 py-2 text-sm text-zinc-100" />
                        </label>
                    @else
                        <label class="col-span-2 text-xs text-zinc-400">
                            SSH password
                            <input type="password" wire:model="sshPassword" placeholder="{{ $editingId ? 'unchanged' : '' }}" class="mt-1 w-full rounded border border-zinc-700 bg-zinc-950 px-3 py-2 text-sm text-zinc-100" />
                            @error('sshPassword') <span class="text-red-400">{{ $message }}</span> @enderror
                        </label>
                    @endif
                @endif
            @endif
        </div>

        @if ($status)
            <p class="mt-3 text-sm {{ $statusOk ? 'text-emerald-400' : 'text-red-400' }}">{{ $status }}</p>
        @endif

        <div class="mt-4 flex items-center justify-end gap-2">
            <button type="button" wire:click="testConnection" class="rounded border border-zinc-700 px-3 py-2 text-sm text-zinc-200 hover:bg-zinc-800">Test</button>
            <button type="submit" class="rounded bg-sky-600 px-3 py-2 text-sm font-medium text-white hover:bg-sky-500">Save</button>
        </div>
    </form>
</div>
