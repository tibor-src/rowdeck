<?php

use App\Release\ReleaseVersion;
use InvalidArgumentException;

it('parses a plain semver and a v-prefixed tag', function () {
    expect(ReleaseVersion::parse('1.0.0')->number)->toBe('1.0.0')
        ->and(ReleaseVersion::parse('1.0.0')->tag)->toBe('v1.0.0')
        ->and(ReleaseVersion::parse('v1.2.3')->number)->toBe('1.2.3')
        ->and(ReleaseVersion::parse('v1.2.3')->tag)->toBe('v1.2.3');
});

it('rejects a version that is not semver', function () {
    expect(fn () => ReleaseVersion::parse('latest'))
        ->toThrow(InvalidArgumentException::class, 'must be SemVer');
});
