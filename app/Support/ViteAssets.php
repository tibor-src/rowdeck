<?php

namespace App\Support;

use Illuminate\Support\Facades\Vite;
use RuntimeException;

final class ViteAssets
{
    public static function hotFile(): string
    {
        return public_path('hot');
    }

    public static function manifestFile(): string
    {
        return public_path('build/manifest.json');
    }

    public static function disabledHotFile(): string
    {
        return storage_path('framework/vite-hot-disabled');
    }

    public static function removeHotFile(): void
    {
        $hot = self::hotFile();

        if (is_file($hot)) {
            unlink($hot);
        }
    }

    public static function disableHotReload(): void
    {
        self::removeHotFile();
        Vite::useHotFile(self::disabledHotFile());
    }

    public static function assertProductionManifest(): void
    {
        if (! is_file(self::manifestFile())) {
            throw new RuntimeException(
                'Vite production assets are missing. Run `npm run build` so public/build/manifest.json exists before packaging.',
            );
        }
    }
}
