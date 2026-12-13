<?php

/**
 * Summarizes an Xdebug cachegrind profile.
 *
 * Usage:
 *   php resources/bench/profile.php FILE [--top=N] [--callers=NEEDLE] [--callees=NEEDLE]
 *
 * Without --callers or --callees it prints the functions with the highest self and
 * inclusive time and their call counts. Gzip-compressed files are read directly.
 * Xdebug inflates the cost of function calls, so use the figures to compare call
 * counts and candidates, not as wall-clock time.
 */

declare(strict_types=1);

/**
 * Returns the --key=value command line options.
 *
 * @param array<int, string> $argv
 *
 * @return array<string, string>
 */
function profileArgs(array $argv): array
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
 * Resolves a compressed cachegrind name reference such as "(12) Name" or "(12)".
 *
 * @param array<string, string> $names
 */
function profileName(string $ref, array &$names): string
{
    $match = [];
    if (\preg_match('/^\((\d+)\)(?: (.*))?$/', $ref, $match) !== 1) {
        return $ref;
    }

    $name = $match[2] ?? '';
    if ($name !== '') {
        $names[$match[1]] = $name;
    }

    return $names[$match[1]] ?? $ref;
}

/** @var array<int, string> $argv */
$opt = profileArgs($argv);
$file = $argv[1] ?? '';
if ($file === '' || !\is_file($file)) {
    \fwrite(STDERR, "usage: profile.php FILE [--top=N] [--callers=NEEDLE] [--callees=NEEDLE]\n");
    exit(2);
}

$handle = \gzopen($file, 'r');
if ($handle === false) {
    exit(2);
}

$top = (int) ($opt['top'] ?? '30');
$names = [];
$self = [];
$childcost = [];
$calls = [];
$edges = [];
$cur = '';
$callee = '';
$incall = false;
while (($line = \gzgets($handle)) !== false) {
    $line = \rtrim($line);
    if (\str_starts_with($line, 'fn=')) {
        $cur = profileName(\substr($line, 3), $names);
        $incall = false;
        continue;
    }

    if (\str_starts_with($line, 'cfn=')) {
        $callee = profileName(\substr($line, 4), $names);
        continue;
    }

    if (\str_starts_with($line, 'calls=')) {
        $count = (int) \substr($line, 6);
        $calls[$callee] = ($calls[$callee] ?? 0) + $count;
        $edges[$cur][$callee]['calls'] = ($edges[$cur][$callee]['calls'] ?? 0) + $count;
        $incall = true;
        continue;
    }

    if ($line === '' || !\ctype_digit($line[0])) {
        continue;
    }

    $parts = \explode(' ', $line);
    $cost = (int) ($parts[1] ?? '0');
    if ($incall) {
        $childcost[$cur] = ($childcost[$cur] ?? 0) + $cost;
        $edges[$cur][$callee]['cost'] = ($edges[$cur][$callee]['cost'] ?? 0) + $cost;
        $incall = false;
        continue;
    }

    $self[$cur] = ($self[$cur] ?? 0) + $cost;
}

\gzclose($handle);

if (isset($opt['callers']) || isset($opt['callees'])) {
    $needle = $opt['callers'] ?? $opt['callees'] ?? '';
    $rows = [];
    foreach ($edges as $caller => $targets) {
        foreach ($targets as $target => $edge) {
            $subject = isset($opt['callers']) ? $target : $caller;
            if (!\str_contains($subject, $needle)) {
                continue;
            }

            $other = isset($opt['callers']) ? $caller : $target;
            $rows[$subject . ' <-> ' . $other] = [$edge['calls'] ?? 0, $edge['cost'] ?? 0, $subject, $other];
        }
    }

    \uasort($rows, static fn(array $left, array $right): int => $right[1] <=> $left[1]);
    foreach (\array_slice($rows, 0, $top) as $row) {
        \printf(
            "%10.1f ms %8d calls  %s %s %s\n",
            $row[1] / 1e5,
            $row[0],
            $row[2],
            isset($opt['callers']) ? '<-' : '->',
            $row[3],
        );
    }

    exit(0);
}

$incl = [];
foreach ($self as $name => $cost) {
    $incl[$name] = $cost + ($childcost[$name] ?? 0);
}

\arsort($self);
\arsort($incl);
echo "== self\n";
foreach (\array_slice($self, 0, $top, true) as $name => $cost) {
    \printf("%10.1f ms %8d calls  %s\n", $cost / 1e5, $calls[$name] ?? 0, $name);
}

echo "== inclusive\n";
foreach (\array_slice($incl, 0, $top, true) as $name => $cost) {
    \printf("%10.1f ms %8d calls  %s\n", $cost / 1e5, $calls[$name] ?? 0, $name);
}
