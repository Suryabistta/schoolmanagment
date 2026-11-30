<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/** CSV helpers shared by admin exports. */
final class Csv
{
    /** Neutralise spreadsheet formula injection (=, +, -, @, tab, CR at the start of a cell). */
    public static function safe(mixed $value): string
    {
        $value = $value instanceof \BackedEnum ? (string) $value->value : (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    /**
     * Stream a UTF-8 CSV (with BOM so Excel shows Nepali text correctly).
     *
     * @param  list<string>  $header
     * @param  callable(callable(array): void): void  $rows  receives a writer to call once per row
     */
    public static function download(string $filename, array $header, callable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header);
            $rows(function (array $row) use ($out) {
                fputcsv($out, array_map([self::class, 'safe'], $row));
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Write the same UTF-8 CSV (BOM, formula-safe cells) to a file, one row at a time.
     *
     * @param  list<string>  $header
     * @param  callable(callable(array): void): void  $rows  receives a writer to call once per row
     * @return int the number of rows written (not counting the header)
     */
    public static function writeFile(string $path, array $header, callable $rows): int
    {
        $out = fopen($path, 'xb');
        if (! $out) {
            throw new \RuntimeException("Cannot create {$path}");
        }

        $count = 0;
        try {
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header, escape: '');
            $rows(function (array $row) use ($out, &$count) {
                fputcsv($out, array_map([self::class, 'safe'], $row), escape: '');
                $count++;
            });
        } finally {
            fclose($out);
        }

        return $count;
    }

    /**
     * Read a CSV file into rows keyed by its (lower-cased, trimmed) header row.
     * Strips a UTF-8 BOM, skips blank lines and undoes the "'" prefix added by safe().
     *
     * @return list<array<string, string>>|null null if the file has no header row
     */
    public static function read(string $path, int $maxRows = 5000): ?array
    {
        $handle = fopen($path, 'rb');
        if (! $handle) {
            return null;
        }

        $header = fgetcsv($handle, escape: '');
        if (! $header || $header === [null]) {
            fclose($handle);

            return null;
        }
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $header);

        $rows = [];
        while (($line = fgetcsv($handle, escape: '')) !== false && count($rows) <= $maxRows) {
            if ($line === [null] || implode('', array_map('trim', array_map('strval', $line))) === '') {
                continue;
            }
            $row = [];
            foreach ($header as $i => $key) {
                $value = trim((string) ($line[$i] ?? ''));
                $row[$key] = preg_match("/^'[=+\-@]/", $value) ? substr($value, 1) : $value;
            }
            $rows[] = $row;
        }
        fclose($handle);

        return $rows;
    }
}
