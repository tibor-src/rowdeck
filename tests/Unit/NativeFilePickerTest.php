<?php

use App\Desktop\FilePicker;
use App\Desktop\NativeFilePicker;
use Illuminate\Support\Facades\Http;

it('binds the nativephp dialog picker', function () {
    expect(app(FilePicker::class))->toBeInstanceOf(NativeFilePicker::class);
});

it('opens a nativephp file dialog and returns the selected path', function () {
    config(['nativephp-internal.api_url' => 'http://localhost:4000/api/']);

    Http::fake([
        'http://localhost:4000/api/dialog/open' => Http::response([
            'result' => ['/Users/t/Library/app.sqlite'],
        ]),
    ]);

    $path = app(FilePicker::class)->pickFile(
        'Select SQLite database',
        ['SQLite' => ['sqlite', 'db']],
        '/Users/t/Library/current.sqlite',
    );

    expect($path)->toBe('/Users/t/Library/app.sqlite');

    Http::assertSent(function ($request): bool {
        $body = $request->data();

        return str_ends_with($request->url(), '/dialog/open')
            && ($body['title'] ?? null) === 'Select SQLite database'
            && ($body['buttonLabel'] ?? null) === 'Select'
            && ($body['defaultPath'] ?? null) === '/Users/t/Library/current.sqlite'
            && ($body['properties'] ?? null) === ['openFile']
            && ($body['filters'] ?? null) === [
                ['name' => 'SQLite', 'extensions' => ['sqlite', 'db']],
            ];
    });
});

it('returns null when the nativephp dialog is cancelled', function () {
    config(['nativephp-internal.api_url' => 'http://localhost:4000/api/']);

    Http::fake([
        'http://localhost:4000/api/dialog/open' => Http::response([
            'result' => [],
        ]),
    ]);

    expect(app(FilePicker::class)->pickFile('Select SQLite database'))->toBeNull();
});
