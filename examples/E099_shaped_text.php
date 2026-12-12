<?php

declare(strict_types=1);

/**
 * E099_shaped_text.php
 *
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 *
 * This file is part of tc-lib-pdf software library.
 */

// NOTE: local file reads (images, fonts, attachments) are restricted to an allowlist of
// trusted paths that covers this package tree, so run the examples in place. To read assets
// from other locations, list them in the 'allowedPaths' entry of the fileOptions constructor
// parameter (see E047_remote_resources_security.php).

// NOTE: run make fonts in the project root to generate the dependencies and example fonts.

// autoloader when using Composer
require __DIR__ . '/../vendor/autoload.php';

// define fonts directory
\define('K_PATH_FONTS', \realpath(__DIR__ . '/../vendor/tecnickcom/tc-lib-pdf-font/target/fonts'));

use Com\Tecnick\Pdf\Shaping\ClusterUnit;
use Com\Tecnick\Pdf\Shaping\ShapedGlyph;
use Com\Tecnick\Pdf\Shaping\ShapedRun;

// The shaped pangrams are stored in examples/data/shaped_text.json, in the data contract of
// doc/SHAPED_TEXT.md, one run per line. Each glyph is a row of the values named by the run
// 'fields'. Each text was shaped once as a whole by an OpenType shaping engine from the
// bundled FreeSerif program and broken into lines at spaces, so the clusters of a line count
// from the start of the whole text (clusterOffset). The file records the size and SHA-256
// digest of the program: glyph indices are only valid for that program. A case with 'rtl'
// set is aligned to the right margin.
$data = \json_decode((string) \file_get_contents(__DIR__ . '/data/shaped_text.json'), true, 16, JSON_THROW_ON_ERROR);
if (!\is_array($data) || !\is_array($data['fontProgram'] ?? null) || !\is_array($data['cases'] ?? null)) {
    throw new \RuntimeException('Invalid shaped text data');
}

$program = \gzuncompress((string) \file_get_contents(K_PATH_FONTS . '/freefont/freeserif.z'));
if (
    !\is_string($program)
    || \strlen($program) !== $data['fontProgram']['bytes']
    || \hash('sha256', $program) !== $data['fontProgram']['sha256']
) {
    throw new \RuntimeException(
        'The bundled FreeSerif program differs from the one the stored runs were shaped with:'
        . ' the glyph indices of examples/data/shaped_text.json do not apply to it',
    );
}

$pdf = new \Com\Tecnick\Pdf\Tcpdf();

$pdf->setCreator('tc-lib-pdf');
$pdf->setAuthor('Nicola Asuni');
$pdf->setSubject('tc-lib-pdf example: 099');
$pdf->setTitle('Shaped Text');
$pdf->setKeywords('TCPDF tc-lib-pdf example shaped text opentype glyph index cluster ActualText');
$pdf->setPDFFilename('099_shaped_text.pdf');

$selectFont = function (string $family, float $size) use ($pdf): void {
    $font = $pdf->font->insert($pdf->pon, $family, '', $size);
    $pdf->page->addContent($font['out']);
};

$note = function (string $txt, float $posy, float $size = 8) use ($pdf, $selectFont): void {
    $selectFont('helvetica', $size);
    $pdf->page->addContent($pdf->getTextCell(txt: $txt, posx: 15, posy: $posy, width: 180, halign: 'L'));
};

/**
 * Returns the ShapedRun of a stored run: each glyph is a row of the values named in 'fields'.
 *
 * @param array<string, mixed> $run
 */
$buildRun = static function (array $run): ShapedRun {
    $fields = \array_map(\strval(...), (array) $run['fields']);
    $glyphs = [];
    foreach ((array) $run['glyphs'] as $row) {
        $glyph = \array_combine($fields, (array) $row);
        $glyphs[] = new ShapedGlyph(
            gid: (int) $glyph['gid'],
            xAdvance: (float) $glyph['xAdvance'],
            xOffset: (float) $glyph['xOffset'],
            yOffset: (float) $glyph['yOffset'],
            text: isset($glyph['text']) ? (string) $glyph['text'] : null,
            cluster: isset($glyph['cluster']) ? (int) $glyph['cluster'] : null,
        );
    }

    if ($run['build'] === 'clusters') {
        return ShapedRun::fromClusters(
            $glyphs,
            (string) $run['text'],
            ClusterUnit::from((string) $run['clusterUnit']),
            (float) $run['unitsPerEm'],
            (int) $run['clusterOffset'],
        );
    }

    return ShapedRun::fromGlyphTexts(
        $glyphs,
        (string) $run['text'],
        (float) $run['unitsPerEm'],
        (bool) $run['rightToLeft'],
    );
};

$pdf->addPage();
$selectFont('helvetica', 14);
$pdf->page->addContent($pdf->getTextCell(txt: 'Shaped text', posx: 15, posy: 15, width: 180, halign: 'L'));
$note(
    'Each case below was shaped by an OpenType shaping engine and stored as positioned glyphs. The first lines'
    . ' draw the stored runs with addShapedTextLine(); the next lines draw the same text with getTextCell(),'
    . ' which maps one character to one glyph. Each shaped line carries its text for copy and search: every'
    . ' glyph maps to the text of its cluster, and the line text is its ActualText.',
    23,
);

$size = 14;
$lineHeight = 7;
$posy = 45;
foreach ($data['cases'] as $case) {
    $case = (array) $case;
    $runs = \array_map($buildRun, \array_map(static fn(mixed $run): array => (array) $run, (array) $case['runs']));

    $glyphs = 0;
    $width = 0.0;
    $selectFont('freeserif', $size);
    if ($pdf->font->getCurrentGlyphCount() !== $data['fontProgram']['numGlyphs']) {
        throw new \RuntimeException('The glyph count of FreeSerif differs from the stored one');
    }

    $rtl = ($case['rtl'] ?? false) === true;
    $lines = [];
    foreach ($runs as $idx => $run) {
        $runWidth = $pdf->getShapedTextWidth($run);
        $pdf->addShapedTextLine($run, -1, $rtl ? 195 - $runWidth : 15, $posy + 6 + ($idx * $lineHeight));
        $glyphs += \count($run->getGlyphs());
        $width = \max($width, $runWidth);
        $lines[] = $run->getText();
    }

    $cmpy = $posy + 1 + (\count($runs) * $lineHeight);
    $pdf->page->addContent($pdf->getTextCell(
        txt: \implode("\n", $lines),
        posx: 15,
        posy: $cmpy,
        width: 180,
        halign: $rtl ? 'R' : 'L',
    ));
    $cell = $pdf->getLastCellBBox();

    $note(
        \sprintf(
            '%s: %d glyphs in %d %s, %d characters, longest line %.2F mm at %d pt.',
            (string) $case['label'],
            $glyphs,
            \count($runs),
            \count($runs) === 1 ? 'line' : 'lines',
            \mb_strlen((string) $case['text'], 'UTF-8'),
            $width,
            $size,
        ),
        $posy - 4,
    );
    $posy = $cell['y'] + $cell['h'] + 10;
}

$rawpdf = $pdf->getOutPDFString();
$pdf->renderPDF(rawpdf: $rawpdf);
