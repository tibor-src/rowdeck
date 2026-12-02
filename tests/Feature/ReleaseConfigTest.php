<?php

it('enables the GitHub updater for tibor-src/rowdeck', function () {
    expect(config('nativephp.updater.enabled'))->toBeTrue()
        ->and(config('nativephp.updater.default'))->toBe('github')
        ->and(config('nativephp.updater.providers.github.owner'))->toBe('tibor-src')
        ->and(config('nativephp.updater.providers.github.repo'))->toBe('rowdeck')
        ->and(config('nativephp.updater.providers.github.vPrefixedTagName'))->toBeTrue()
        ->and(config('nativephp.updater.providers.github.private'))->toBeFalse()
        ->and(config('nativephp.updater.providers.github.releaseType'))->toBe('draft')
        ->and(config('nativephp.repository.url'))->toBe('https://github.com/tibor-src/rowdeck')
        ->and(config('nativephp.cleanup_env_keys'))->toContain('GITHUB_*')
        ->and(config('nativephp.cleanup_env_keys'))->toContain('NATIVEPHP_LICENSE_KEY')
        ->and(config('nativephp.notary'))->toHaveKeys([
            'apple_id',
            'apple_id_pass',
            'apple_team_id',
            'keychain_profile',
            'api_key',
            'api_key_id',
            'api_issuer',
        ]);
});

it('documents the Windows SmartScreen warning and the local release command', function () {
    $readme = file_get_contents(base_path('README.md'));
    $releasing = file_get_contents(base_path('RELEASING.md'));
    $fetch = file_get_contents(base_path('scripts/fetch-php-with-mysql.sh'));
    $bin = file_get_contents(base_path('bin/release'));

    expect($readme)->toContain('SmartScreen')
        ->and($readme)->toContain('RELEASING.md')
        ->and($releasing)->toContain('bin/release')
        ->and($releasing)->toContain('Developer ID Application')
        ->and($releasing)->toContain('--mac-only')
        ->and($releasing)->toContain('wine-stable')
        ->and($releasing)->toContain('NOTARYTOOL_KEYCHAIN_PROFILE')
        ->and($releasing)->not->toContain('NATIVEPHP_LICENSE_KEY=')
        ->and($fetch)->toContain('fetch_windows')
        ->and($fetch)->toContain('linux x64')
        ->and($bin)->toContain('rowdeck:release')
        ->and(file_get_contents(base_path('composer.json')))->toContain('"release"');
});
