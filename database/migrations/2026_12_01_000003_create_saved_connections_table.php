<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_connections', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('driver');
            $table->string('host')->nullable();
            $table->unsignedInteger('port')->nullable();
            $table->string('database')->nullable();
            $table->string('username')->nullable();
            $table->text('encrypted_secrets')->nullable();
            $table->boolean('ssh_enabled')->default(false);
            $table->string('ssh_host')->nullable();
            $table->unsignedInteger('ssh_port')->nullable();
            $table->string('ssh_username')->nullable();
            $table->string('ssh_auth')->nullable();
            $table->string('ssh_key_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_connections');
    }
};
