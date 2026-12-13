<?php

/**
 * Times the alpha split backends of tc-lib-pdf-image and compares their results.
 *
 * Usage:
 *   php resources/bench/image_backends.php [--tree=DIR] [--runs=R] [--level=L] [FILE ...]
 *
 * Without files, the alpha PNG images of the image cases are generated in target/bench.
 * Every available backend splits each image R times; the best time, the size of the
 * plain PNG and whether the mask and the decoded plain pixels equal those of the first
 * backend are printed. A backend that cannot split an image is reported as skipped.
 * Use XDEBUG_MODE=off for meaningful times.
 */

declare(strict_types=1);

require __DIR__ . '/cases.php';

/**
 * Returns the --key=value command line options and the other arguments.
 *
 * @param array<int, string> $argv
 *
 * @return array{0: array<string, string>, 1: list<string>}
 */
function benchImageArgs(array $argv): array
{
    $opt = [];
    $files = [];
    foreach ($argv as $idx => $arg) {
        if ($idx === 0) {
            continue;
        }

        if (!\str_starts_with($arg, '--')) {
            $files[] = $arg;
            continue;
        }

        $pair = \explode('=', \substr($arg, 2), 2);
        $opt[$pair[0]] = $pair[1] ?? '1';
    }

    return [$opt, $files];
}

/**
 * Returns the RGB samples of a PNG image decoded with GD, or an empty string without GD.
 */
function benchImagePixels(string $png): string
{
    if (!\function_exists('imagecreatefromstring')) {
        return '';
    }

    $img = \imagecreatefromstring($png);
    if ($img === false) {
        return '';
    }

    $out = '';
    for ($ypx = 0, $height = \imagesy($img); $ypx < $height; ++$ypx) {
        for ($xpx = 0, $width = \imagesx($img); $xpx < $width; ++$xpx) {
            $out .= \pack('N', ((int) \imagecolorat($img, $xpx, $ypx)) & 0xFF_FFFF);
        }
    }

    return $out;
}

/** @var array<int, string> $argv */
[$opt, $files] = benchImageArgs($argv);
$tree = \realpath($opt['tree'] ?? __DIR__ . '/../..');
if ($tree === false || !\is_file($tree . '/vendor/autoload.php')) {
    \fwrite(STDERR, "invalid --tree\n");
    exit(2);
}

require $tree . '/vendor/autoload.php';
if (!\interface_exists(\Com\Tecnick\Pdf\Image\Split\BackendInterface::class)) {
    \fwrite(STDERR, "the alpha split backends need tc-lib-pdf-image 3.16 or later\n");
    exit(2);
}

$runs = \max(1, (int) ($opt['runs'] ?? '3'));
$level = \max(0, \min(9, (int) ($opt['level'] ?? '9')));

if ($files === []) {
    $workdir = $tree . '/target/bench';
    if (!\is_dir($workdir)) {
        \mkdir($workdir, 0o755, true);
    }

    foreach (['pngalpha', 'pngpal'] as $case) {
        $file = benchImageFile($case, $workdir);
        if ($file !== '') {
            $files[] = $file;
        }
    }
}

$backends = [];
if (\extension_loaded('gd')) {
    $backends['gd'] = new \Com\Tecnick\Pdf\Image\Split\GdBackend();
}

if (\extension_loaded('imagick')) {
    $backends['imagick'] = new \Com\Tecnick\Pdf\Image\Split\ImagickBackend();
}

$backends['php'] = new \Com\Tecnick\Pdf\Image\Split\PhpBackend();

echo "| image | backend | time | plain PNG bytes | mask | plain pixels |\n";
echo "|---|---|---|---|---|---|\n";
foreach ($files as $file) {
    $png = (string) \file_get_contents($file);
    $ref = null;
    foreach ($backends as $name => $backend) {
        $best = INF;
        $split = null;
        try {
            for ($run = 0; $run < $runs; ++$run) {
                $start = (float) \hrtime(true);
                $split = $backend->split($png, $level);
                $best = \min($best, ((float) \hrtime(true) - $start) / 1e9);
            }
        } catch (\Com\Tecnick\Pdf\Image\Exception $exc) {
            \printf("| %s | %s | skipped: %s | | | |\n", \basename($file), $name, $exc->getMessage());
            continue;
        }

        $pixels = benchImagePixels($split['plain']);
        $ref ??= ['mask' => $split['mask'], 'pixels' => $pixels];
        $pixstate = $pixels === $ref['pixels'] ? 'same' : 'differs';
        \printf(
            "| %s | %s | %.3f s | %d | %s | %s |\n",
            \basename($file),
            $name,
            $best,
            \strlen($split['plain']),
            $split['mask'] === $ref['mask'] ? 'same' : 'differs',
            $pixels === '' ? 'not decoded' : $pixstate,
        );
    }
}
