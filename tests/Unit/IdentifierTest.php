<?php

use App\Database\Driver;
use App\Database\Identifier;

it('quotes mysql identifiers by doubling backticks', function () {
    expect(Identifier::quote('posts', Driver::Mysql))->toBe('`posts`')
        ->and(Identifier::quote('po`sts', Driver::Mysql))->toBe('`po``sts`');
});

it('quotes sqlite identifiers by doubling double quotes', function () {
    expect(Identifier::quote('posts', Driver::Sqlite))->toBe('"posts"')
        ->and(Identifier::quote('po"sts', Driver::Sqlite))->toBe('"po""sts"');
});
