<?php

namespace App\Release;

use Illuminate\Support\Facades\Process;

final class ArtisanNativePhpPublisher implements NativePhpPublisher
{
    /**
     * @param  array<string, string>  $env
     */
    public function publish(string $os, string $arch, array $env): NativePhpPublishResult
    {
        $result = Process::path(base_path())
            ->env($env)
            ->forever()
            ->run(['php', 'artisan', 'native:publish', $os, $arch, '--no-interaction']);

        return new NativePhpPublishResult(
            ok: $result->successful(),
            output: trim($result->output()."\n".$result->errorOutput()),
        );
    }
}
