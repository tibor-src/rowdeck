<?php

namespace App\Release;

final readonly class NativePhpPublishResult
{
    public function __construct(
        public bool $ok,
        public string $output,
    ) {}
}
