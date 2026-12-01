<?php

namespace App\Console\Commands;

use App\Support\ViteAssets;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use RuntimeException;

class PrepareFrontendCommand extends Command
{
    protected $signature = 'rowdeck:prepare-frontend';

    protected $description = 'Build production Vite assets and remove the Vite hot file for NativePHP packaging.';

    public function handle(): int
    {
        ViteAssets::removeHotFile();

        $result = Process::path(base_path())
            ->timeout(300)
            ->run('npm run build');

        $this->output->write($result->output());

        if ($result->failed()) {
            $error = $result->errorOutput();
            $this->error($error !== '' ? $error : 'npm run build failed.');

            return self::FAILURE;
        }

        try {
            ViteAssets::assertProductionManifest();
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if (is_file(ViteAssets::hotFile())) {
            $this->error('Vite wrote public/hot during a production build.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
