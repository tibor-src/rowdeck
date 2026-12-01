<?php

use App\Database\QueryResult;

it('hydrates a query result from a cache array payload', function () {
    $result = QueryResult::succeeded(['title'], [['title' => 'Hello']], 1, truncated: true);

    $hydrated = QueryResult::fromStored($result->payload());

    expect($hydrated)->toBeInstanceOf(QueryResult::class)
        ->and($hydrated?->ok)->toBeTrue()
        ->and($hydrated?->columns)->toBe(['title'])
        ->and($hydrated?->rows[0]['title'] ?? null)->toBe('Hello')
        ->and($hydrated?->affectedRows)->toBe(1)
        ->and($hydrated?->truncated)->toBeTrue();
});

it('hydrates a query result that was stored as the object itself', function () {
    $result = QueryResult::succeeded(['title'], [['title' => 'Hello']], 1);

    expect(QueryResult::fromStored($result)?->rows[0]['title'] ?? null)->toBe('Hello');
});

it('hydrates a failed query result from a cache payload', function () {
    $hydrated = QueryResult::fromStored(QueryResult::failed('SQL is empty.')->payload());

    expect($hydrated?->ok)->toBeFalse()
        ->and($hydrated?->error)->toBe('SQL is empty.');
});

it('returns null for unusable cache values', function () {
    expect(QueryResult::fromStored(null))->toBeNull()
        ->and(QueryResult::fromStored('nope'))->toBeNull()
        ->and(QueryResult::fromStored(['ok' => true]))->toBeNull();
});
