<?php

it('ships NativePHP app icons and a non-empty favicon', function () {
    expect(public_path('icon.png'))->toBeFile()
        ->and(public_path('icon.icns'))->toBeFile()
        ->and(public_path('icon.ico'))->toBeFile()
        ->and(public_path('favicon.ico'))->toBeFile()
        ->and(public_path('favicon.svg'))->toBeFile()
        ->and(public_path('apple-touch-icon.png'))->toBeFile();

    expect(filesize(public_path('icon.png')))->toBeGreaterThan(0)
        ->and(filesize(public_path('icon.icns')))->toBeGreaterThan(0)
        ->and(filesize(public_path('favicon.ico')))->toBeGreaterThan(0);
});
