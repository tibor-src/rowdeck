<?php

namespace App\Models;

use App\Database\Driver;
use App\Database\SshAuthMethod;
use Database\Factories\SavedConnectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property Driver $driver
 * @property string|null $host
 * @property int|null $port
 * @property string|null $database
 * @property string|null $username
 * @property string|null $encrypted_secrets
 * @property bool $ssh_enabled
 * @property string|null $ssh_host
 * @property int|null $ssh_port
 * @property string|null $ssh_username
 * @property SshAuthMethod|null $ssh_auth
 * @property string|null $ssh_key_path
 */
#[Fillable([
    'name',
    'driver',
    'host',
    'port',
    'database',
    'username',
    'encrypted_secrets',
    'ssh_enabled',
    'ssh_host',
    'ssh_port',
    'ssh_username',
    'ssh_auth',
    'ssh_key_path',
])]
#[Hidden(['encrypted_secrets'])]
class SavedConnection extends Model
{
    /** @use HasFactory<SavedConnectionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'driver' => Driver::class,
            'ssh_enabled' => 'boolean',
            'ssh_auth' => SshAuthMethod::class,
            'port' => 'integer',
            'ssh_port' => 'integer',
        ];
    }
}
