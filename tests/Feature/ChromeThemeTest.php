<?php

it('follows the system color scheme and matches scrollbar colors', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)->toContain('color-scheme: light')
        ->and($css)->toContain('prefers-color-scheme: dark')
        ->and($css)->toContain('color-scheme: dark')
        ->and($css)->toContain('scrollbar-color')
        ->and($css)->toContain('::-webkit-scrollbar')
        ->and($css)->toContain('--rd-scrollbar-thumb')
        ->and($css)->toContain('--rd-scrollbar-track');
});

it('makes the in-page title bar a drag region', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)->toContain('.rd-titlebar')
        ->and($css)->toContain('-webkit-app-region: drag')
        ->and($css)->toContain('.rd-titlebar-native');
});
