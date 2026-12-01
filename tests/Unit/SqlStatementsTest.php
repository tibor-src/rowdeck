<?php

use App\Database\SqlStatements;

it('splits the query tab use plus select script', function () {
    $script = <<<'SQL'
use carf;
select * from accounts;
SQL;

    expect(SqlStatements::split($script))->toBe([
        'use carf',
        'select * from accounts',
    ]);
});

it('does not split on semicolons inside quotes or backticks', function () {
    expect(SqlStatements::split("select 'a;b', \"c;d\", `e;f` from accounts; select 1"))->toBe([
        "select 'a;b', \"c;d\", `e;f` from accounts",
        'select 1',
    ]);
});

it('does not split on semicolons inside comments', function () {
    expect(SqlStatements::split("select 1; -- skip; me\nselect 2; # also; here\n/* not; a; split */ select 3;"))->toBe([
        'select 1',
        "-- skip; me\nselect 2",
        "# also; here\n/* not; a; split */ select 3",
    ]);
});

it('returns no statements for empty sql', function () {
    expect(SqlStatements::split('   ;  ; '))->toBe([]);
});
