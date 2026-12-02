<?php

use App\Release\NotaryCredentials;
use App\Release\NotaryMethod;
use App\Release\ReleasePreflight;

it('finds a Developer ID Application identity and ignores Apple Development', function () {
    $output = <<<'TXT'
  1) 7CF1223D83B283922C26012FABAC0D27408EF014 "Apple Development: apple@ghostway.net (U3T4PSQY48)"
  2) ABCDEF "Developer ID Application: Tibor (TEAMID)"
     2 valid identities found
TXT;

    expect(ReleasePreflight::parseDeveloperId($output))->toBe('Developer ID Application: Tibor (TEAMID)')
        ->and(ReleasePreflight::parseDeveloperId(
            '  1) HASH "Apple Development: someone@example.com (TEAM)"'.PHP_EOL.'     1 valid identities found'.PHP_EOL,
        ))->toBeNull();
});

it('resolves notarization from apple id, keychain profile, or api key', function () {
    expect((new NotaryCredentials)->method())->toBeNull()
        ->and((new NotaryCredentials(
            appleId: 'you@example.com',
            applePassword: 'app-specific',
            appleTeamId: 'TEAMID',
        ))->method())->toBe(NotaryMethod::AppleId)
        ->and((new NotaryCredentials(keychainProfile: 'rowdeck'))->method())->toBe(NotaryMethod::KeychainProfile)
        ->and((new NotaryCredentials(
            apiKey: '/tmp/AuthKey.p8',
            apiKeyId: 'KEYID',
            apiIssuer: 'issuer-uuid',
        ))->method())->toBe(NotaryMethod::ApiKey);
});
