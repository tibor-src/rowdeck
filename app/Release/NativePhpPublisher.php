<?php

namespace App\Release;

interface NativePhpPublisher
{
    /**
     * @param  array<string, string>  $env
     */
    public function publish(string $os, string $arch, array $env): NativePhpPublishResult;
}
