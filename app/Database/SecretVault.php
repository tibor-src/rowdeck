<?php

namespace App\Database;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Native\Desktop\Facades\System;
use RuntimeException;
use Throwable;

final class SecretVault
{
    /**
     * @param  array<string, string|null>  $secrets
     */
    public function encrypt(array $secrets): string
    {
        return $this->seal(json_encode($secrets, JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<string, string|null>
     */
    public function decrypt(string $payload): array
    {
        if ($payload === '') {
            return [];
        }

        /** @var array<string, string|null> $secrets */
        $secrets = json_decode($this->unseal($payload), true, 512, JSON_THROW_ON_ERROR);

        return $secrets;
    }

    private function seal(string $plain): string
    {
        if ($this->nativeEncryptionAvailable()) {
            $encrypted = System::encrypt($plain);

            if ($encrypted !== null && $encrypted !== '') {
                return 'nphp:'.$encrypted;
            }
        }

        return 'crypt:'.Crypt::encryptString($plain);
    }

    private function unseal(string $payload): string
    {
        if (str_starts_with($payload, 'nphp:')) {
            if (! $this->nativeEncryptionAvailable()) {
                throw new RuntimeException('This secret was stored with NativePHP encryption, which is not available here.');
            }

            $decrypted = System::decrypt(substr($payload, 5));

            if ($decrypted === null || $decrypted === '') {
                throw new RuntimeException('NativePHP could not decrypt the stored secret.');
            }

            return $decrypted;
        }

        $cipher = str_starts_with($payload, 'crypt:')
            ? substr($payload, 6)
            : $payload;

        try {
            return Crypt::decryptString($cipher);
        } catch (DecryptException $e) {
            throw new RuntimeException('Could not decrypt the stored secret.', previous: $e);
        }
    }

    private function nativeEncryptionAvailable(): bool
    {
        try {
            return System::canEncrypt();
        } catch (Throwable) {
            return false;
        }
    }
}
