<?php

namespace App\Release;

use Illuminate\Support\Facades\Process;
use RuntimeException;

class GithubDraftRelease
{
    public function ensureDraft(ReleaseVersion $version): void
    {
        $view = Process::run(['gh', 'release', 'view', $version->tag, '--repo', 'tibor-src/rowdeck']);

        if ($view->successful()) {
            return;
        }

        $create = Process::run([
            'gh', 'release', 'create', $version->tag,
            '--repo', 'tibor-src/rowdeck',
            '--draft',
            '--title', $version->tag,
            '--notes', 'Rowdeck '.$version->tag,
        ]);

        if ($create->failed()) {
            throw new RuntimeException(
                'Could not create GitHub draft release '.$version->tag.': '.trim($create->errorOutput()),
            );
        }
    }

    public function publish(ReleaseVersion $version): void
    {
        $result = Process::run([
            'gh', 'release', 'edit', $version->tag,
            '--repo', 'tibor-src/rowdeck',
            '--draft=false',
        ]);

        if ($result->failed()) {
            throw new RuntimeException(
                'Could not publish GitHub release '.$version->tag.': '.trim($result->errorOutput()),
            );
        }
    }
}
