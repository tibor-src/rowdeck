<?php

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Livewire\Mechanisms\HandleRequests\HandleRequests;

it('shows the livewire exception message instead of a generic server error', function () {
    config(['app.debug' => false]);

    $uri = app(HandleRequests::class)->getUpdateUri();

    $this->withoutMiddleware(PreventRequestForgery::class)
        ->json('POST', $uri, [
            'pad' => str_repeat('a', (1024 * 1024) + 50),
        ], [
            'X-Livewire' => 'true',
        ])
        ->assertStatus(500)
        ->assertSee('Livewire request payload is too large', false)
        ->assertDontSee('Server Error', false);
});
