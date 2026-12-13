<?php

/**
 * Converts the JSON lines written by run.php into a Markdown table.
 *
 * Usage:
 *   php resources/bench/report.php FILE
 */

declare(strict_types=1);

/**
 * Returns a scalar JSON value as table text.
 */
function reportCell(mixed $value): string
{
    if (\is_string($value)) {
        return $value;
    }

    if (\is_int($value) || \is_float($value)) {
        return (string) $value;
    }

    return '';
}

$file = $argv[1] ?? '';
$lines = $file === '' ? false : \file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
if ($lines === false) {
    \fwrite(STDERR, "usage: report.php FILE\n");
    exit(2);
}

echo "| mode | case | n | work | output | pages | size | peak MB |\n";
echo "|---|---|---|---|---|---|---|---|\n";
foreach ($lines as $line) {
    $row = \json_decode($line, true);
    if (!\is_array($row)) {
        continue;
    }

    $skipped = ($row['skipped'] ?? false) === true;
    \printf(
        "| %s | %s | %s | %s | %s | %s | %s | %s |\n",
        reportCell($row['mode'] ?? ''),
        reportCell($row['case'] ?? ''),
        reportCell($row['n'] ?? ''),
        $skipped ? 'skipped' : \sprintf('%.3f s', \floatval($row['work'] ?? 0)),
        $skipped ? '' : \sprintf('%.3f s', \floatval($row['output'] ?? 0)),
        reportCell($row['pages'] ?? ''),
        reportCell($row['size'] ?? ''),
        reportCell($row['peakmb'] ?? ''),
    );
}
