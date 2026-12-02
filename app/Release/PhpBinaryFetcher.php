<?php

namespace App\Release;

use Illuminate\Support\Facades\Process;
use RuntimeException;

class PhpBinaryFetcher
{
    public function ensure(): void
    {
        $script = base_path('scripts/fetch-php-with-mysql.sh');
        $result = Process::path(base_path())
            ->timeout(600)
            ->run([$script]);

        if ($result->failed()) {
            throw new RuntimeException(
                trim($result->errorOutput()) !== ''
                    ? trim($result->errorOutput())
                    : 'Failed to fetch PHP binaries with pdo_mysql.',
            );
        }
    }
}
