<?php

namespace App\Database;

final class SqlStatements
{
    /**
     * Split a SQL script into statements on semicolons outside quotes and comments.
     *
     * @return list<string>
     */
    public static function split(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $length = strlen($sql);
        $state = 'normal';
        $i = 0;

        while ($i < $length) {
            $char = $sql[$i];
            $next = $i + 1 < $length ? $sql[$i + 1] : '';

            if ($state === 'normal') {
                if ($char === '-' && $next === '-') {
                    $buffer .= $char.$next;
                    $state = 'line_comment';
                    $i += 2;

                    continue;
                }

                if ($char === '#') {
                    $buffer .= $char;
                    $state = 'line_comment';
                    $i++;

                    continue;
                }

                if ($char === '/' && $next === '*') {
                    $buffer .= $char.$next;
                    $state = 'block_comment';
                    $i += 2;

                    continue;
                }

                if ($char === "'" || $char === '"' || $char === '`') {
                    $buffer .= $char;
                    $state = $char;
                    $i++;

                    continue;
                }

                if ($char === ';') {
                    $statement = trim($buffer);

                    if ($statement !== '') {
                        $statements[] = $statement;
                    }

                    $buffer = '';
                    $i++;

                    continue;
                }

                $buffer .= $char;
                $i++;

                continue;
            }

            if ($state === 'line_comment') {
                $buffer .= $char;

                if ($char === "\n") {
                    $state = 'normal';
                }

                $i++;

                continue;
            }

            if ($state === 'block_comment') {
                $buffer .= $char;

                if ($char === '*' && $next === '/') {
                    $buffer .= $next;
                    $state = 'normal';
                    $i += 2;

                    continue;
                }

                $i++;

                continue;
            }

            $buffer .= $char;

            if ($char === '\\' && $next !== '') {
                $buffer .= $next;
                $i += 2;

                continue;
            }

            if ($char === $state) {
                if ($next === $state) {
                    $buffer .= $next;
                    $i += 2;

                    continue;
                }

                $state = 'normal';
            }

            $i++;
        }

        $statement = trim($buffer);

        if ($statement !== '') {
            $statements[] = $statement;
        }

        return $statements;
    }
}
