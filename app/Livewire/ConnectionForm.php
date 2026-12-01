<?php

namespace App\Livewire;

use App\Database\ConnectionRepository;
use App\Database\Driver;
use App\Database\OpenSshTunnel;
use App\Database\PdoEngine;
use App\Database\SshAuthMethod;
use App\Database\SshTunnelConfig;
use App\Desktop\FilePicker;
use App\Models\SavedConnection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

class ConnectionForm extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $driver = Driver::Sqlite->value;

    public string $host = '127.0.0.1';

    public string $port = '3306';

    public string $database = '';

    public string $username = 'root';

    public string $password = '';

    public bool $sshEnabled = false;

    public string $sshHost = '';

    public string $sshPort = '22';

    public string $sshUsername = '';

    public string $sshAuth = SshAuthMethod::Key->value;

    public string $sshKeyPath = '';

    public string $sshPassword = '';

    public string $sshKeyPassphrase = '';

    public ?string $status = null;

    public bool $statusOk = false;

    public function mount(?int $editingId = null): void
    {
        $this->editingId = $editingId;

        if ($editingId) {
            $this->fillFrom(SavedConnection::query()->findOrFail($editingId));
        }
    }

    #[On('open-connection-form')]
    public function open(?int $id = null): void
    {
        $this->resetForm();
        $this->editingId = $id;

        if ($id) {
            $this->fillFrom(SavedConnection::query()->findOrFail($id));
        }
    }

    public function pickSqliteFile(FilePicker $picker): void
    {
        if ($this->driver !== Driver::Sqlite->value) {
            return;
        }

        try {
            $path = $picker->pickFile(
                'Select SQLite database',
                ['SQLite' => ['sqlite', 'db']],
                $this->database !== '' ? $this->database : null,
            );
        } catch (Throwable) {
            return;
        }

        if ($path === null || $path === '') {
            return;
        }

        $this->database = $path;
    }

    public function save(ConnectionRepository $repository): void
    {
        $validated = $this->validate($this->rules());
        $attributes = $this->attributesFromValidated($validated);
        $secrets = [
            'password' => $this->password,
            'ssh_password' => $this->sshPassword,
            'ssh_key_passphrase' => $this->sshKeyPassphrase,
        ];

        $connection = $this->editingId
            ? $repository->update(SavedConnection::query()->findOrFail($this->editingId), $attributes, $secrets)
            : $repository->create($attributes, $secrets);

        $this->dispatch('connection-saved', id: $connection->id);
        $this->dispatch('close-connection-form');
    }

    public function testConnection(): void
    {
        $this->validate($this->rules());
        $this->status = null;
        $this->statusOk = false;
        $tunnel = null;

        try {
            if ($this->driver === Driver::Sqlite->value) {
                $engine = PdoEngine::sqlite($this->database);
                $engine->connect();
            } else {
                $host = $this->host;
                $port = (int) $this->port;

                if ($this->sshEnabled) {
                    $tunnel = app(OpenSshTunnel::class);
                    $started = $tunnel->start(
                        $this->sshConfig(),
                        $this->host,
                        (int) $this->port,
                    );
                    $host = '127.0.0.1';
                    $port = $started['port'];
                    $tunnelPid = $started['pid'];
                }

                $engine = PdoEngine::mysql($host, $port, $this->username, $this->password, $this->database ?: null);
                $engine->connect();

                if (isset($tunnelPid) && $tunnel !== null) {
                    $tunnel->stop($tunnelPid);
                }
            }

            $this->statusOk = true;
            $this->status = 'Connection succeeded.';
        } catch (Throwable $e) {
            if (isset($tunnelPid) && $tunnel !== null) {
                $tunnel->stop($tunnelPid);
            }

            $this->statusOk = false;
            $this->status = $e->getMessage();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        $driver = Driver::tryFrom($this->driver);

        return [
            'name' => ['required', 'string', 'max:120'],
            'driver' => ['required', Rule::enum(Driver::class)],
            'host' => [$driver === Driver::Mysql ? 'required' : 'nullable', 'string', 'max:255'],
            'port' => [$driver === Driver::Mysql ? 'required' : 'nullable', 'integer', 'min:1', 'max:65535'],
            'database' => [$driver === Driver::Sqlite ? 'required' : 'nullable', 'string', 'max:2048'],
            'username' => [$driver === Driver::Mysql ? 'required' : 'nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string'],
            'sshEnabled' => ['boolean'],
            'sshHost' => [$this->sshEnabled ? 'required' : 'nullable', 'string', 'max:255'],
            'sshPort' => [$this->sshEnabled ? 'required' : 'nullable', 'integer', 'min:1', 'max:65535'],
            'sshUsername' => [$this->sshEnabled ? 'required' : 'nullable', 'string', 'max:255'],
            'sshAuth' => $this->sshEnabled ? ['required', Rule::enum(SshAuthMethod::class)] : ['nullable'],
            'sshKeyPath' => [$this->sshEnabled && $this->sshAuth === SshAuthMethod::Key->value ? 'required' : 'nullable', 'string', 'max:2048'],
            'sshPassword' => [$this->sshEnabled && $this->sshAuth === SshAuthMethod::Password->value && ! $this->editingId ? 'required' : 'nullable', 'string'],
            'sshKeyPassphrase' => ['nullable', 'string'],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function attributesFromValidated(array $validated): array
    {
        return [
            'name' => $validated['name'],
            'driver' => $validated['driver'],
            'host' => $validated['host'] ?? null,
            'port' => isset($validated['port']) ? (int) $validated['port'] : null,
            'database' => $validated['database'] ?? null,
            'username' => $validated['username'] ?? null,
            'ssh_enabled' => (bool) ($validated['sshEnabled'] ?? false),
            'ssh_host' => $validated['sshHost'] ?? null,
            'ssh_port' => isset($validated['sshPort']) ? (int) $validated['sshPort'] : null,
            'ssh_username' => $validated['sshUsername'] ?? null,
            'ssh_auth' => $validated['sshAuth'] ?? null,
            'ssh_key_path' => $validated['sshKeyPath'] ?? null,
        ];
    }

    private function fillFrom(SavedConnection $connection): void
    {
        $this->name = $connection->name;
        $this->driver = $connection->driver->value;
        $this->host = (string) ($connection->host ?? '127.0.0.1');
        $this->port = (string) ($connection->port ?? 3306);
        $this->database = (string) ($connection->database ?? '');
        $this->username = (string) ($connection->username ?? 'root');
        $this->password = '';
        $this->sshEnabled = $connection->ssh_enabled;
        $this->sshHost = (string) ($connection->ssh_host ?? '');
        $this->sshPort = (string) ($connection->ssh_port ?? 22);
        $this->sshUsername = (string) ($connection->ssh_username ?? '');
        $this->sshAuth = $connection->ssh_auth instanceof SshAuthMethod
            ? $connection->ssh_auth->value
            : SshAuthMethod::Key->value;
        $this->sshKeyPath = (string) ($connection->ssh_key_path ?? '');
        $this->sshPassword = '';
        $this->sshKeyPassphrase = '';
        $this->status = null;
    }

    private function resetForm(): void
    {
        $this->reset();
        $this->driver = Driver::Sqlite->value;
        $this->host = '127.0.0.1';
        $this->port = '3306';
        $this->username = 'root';
        $this->sshPort = '22';
        $this->sshAuth = SshAuthMethod::Key->value;
    }

    private function sshConfig(): SshTunnelConfig
    {
        $auth = SshAuthMethod::from($this->sshAuth);

        return new SshTunnelConfig(
            host: $this->sshHost,
            port: (int) $this->sshPort,
            username: $this->sshUsername,
            auth: $auth,
            keyPath: $this->sshKeyPath !== '' ? $this->sshKeyPath : null,
            password: $auth === SshAuthMethod::Password ? $this->sshPassword : $this->sshKeyPassphrase,
        );
    }

    public function render(): View
    {
        return view('livewire.connection-form');
    }
}
