<?php

namespace App\Release;

use InvalidArgumentException;

final readonly class ReleaseVersion
{
    public function __construct(
        public string $number,
        public string $tag,
    ) {}

    public static function parse(string $value): self
    {
        $trimmed = trim($value);
        $number = str_starts_with(strtolower($trimmed), 'v')
            ? substr($trimmed, 1)
            : $trimmed;

        if (preg_match('/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?$/', $number) !== 1) {
            throw new InvalidArgumentException(
                "Version [{$value}] must be SemVer like 1.0.0 or v1.0.0.",
            );
        }

        return new self($number, 'v'.$number);
    }
}
