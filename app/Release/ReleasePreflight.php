<?php

namespace App\Release;

use Illuminate\Support\Facades\Process;

final class ReleasePreflight
{
    public function developerIdApplication(): ?string
    {
        $result = Process::run(['security', 'find-identity', '-v', '-p', 'codesigning']);

        return self::parseDeveloperId($result->output());
    }

    public static function parseDeveloperId(string $output): ?string
    {
        if (preg_match('/"(Developer ID Application: [^"]+)"/', $output, $matches) !== 1) {
            return null;
        }

        return $matches[1];
    }

    public function githubToken(): ?string
    {
        $fromConfig = config('nativephp.updater.providers.github.token');

        if (is_string($fromConfig) && $fromConfig !== '') {
            return $fromConfig;
        }

        $result = Process::run(['gh', 'auth', 'token']);

        if ($result->failed()) {
            return null;
        }

        $token = trim($result->output());

        return $token !== '' ? $token : null;
    }

    public function wineAvailable(): bool
    {
        foreach (['wine64', 'wine'] as $binary) {
            $result = Process::run(['which', $binary]);

            if ($result->successful() && trim($result->output()) !== '') {
                return true;
            }
        }

        return false;
    }
}
