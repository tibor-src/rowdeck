<?php

namespace App\Database;

final class Identifier
{
    public static function quote(string $name, Driver $driver): string
    {
        return match ($driver) {
            Driver::Mysql => '`'.str_replace('`', '``', $name).'`',
            Driver::Sqlite => '"'.str_replace('"', '""', $name).'"',
        };
    }
}
