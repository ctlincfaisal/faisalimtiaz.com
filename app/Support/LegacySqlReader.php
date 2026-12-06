<?php

namespace App\Support;

use RuntimeException;

class LegacySqlReader
{
    public const TABLES = [
        'contacts', 'marketing_templates', 'marketing_emails', 'marketing_email_opens',
        'marketing_followup_emails', 'marketing_followup_email_opens', 'marketing_unsubscribes',
        'website_visits', 'website_clicks',
    ];

    /** Decode INSERT literals only. Never execute SQL from a backup. */
    public function read(string $path): array
    {
        if (! is_file($path) || ! is_readable($path) || filesize($path) > 50 * 1024 * 1024) {
            throw new RuntimeException('Legacy SQL backup must be a readable file no larger than 50 MB.');
        }
        $sql = file_get_contents($path);
        $tables = array_fill_keys(self::TABLES, []);
        $offset = 0;
        $pattern = '/^INSERT INTO `([a-z_]+)` \(([^\r\n]+)\) VALUES\s*/m';
        while (preg_match($pattern, $sql, $match, PREG_OFFSET_CAPTURE, $offset)) {
            $table = $match[1][0];
            preg_match_all('/`([a-z_]+)`/', $match[2][0], $names);
            $columns = $names[1];
            $position = $match[0][1] + strlen($match[0][0]);
            while (true) {
                $this->whitespace($sql, $position);
                if (($sql[$position] ?? '') !== '(') {
                    break;
                }
                $position++;
                $values = [];
                while (true) {
                    $this->whitespace($sql, $position);
                    $values[] = $this->literal($sql, $position);
                    $this->whitespace($sql, $position);
                    $separator = $sql[$position++] ?? '';
                    if ($separator === ')') {
                        break;
                    }
                    if ($separator !== ',') {
                        throw new RuntimeException('Unsupported SQL value syntax in legacy backup.');
                    }
                }
                if (count($columns) !== count($values)) {
                    throw new RuntimeException('Column/value mismatch in legacy backup.');
                }
                if (array_key_exists($table, $tables)) {
                    $record = array_combine($columns, $values);
                    if (! isset($record['id']) || ! is_int($record['id'])) {
                        throw new RuntimeException('Legacy rows must have numeric IDs.');
                    }
                    if (isset($tables[$table][$record['id']])) {
                        throw new RuntimeException('Duplicate source ID in legacy backup.');
                    }
                    $tables[$table][$record['id']] = $record;
                }
                $this->whitespace($sql, $position);
                if (($sql[$position] ?? '') !== ',') {
                    if (($sql[$position] ?? '') !== ';') {
                        throw new RuntimeException('Unsupported SQL INSERT suffix in legacy backup.');
                    }
                    $position++;
                    break;
                }
                $position++;
            }
            $offset = $position;
        }

        return $tables;
    }

    private function whitespace(string $sql, int &$position): void
    {
        while (isset($sql[$position]) && ctype_space($sql[$position])) {
            $position++;
        }
    }

    private function literal(string $sql, int &$position): string|int|float|null
    {
        if (($sql[$position] ?? '') === "'") {
            $position++;
            $value = '';
            while (isset($sql[$position])) {
                $character = $sql[$position++];
                if ($character === '\\') {
                    $escaped = $sql[$position++] ?? '';
                    $value .= match ($escaped) {
                        'n' => "\n", 'r' => "\r", 't' => "\t", '0' => "\0", 'Z' => "\x1a", 'b' => "\x08",
                        default => $escaped,
                    };
                } elseif ($character === "'") {
                    if (($sql[$position] ?? '') === "'") {
                        $position++;
                        $value .= "'";
                    } else {
                        return $value;
                    }
                } else {
                    $value .= $character;
                }
            }
            throw new RuntimeException('Unterminated SQL string in legacy backup.');
        }
        $start = $position;
        while (isset($sql[$position]) && ! in_array($sql[$position], [',', ')'], true)) {
            $position++;
        }
        $value = trim(substr($sql, $start, $position - $start));
        if (strtoupper($value) === 'NULL') {
            return null;
        }
        if (preg_match('/^-?\d+$/D', $value)) {
            return (int) $value;
        }
        if (is_numeric($value)) {
            return (float) $value;
        }

        throw new RuntimeException('SQL expressions are not allowed in the legacy data import.');
    }
}
