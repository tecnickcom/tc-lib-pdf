<?php

declare(strict_types=1);

/**
 * E074_text_cell_fit_modes.php
 *
 * Demonstrates getTextCell/addTextCell fit modes:
 * T, S, F and disabled behavior, and text kept on one line
 * or on its explicit lines by reducing the font size.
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

$pdf = new \Com\Tecnick\Pdf\Tcpdf();

$pdf->setCreator('tc-lib-pdf');
$pdf->setAuthor('Nicola Asuni');
$pdf->setSubject('tc-lib-pdf example: 074');
$pdf->setTitle('Text Cell Fit Modes');
$pdf->setKeywords('TCPDF tc-lib-pdf example text cell fit T S F');
$pdf->setPDFFilename('074_text_cell_fit_modes.pdf');

$titleFont = $pdf->font->insert($pdf->pon, 'helvetica', 'B', 14);

// ----------

$pdf->addPage();
$pdf->page->addContent($titleFont['out']);
$pdf->page->addContent($pdf->getTextCell(
    txt: 'getTextCell() fit mode',
    posx: 15,
    posy: 15,
    valign: \Com\Tecnick\Pdf\TextVAlign::Top,
    halign: \Com\Tecnick\Pdf\TextHAlign::Left,
));

$baseFont = $pdf->font->insert($pdf->pon, 'helvetica', '', 11);

$cellStyle = [
    'all' => [
        'lineWidth' => 0.3,
        'lineCap' => 'butt',
        'lineJoin' => 'miter',
        'dashArray' => [],
        'dashPhase' => 0,
        'lineColor' => '#4a5b70',
        'fillColor' => '#ffffff',
    ],
];

$pdf->page->addContent($baseFont['out']);

$pdf->page->addContent($pdf->getTextCell(
    txt: 'Long text scenario (overflow):',
    posx: 15,
    posy: 30,
    valign: \Com\Tecnick\Pdf\TextVAlign::Top,
    halign: \Com\Tecnick\Pdf\TextHAlign::Left,
));

$longSample = 'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.';
$modesL = [
    \Com\Tecnick\Pdf\TextFitMode::Truncate,
    \Com\Tecnick\Pdf\TextFitMode::Stretch,
    \Com\Tecnick\Pdf\TextFitMode::ShrinkFont,
    \Com\Tecnick\Pdf\TextFitMode::Off,
];
$modeY = 40;

foreach ($modesL as $mode) {
    $label = $mode === \Com\Tecnick\Pdf\TextFitMode::Off ? 'fit=(disabled)' : 'fit=' . $mode->value;

    $pdf->page->addContent($pdf->getTextCell(
        txt: $label,
        posx: 15,
        posy: $modeY,
        width: 24,
        height: 6,
        valign: \Com\Tecnick\Pdf\TextVAlign::Top,
        halign: \Com\Tecnick\Pdf\TextHAlign::Right,
    ));

    // one line
    $pdf->page->addContent($pdf->getTextCell(
        txt: $longSample,
        posx: 41,
        posy: $modeY,
        width: 160,
        height: 5,
        valign: \Com\Tecnick\Pdf\TextVAlign::Top,
        halign: \Com\Tecnick\Pdf\TextHAlign::Left,
        styles: $cellStyle,
        fit: $mode,
    ));

    // multiple lines
    $pdf->page->addContent($pdf->getTextCell(
        txt: $longSample,
        posx: 41,
        posy: $modeY + 8,
        width: 80,
        height: 10,
        valign: \Com\Tecnick\Pdf\TextVAlign::Top,
        halign: \Com\Tecnick\Pdf\TextHAlign::Left,
        styles: $cellStyle,
        fit: $mode,
    ));

    $modeY += 25;
}

// ----------

$page = $pdf->addPage();
$pid = $page['pid'];

$pdf->page->addContent($titleFont['out']);
$pdf->page->addContent($pdf->getTextCell(
    txt: 'addTextCell() fit mode',
    posx: 15,
    posy: 15,
    valign: \Com\Tecnick\Pdf\TextVAlign::Top,
    halign: \Com\Tecnick\Pdf\TextHAlign::Left,
));

$pdf->page->addContent($baseFont['out']);

$pdf->page->addContent($pdf->getTextCell(
    txt: 'Long text scenario (overflow):',
    posx: 15,
    posy: 30,
    valign: \Com\Tecnick\Pdf\TextVAlign::Top,
    halign: \Com\Tecnick\Pdf\TextHAlign::Left,
));

$modeY = 40;

foreach ($modesL as $mode) {
    $label = $mode === \Com\Tecnick\Pdf\TextFitMode::Off ? 'fit=(disabled)' : 'fit=' . $mode->value;

    $pdf->page->addContent($pdf->getTextCell(
        txt: $label,
        posx: 15,
        posy: $modeY,
        width: 24,
        height: 6,
        valign: \Com\Tecnick\Pdf\TextVAlign::Top,
        halign: \Com\Tecnick\Pdf\TextHAlign::Right,
    ));

    // one line
    $pdf->addTextCell(
        txt: $longSample,
        pid: $pid,
        posx: 41,
        posy: $modeY,
        width: 160,
        height: 5,
        valign: \Com\Tecnick\Pdf\TextVAlign::Top,
        halign: \Com\Tecnick\Pdf\TextHAlign::Left,
        styles: $cellStyle,
        fit: $mode,
    );

    // multiple lines
    $pdf->addTextCell(
        txt: $longSample,
        pid: $pid,
        posx: 41,
        posy: $modeY + 8,
        width: 80,
        height: 10,
        valign: \Com\Tecnick\Pdf\TextVAlign::Top,
        halign: \Com\Tecnick\Pdf\TextHAlign::Left,
        styles: $cellStyle,
        fit: $mode,
    );

    $modeY += 25;
}

// ----------
// /\/\/\/\/\
// ----------

$pdf->addPage();
$pdf->page->addContent($titleFont['out']);
$pdf->page->addContent($pdf->getTextCell(
    txt: 'getTextCell() fit mode long word (hyphenated)',
    posx: 15,
    posy: 15,
    width: 180,
    valign: \Com\Tecnick\Pdf\TextVAlign::Top,
    halign: \Com\Tecnick\Pdf\TextHAlign::Left,
));

$baseFont = $pdf->font->insert($pdf->pon, 'helvetica', '', 11);

$cellStyle = [
    'all' => [
        'lineWidth' => 0.3,
        'lineCap' => 'butt',
        'lineJoin' => 'miter',
        'dashArray' => [],
        'dashPhase' => 0,
        'lineColor' => '#4a5b70',
        'fillColor' => '#ffffff',
    ],
];

$pdf->page->addContent($baseFont['out']);

$pdf->page->addContent($pdf->getTextCell(
    txt: 'Long word scenario (overflow):',
    posx: 15,
    posy: 30,
    valign: \Com\Tecnick\Pdf\TextVAlign::Top,
    halign: \Com\Tecnick\Pdf\TextHAlign::Left,
));

// Define a custom hyphenation pattern that splits a word after each character.
// See loadTexHyphenPatterns() for language-specific hyphenation patterns.
$singleCharPattern = [];
foreach (range('a', 'z') as $letter) {
    $singleCharPattern[$letter] = $letter . '1';
}
$pdf->setTexHyphenPatterns(patterns: $singleCharPattern);

$longWord = 'Loremipsumdolorsitametconsecteturadipiscingelitseddoeiusmodtemporincididuntutlaboreetdoloremagnaaliqua.';
$modesL = [
    \Com\Tecnick\Pdf\TextFitMode::Truncate,
    \Com\Tecnick\Pdf\TextFitMode::Stretch,
    \Com\Tecnick\Pdf\TextFitMode::ShrinkFont,
    \Com\Tecnick\Pdf\TextFitMode::Off,
];
$modeY = 40;

foreach ($modesL as $mode) {
    $label = $mode === \Com\Tecnick\Pdf\TextFitMode::Off ? 'fit=(disabled)' : 'fit=' . $mode->value;

    $pdf->page->addContent($pdf->getTextCell(
        txt: $label,
        posx: 15,
        posy: $modeY,
        width: 24,
        height: 6,
        valign: \Com\Tecnick\Pdf\TextVAlign::Top,
        halign: \Com\Tecnick\Pdf\TextHAlign::Right,
    ));

    // one line
    $pdf->page->addContent($pdf->getTextCell(
        txt: $longWord,
        posx: 41,
        posy: $modeY,
        width: 160,
        height: 5,
        valign: \Com\Tecnick\Pdf\TextVAlign::Top,
        halign: \Com\Tecnick\Pdf\TextHAlign::Left,
        styles: $cellStyle,
        fit: $mode,
    ));

    // multiple lines
    $pdf->page->addContent($pdf->getTextCell(
        txt: $longWord,
        posx: 41,
        posy: $modeY + 8,
        width: 80,
        height: 10,
        valign: \Com\Tecnick\Pdf\TextVAlign::Top,
        halign: \Com\Tecnick\Pdf\TextHAlign::Left,
        styles: $cellStyle,
        fit: $mode,
    ));

    $modeY += 25;
}

// ----------

$page = $pdf->addPage();
$pid = $page['pid'];

$pdf->page->addContent($titleFont['out']);
$pdf->page->addContent($pdf->getTextCell(
    txt: 'addTextCell() fit mode long word (hyphenated)',
    posx: 15,
    posy: 15,
    width: 180,
    valign: \Com\Tecnick\Pdf\TextVAlign::Top,
    halign: \Com\Tecnick\Pdf\TextHAlign::Left,
));

$pdf->page->addContent($baseFont['out']);

$pdf->page->addContent($pdf->getTextCell(
    txt: 'Long word scenario (overflow):',
    posx: 15,
    posy: 30,
    valign: \Com\Tecnick\Pdf\TextVAlign::Top,
    halign: \Com\Tecnick\Pdf\TextHAlign::Left,
));

$modeY = 40;

foreach ($modesL as $mode) {
    $label = $mode === \Com\Tecnick\Pdf\TextFitMode::Off ? 'fit=(disabled)' : 'fit=' . $mode->value;

    $pdf->page->addContent($pdf->getTextCell(
        txt: $label,
        posx: 15,
        posy: $modeY,
        width: 24,
        height: 6,
        valign: \Com\Tecnick\Pdf\TextVAlign::Top,
        halign: \Com\Tecnick\Pdf\TextHAlign::Right,
    ));

    // one line
    $pdf->addTextCell(
        txt: $longWord,
        pid: $pid,
        posx: 41,
        posy: $modeY,
        width: 160,
        height: 5,
        valign: \Com\Tecnick\Pdf\TextVAlign::Top,
        halign: \Com\Tecnick\Pdf\TextHAlign::Left,
        styles: $cellStyle,
        fit: $mode,
    );

    // multiple lines
    $pdf->addTextCell(
        txt: $longWord,
        pid: $pid,
        posx: 41,
        posy: $modeY + 8,
        width: 80,
        height: 10,
        valign: \Com\Tecnick\Pdf\TextVAlign::Top,
        halign: \Com\Tecnick\Pdf\TextHAlign::Left,
        styles: $cellStyle,
        fit: $mode,
    );

    $modeY += 25;
}

// ----------
// Text kept on one line, or on its explicit lines, in a fixed-size box.
// ----------

$pdf->setTexHyphenPatterns(patterns: []);

$pdf->addPage();
$pdf->page->addContent($titleFont['out']);
$pdf->page->addContent($pdf->getTextCell(
    txt: 'Font size reduced without wrapping the text',
    posx: 15,
    posy: 15,
    valign: \Com\Tecnick\Pdf\TextVAlign::Top,
    halign: \Com\Tecnick\Pdf\TextHAlign::Left,
));

$drawNote = static function (string $txt, float $posy) use ($pdf): void {
    $noteFont = $pdf->font->insert($pdf->pon, 'helvetica', '', 9);
    $pdf->page->addContent($noteFont['out']);
    $pdf->page->addContent($pdf->getTextCell(
        txt: $txt,
        posx: 15,
        posy: $posy,
        width: 180,
        valign: \Com\Tecnick\Pdf\TextVAlign::Top,
        halign: \Com\Tecnick\Pdf\TextHAlign::Left,
    ));
};

$labelWidth = 40.0;
$labelHeight = 6.0;
$labelText = 'SHIP TO: ABC WAREHOUSE DOCK 12';
$labelMixed = '收货地址：上海市浦东新区 ABC 仓库 12 号门';

$drawNote('fit=F, linespace=0. Expected: two lines, because two lines of a smaller font fit the box height.', 30);
$labelFont = $pdf->font->insert($pdf->pon, 'helvetica', '', 12);
$pdf->page->addContent($labelFont['out']);
$pdf->page->addContent($pdf->getTextCell(
    txt: $labelText,
    posx: 15,
    posy: 36,
    width: $labelWidth,
    height: $labelHeight,
    styles: $cellStyle,
    fit: \Com\Tecnick\Pdf\TextFitMode::ShrinkFont,
));

// The line spacing is part of the text height: when it is not lower than the box height,
// two lines never fit and the font size is reduced until the text fits on one line.
$drawNote('fit=F, linespace=box height. Expected: one line in each box (left, center, right, Chinese and Latin).', 50);
$labelCases = [
    ['helvetica', $labelText, \Com\Tecnick\Pdf\TextHAlign::Left],
    ['helvetica', $labelText, \Com\Tecnick\Pdf\TextHAlign::Center],
    ['helvetica', $labelText, \Com\Tecnick\Pdf\TextHAlign::Right],
    ['unifont', $labelMixed, \Com\Tecnick\Pdf\TextHAlign::Center],
];
foreach ($labelCases as $idx => [$family, $txt, $halign]) {
    $labelFont = $pdf->font->insert($pdf->pon, $family, '', 12);
    $pdf->page->addContent($labelFont['out']);
    $pdf->page->addContent($pdf->getTextCell(
        txt: $txt,
        posx: 15 + ($idx * 45),
        posy: 56,
        width: $labelWidth,
        height: $labelHeight,
        linespace: $labelHeight,
        halign: $halign,
        styles: $cellStyle,
        fit: \Com\Tecnick\Pdf\TextFitMode::ShrinkFont,
    ));
}

// A text with newlines is measured line by line. The font size is set by the widest line
// and by the height of all the lines, and the cell is drawn without a fit mode.
$drawNote('Font size from the widest line. Expected: three lines, broken only at the newlines.', 70);
$labelLines = $labelText . "\nBAY 4\nFRAGILE";
$labelHeight = 12.0;
$labelInset = 1.0; // space for the cell borders
$labelSize = 12.0;

$labelFont = $pdf->font->insert($pdf->pon, 'helvetica', '', $labelSize);
$lines = \explode("\n", $labelLines);
$maxWidth = 0.0;
foreach ($lines as $line) {
    // The returned PDF code is not added to the page: only the width is used.
    $pdf->getTextLine(txt: $line);
    $maxWidth = \max($maxWidth, $pdf->getLastBBox()['w']);
}
$textHeight = \count($lines) * $pdf->toUnit($labelFont['height']);
$labelSize *= \min(1.0, ($labelWidth - $labelInset) / $maxWidth, ($labelHeight - $labelInset) / $textHeight);

$labelFont = $pdf->font->insert($pdf->pon, 'helvetica', '', $labelSize);
$pdf->page->addContent($labelFont['out']);
$pdf->page->addContent($pdf->getTextCell(
    txt: $labelLines,
    posx: 15,
    posy: 76,
    width: $labelWidth,
    height: $labelHeight,
    styles: $cellStyle,
));

// ----------

$rawpdf = $pdf->getOutPDFString();
$pdf->renderPDF(rawpdf: $rawpdf);
