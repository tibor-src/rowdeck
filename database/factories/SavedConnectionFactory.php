<?php

namespace Database\Factories;

use App\Database\Driver;
use App\Models\SavedConnection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SavedConnection>
 */
class SavedConnectionFactory extends Factory
{
    protected $model = SavedConnection::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'driver' => Driver::Sqlite,
            'host' => null,
            'port' => null,
            'database' => storage_path('app/private/example.sqlite'),
            'username' => null,
            'encrypted_secrets' => null,
            'ssh_enabled' => false,
            'ssh_host' => null,
            'ssh_port' => null,
            'ssh_username' => null,
            'ssh_auth' => null,
            'ssh_key_path' => null,
        ];
    }

    public function mysql(): static
    {
        return $this->state(fn (): array => [
            'driver' => Driver::Mysql,
            'host' => '127.0.0.1',
            'port' => 3306,
            'database' => 'rowdeck_test',
            'username' => 'root',
        ]);
    }
}
