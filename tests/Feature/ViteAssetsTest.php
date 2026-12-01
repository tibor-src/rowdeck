<?php

use App\Support\ViteAssets;
use Illuminate\Support\Facades\Process;
use RuntimeException;

it('always includes vite tags in the app layout', function () {
    $layout = file_get_contents(resource_path('views/components/layouts/app.blade.php'));

    expect($layout)->toContain("@vite(['resources/css/app.css', 'resources/js/app.js'])")
        ->and($layout)->not->toContain("file_exists(public_path('build/manifest.json'))")
        ->and($layout)->not->toContain("file_exists(public_path('hot'))");
});

it('prepares production vite assets and drops public/hot before nativephp packaging', function () {
    expect(config('nativephp.prebuild'))->toBe(['php artisan rowdeck:prepare-frontend'])
        ->and(config('nativephp.cleanup_exclude_files'))->toContain('public/hot')
        ->and(config('nativephp.cleanup_exclude_files'))->not->toContain('public/build')
        ->and(config('nativephp.postbuild'))->not->toContain('rm -rf public/build');
});

it('refuses to treat a missing vite manifest as a successful frontend', function () {
    $dir = public_path('build');
    $backup = null;

    if (is_dir($dir)) {
        $backup = sys_get_temp_dir().'/rowdeck-vite-'.uniqid('', true);
        rename($dir, $backup);
    }

    try {
        expect(fn () => ViteAssets::assertProductionManifest())
            ->toThrow(RuntimeException::class, 'Vite production assets are missing');
    } finally {
        if (is_string($backup) && is_dir($backup)) {
            rename($backup, $dir);
        }
    }
});

it('deletes the vite hot file so packaged apps cannot point at HMR', function () {
    file_put_contents(ViteAssets::hotFile(), 'http://[::1]:5173');

    ViteAssets::removeHotFile();

    expect(ViteAssets::hotFile())->not->toBeFile();
});

it('builds vite assets, removes public/hot, and fails when npm build fails', function () {
    Process::fake([
        'npm run build' => Process::result(output: "vite v7\n"),
    ]);

    $manifestDir = public_path('build');
    if (! is_dir($manifestDir)) {
        mkdir($manifestDir, 0755, true);
    }
    file_put_contents(ViteAssets::manifestFile(), '{"resources/css/app.css":{"file":"assets/app.css"}}');
    file_put_contents(ViteAssets::hotFile(), 'http://[::1]:5173');

    $this->artisan('rowdeck:prepare-frontend')->assertSuccessful();

    Process::assertRan('npm run build');
    expect(ViteAssets::hotFile())->not->toBeFile()
        ->and(ViteAssets::manifestFile())->toBeFile();

    Process::fake([
        'npm run build' => Process::result(errorOutput: 'missing node_modules', exitCode: 1),
    ]);

    $this->artisan('rowdeck:prepare-frontend')->assertFailed();
});
