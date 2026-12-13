<?php

/**
 * Compares two source trees on the benchmark cases and on whole examples.
 *
 * Usage:
 *   php resources/bench/compare.php --a=DIR --b=DIR [--case=a,b|all] [--n=N] [--runs=R]
 *     [--rounds=K] [--examples=E004,E093] [--php-args="-d opcache.enable_cli=1"]
 *     [--markdown=FILE]
 *
 * Cases run in separate processes, alternating A and B for K rounds; the best time of
 * each tree is reported. Examples are timed as whole processes with their output discarded.
 */

declare(strict_types=1);

require __DIR__ . '/cases.php';

/**
 * Returns the --key=value command line options.
 *
 * @param array<int, string> $argv
 *
 * @return array<string, string>
 */
function compareArgs(array $argv): array
{
    $out = [];
    foreach ($argv as $idx => $arg) {
        if ($idx === 0 || !\str_starts_with($arg, '--')) {
            continue;
        }

        $pair = \explode('=', \substr($arg, 2), 2);
        $out[$pair[0]] = $pair[1] ?? '1';
    }

    return $out;
}

/**
 * Runs one case on one tree and returns the decoded result line.
 *
 * @return array<string, mixed>
 */
function compareRunCase(string $php, string $tree, string $case, string $num, string $runs): array
{
    $cmd =
        'XDEBUG_MODE=off '
        . $php
        . ' -d memory_limit=-1 '
        . \escapeshellarg(__DIR__ . '/run.php')
        . ' --tree='
        . \escapeshellarg($tree)
        . ' --case='
        . \escapeshellarg($case)
        . ' --runs='
        . \escapeshellarg($runs)
        . ($num === '' ? '' : ' --n=' . \escapeshellarg($num));
    $line = (string) \shell_exec($cmd . ' 2>/dev/null');
    $res = \json_decode(\trim($line), true);
    return \is_array($res) ? $res : ['skipped' => true];
}

/**
 * Runs one example of one tree as a process and returns its wall time in seconds.
 */
function compareRunExample(string $php, string $tree, string $example): float
{
    $files = \glob($tree . '/examples/' . $example . '*.php');
    if ($files === false || $files === []) {
        return INF;
    }

    $cmd =
        'cd '
        . \escapeshellarg($tree)
        . ' && XDEBUG_MODE=off '
        . $php
        . ' -d memory_limit=-1 '
        . \escapeshellarg($files[0])
        . ' >/dev/null 2>&1';
    $start = (float) \hrtime(true);
    \shell_exec($cmd);
    return ((float) \hrtime(true) - $start) / 1e9;
}

/** @var array<int, string> $argv */
$opt = compareArgs($argv);
$treea = \realpath($opt['a'] ?? '');
$treeb = \realpath($opt['b'] ?? __DIR__ . '/../..');
if ($treea === false || $treeb === false) {
    \fwrite(STDERR, "invalid --a or --b\n");
    exit(2);
}

$php = \escapeshellarg(PHP_BINARY) . ' ' . ($opt['php-args'] ?? '');
$cases = ($opt['case'] ?? 'all') === 'all' ? benchCaseNames() : \array_filter(\explode(',', $opt['case'] ?? ''));
$examples = \array_filter(\explode(',', $opt['examples'] ?? ''));
$rounds = \max(1, (int) ($opt['rounds'] ?? '2'));
$runs = $opt['runs'] ?? '3';
$num = $opt['n'] ?? '';

$rows = [];
foreach ($cases as $case) {
    $besta = INF;
    $bestb = INF;
    $resa = [];
    $resb = [];
    for ($round = 0; $round < $rounds; ++$round) {
        $resa = compareRunCase($php, $treea, $case, $num, $runs);
        $resb = compareRunCase($php, $treeb, $case, $num, $runs);
        if (($resa['skipped'] ?? true) === true || ($resb['skipped'] ?? true) === true) {
            break;
        }

        $besta = \min($besta, \floatval($resa['work'] ?? INF));
        $bestb = \min($bestb, \floatval($resb['work'] ?? INF));
    }

    if (\is_infinite($besta) || \is_infinite($bestb)) {
        $rows[] = [$case, 'skipped', '', '', '', ''];
        continue;
    }

    $rows[] = [
        $case,
        \sprintf('%.3f s', $besta),
        \sprintf('%.3f s', $bestb),
        \sprintf('%+.1f%%', (($bestb - $besta) * 100) / $besta),
        \sprintf('%s / %s', (string) \json_encode($resa['size'] ?? 0), (string) \json_encode($resb['size'] ?? 0)),
        \sprintf('%s / %s', (string) \json_encode($resa['peakmb'] ?? 0), (string) \json_encode($resb['peakmb'] ?? 0)),
    ];
}

foreach ($examples as $example) {
    $besta = INF;
    $bestb = INF;
    for ($round = 0; $round < $rounds; ++$round) {
        $besta = \min($besta, compareRunExample($php, $treea, $example));
        $bestb = \min($bestb, compareRunExample($php, $treeb, $example));
    }

    $rows[] = [
        $example,
        \sprintf('%.3f s', $besta),
        \sprintf('%.3f s', $bestb),
        \sprintf('%+.1f%%', (($bestb - $besta) * 100) / $besta),
        '',
        '',
    ];
}

$lines = ['| case | A | B | change | size A / B | peak MB A / B |', '|---|---|---|---|---|---|'];
foreach ($rows as $row) {
    $lines[] = '| ' . \implode(' | ', $row) . ' |';
}

$table = \implode("\n", $lines) . "\n";
echo 'A: ' . $treea . "\nB: " . $treeb . "\nPHP: " . $php . "\n\n" . $table;
if (isset($opt['markdown'])) {
    \file_put_contents($opt['markdown'], $table);
}
