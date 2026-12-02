<?php

namespace App\Release;

final readonly class NotaryCredentials
{
    public function __construct(
        public string $appleId = '',
        public string $applePassword = '',
        public string $appleTeamId = '',
        public string $keychainProfile = '',
        public string $apiKey = '',
        public string $apiKeyId = '',
        public string $apiIssuer = '',
    ) {}

    public static function fromEnvironment(): self
    {
        return new self(
            appleId: self::stringConfig('nativephp.notary.apple_id'),
            applePassword: self::stringConfig('nativephp.notary.apple_id_pass'),
            appleTeamId: self::stringConfig('nativephp.notary.apple_team_id'),
            keychainProfile: self::stringConfig('nativephp.notary.keychain_profile'),
            apiKey: self::stringConfig('nativephp.notary.api_key'),
            apiKeyId: self::stringConfig('nativephp.notary.api_key_id'),
            apiIssuer: self::stringConfig('nativephp.notary.api_issuer'),
        );
    }

    public function method(): ?NotaryMethod
    {
        if ($this->appleId !== '' && $this->applePassword !== '' && $this->appleTeamId !== '') {
            return NotaryMethod::AppleId;
        }

        if ($this->keychainProfile !== '') {
            return NotaryMethod::KeychainProfile;
        }

        if ($this->apiKey !== '' && $this->apiKeyId !== '' && $this->apiIssuer !== '') {
            return NotaryMethod::ApiKey;
        }

        return null;
    }

    private static function stringConfig(string $key): string
    {
        $value = config($key);

        return is_string($value) ? $value : '';
    }
}
