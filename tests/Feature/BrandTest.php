<?php

use App\Livewire\Workspace;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;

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

it('keeps the favicon svg at a 32px intrinsic size', function () {
    $svg = file_get_contents(public_path('favicon.svg'));

    expect($svg)->toContain('width="32"')
        ->and($svg)->toContain('height="32"')
        ->and($svg)->toContain('viewBox="0 0 32 32"');
});

it('renders the mark as a sized svg, never an unconstrained png', function () {
    $html = Blade::render('<x-mark /><x-mark size="20" />');

    expect($html)->not->toContain('<img')
        ->and($html)->not->toContain('icon.png');

    $tags = markTags($html);

    expect($tags)->toHaveCount(2);
    expect(markSize($tags[0]))->toBe(24)
        ->and(markSize($tags[1]))->toBe(20);
});

it('clamps illegal mark sizes to a 24px icon', function () {
    $html = Blade::render('<x-mark size="1024" /><x-mark size="0" /><x-mark width="1024" height="1024" />');
    $tags = markTags($html);

    expect($tags)->toHaveCount(3);

    foreach ($tags as $tag) {
        expect(markSize($tag))->toBe(24)
            ->and($tag)->not->toContain('1024');
    }
});

it('constrains in-app marks in the workspace even without vite css', function () {
    $html = $this->get('/')->assertOk()->getContent();
    $tags = markTags($html);

    expect($tags)->toHaveCount(2)
        ->and($html)->toContain('About Rowdeck')
        ->and($html)->toContain('max-width: 2rem')
        ->and($html)->toContain('max-height: 2rem')
        ->and($html)->not->toContain('<img')
        ->and($html)->not->toMatch('/<(img|image)\b[^>]+\bicon\.png/i');

    $sizes = array_map(fn (string $tag): int => markSize($tag), $tags);

    expect($sizes)->toBe([24, 20]);

    foreach ($tags as $tag) {
        expect($tag)->not->toContain('h-7')
            ->and($tag)->not->toContain('w-7')
            ->and($tag)->not->toContain('h-8')
            ->and($tag)->not->toContain('w-8');
    }
});

it('renders two small marks through livewire and not a third about-strip copy', function () {
    $html = Livewire::test(Workspace::class)->html();
    $tags = markTags($html);

    expect($tags)->toHaveCount(2)
        ->and($html)->toContain('About Rowdeck')
        ->and($html)->not->toContain('<img')
        ->and($html)->not->toContain('icon.png');

    expect(array_map(fn (string $tag): int => markSize($tag), $tags))->toBe([24, 20]);
});

it('excludes the vite hot file from nativephp bundles', function () {
    expect(config('nativephp.cleanup_exclude_files'))->toContain('public/hot');
});
