<?php

use App\Support\ViteAssets;
use Illuminate\Foundation\Vite;
use Illuminate\Support\Facades\Vite as ViteFacade;

it('points vite at a disabled hot file so nativephp cannot use HMR', function () {
    file_put_contents(ViteAssets::hotFile(), 'http://[::1]:5173');

    ViteAssets::disableHotReload();

    expect(ViteFacade::hotFile())->toBe(ViteAssets::disabledHotFile())
        ->and(app(Vite::class)->hotFile())->toBe(ViteAssets::disabledHotFile())
        ->and(ViteAssets::hotFile())->not->toBeFile();
});
