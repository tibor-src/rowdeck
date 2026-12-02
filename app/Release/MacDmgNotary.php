<?php

namespace App\Release;

use Illuminate\Support\Facades\Process;
use RuntimeException;

class MacDmgNotary
{
    public function stapleAndNotarizeIfNeeded(ReleaseVersion $version, NotaryCredentials $credentials): void
    {
        $method = $credentials->method();

        if ($method === null || $method === NotaryMethod::AppleId) {
            return;
        }

        $dmg = base_path('nativephp/electron/dist/Rowdeck-'.$version->number.'-arm64.dmg');

        if (! is_file($dmg)) {
            throw new RuntimeException("Mac disk image not found at {$dmg}.");
        }

        $this->submit($dmg, $credentials, $method);

        $staple = Process::timeout(120)->run(['xcrun', 'stapler', 'staple', $dmg]);

        if ($staple->failed()) {
            throw new RuntimeException(
                'Could not staple '.$dmg.': '.trim($staple->errorOutput()),
            );
        }
    }

    private function submit(string $dmg, NotaryCredentials $credentials, NotaryMethod $method): void
    {
        $command = match ($method) {
            NotaryMethod::KeychainProfile => [
                'xcrun', 'notarytool', 'submit', $dmg,
                '--keychain-profile', $credentials->keychainProfile,
                '--wait',
            ],
            NotaryMethod::ApiKey => [
                'xcrun', 'notarytool', 'submit', $dmg,
                '--key', $credentials->apiKey,
                '--key-id', $credentials->apiKeyId,
                '--issuer', $credentials->apiIssuer,
                '--wait',
            ],
            NotaryMethod::AppleId => [],
        };

        if ($command === []) {
            return;
        }

        $result = Process::timeout(900)->run($command);

        if ($result->failed()) {
            throw new RuntimeException(
                'notarytool submit failed: '.trim($result->errorOutput()),
            );
        }
    }
}
