<?php

/**
 * Runs benchmark cases against one source tree and prints one JSON line per case.
 *
 * Usage:
 *   php resources/bench/run.php [--tree=DIR] [--case=a,b|all] [--n=N] [--runs=R] [--workdir=DIR]
 *
 * Each case is timed R times in this process; the best work time, the best time of
 * getOutPDFString(), the page count, the output size and the peak memory are reported.
 * Use XDEBUG_MODE=off for meaningful times.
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
function benchArgs(array $argv): array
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

/** @var array<int, string> $argv */
$opt = benchArgs($argv);
$tree = \realpath($opt['tree'] ?? __DIR__ . '/../..');
if ($tree === false || !\is_file($tree . '/vendor/autoload.php')) {
    \fwrite(STDERR, "invalid --tree\n");
    exit(2);
}

$workdir = $opt['workdir'] ?? $tree . '/target/bench';
if (!\is_dir($workdir)) {
    \mkdir($workdir, 0o755, true);
}

require $tree . '/vendor/autoload.php';
if (!\defined('K_PATH_FONTS')) {
    \define('K_PATH_FONTS', $tree . '/vendor/tecnickcom/tc-lib-pdf-font/target/fonts');
}

$cases = ($opt['case'] ?? 'all') === 'all' ? benchCaseNames() : \explode(',', $opt['case'] ?? '');
$runs = \max(1, (int) ($opt['runs'] ?? '3'));

foreach ($cases as $case) {
    $num = isset($opt['n']) ? (int) $opt['n'] : benchDefaultSize($case);
    $best = INF;
    $bestout = INF;
    $pages = 0;
    $size = 0;
    $skipped = false;
    \memory_reset_peak_usage();
    for ($run = 0; $run < $runs; ++$run) {
        $pdf = new \Com\Tecnick\Pdf\Tcpdf('mm', true, false, true);
        $font = $pdf->font->insert($pdf->pon, 'dejavusans', '', 9);
        $page = $pdf->addPage();
        $pdf->page->addContent($font['out']);
        $start = (float) \hrtime(true);
        if (!benchRunCase($pdf, $case, $num, $page, $tree, $workdir, $start)) {
            $skipped = true;
            break;
        }

        $best = \min($best, ((float) \hrtime(true) - $start) / 1e9);
        $start = (float) \hrtime(true);
        $out = $pdf->getOutPDFString();
        $bestout = \min($bestout, ((float) \hrtime(true) - $start) / 1e9);
        $pages = \count($pdf->page->getPages());
        $size = \strlen($out);
    }

    echo
        \json_encode([
            'case' => $case,
            'n' => $num,
            'skipped' => $skipped,
            'work' => $skipped ? null : \round($best, 6),
            'output' => $skipped ? null : \round($bestout, 6),
            'pages' => $pages,
            'size' => $size,
            'peakmb' => \round(\memory_get_peak_usage() / 1_048_576, 1),
        ]),
        "\n";
}
