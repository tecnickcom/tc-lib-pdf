<?php

declare(strict_types=1);

/**
 * E091_html_inline_alignment.php
 *
 * Visual inspection sheet for the horizontal alignment and the vertical position of
 * HTML lines made of several inline fragments, left-to-right and right-to-left. Each
 * case states the expected result.
 *
 * @since       2026-10-10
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
$pdf->setSubject('tc-lib-pdf example: 091');
$pdf->setTitle('HTML Inline Alignment');
$pdf->setKeywords('TCPDF tc-lib-pdf example html text-align center right justify rtl inline sub sup vertical-align');
$pdf->setPDFFilename('091_html_inline_alignment.pdf');

$selectFont = function (string $family = 'helvetica', string $style = '', float $size = 10) use ($pdf): void {
    $font = $pdf->font->insert($pdf->pon, $family, $style, $size);
    $pdf->page->addContent($font['out']);
};

// Reference geometry drawn over the cases.
$guideStyle = [
    'lineWidth' => 0.3,
    'lineCap' => 'butt',
    'lineJoin' => 'miter',
    'dashArray' => [1, 1],
    'dashPhase' => 0,
    'lineColor' => '#cc2244',
];

/**
 * Writes a note in absolute page coordinates.
 */
$note = function (string $txt, float $posx, float $posy, float $width, string $style = '', float $size = 8) use (
    $pdf,
    $selectFont,
): void {
    $selectFont('helvetica', $style, $size);
    $pdf->page->addContent($pdf->getTextCell(
        txt: $txt,
        posx: $posx,
        posy: $posy,
        width: $width,
        valign: \Com\Tecnick\Pdf\TextVAlign::Top,
        halign: \Com\Tecnick\Pdf\TextHAlign::Left,
    ));
};

/**
 * Adds a page with a title and returns the ordinate of the first case.
 */
$drawTitle = function (string $title, string $expected) use ($pdf, $note): float {
    $pdf->addPage();
    $note($title, 10, 8, 190, 'B', 12);
    $note('Expected: ' . $expected, 10, 15, 190, '', 8);

    return 26.0;
};

/**
 * Draws a case: a label, the HTML in a 60 mm box at x = 80 mm, the box frame and a
 * dashed guide on its center. Returns the ordinate of the next case.
 */
$drawCase = function (string $label, string $html, float $posy, string $family = 'helvetica') use (
    $pdf,
    $note,
    $selectFont,
    $guideStyle,
): float {
    $note($label, 10, $posy, 65);
    $selectFont($family);
    $pdf->addHTMLCell($html, 80, $posy, 60);
    $height = \max(8.0, $pdf->getLastHTMLCellEnd()['y'] - $posy);
    $pdf->page->addContent($pdf->graph->getRect(80, $posy, 60, $height, 'D', ['all' => $guideStyle]));
    $pdf->page->addContent($pdf->graph->getLine(110, $posy, 110, $posy + $height, $guideStyle));

    return $posy + $height + 6;
};

$lorem = 'Lorem ipsum dolor sit amet, <b>consectetur</b> adipiscing elit, sed do eiusmod';

// ----------
// Part 1: left-to-right lines with inline elements.
// ----------

$posy = $drawTitle(
    'Alignment of lines with inline elements',
    'centered lines are symmetric about the dashed center guide; right-aligned lines end at the right edge.',
);

$posy = $drawCase(
    'center: a line ending before an inline element',
    '<div style="text-align:center">' . $lorem . '</div>',
    $posy,
);
$posy = $drawCase(
    'right: a line ending before an inline element',
    '<div style="text-align:right">' . $lorem . '</div>',
    $posy,
);
$posy = $drawCase(
    'center: table cell with align="center"',
    '<table><tr><td align="center">Lorem ipsum dolor sit amet, <b>consectetur</b> adipiscing elit</td></tr></table>',
    $posy,
);
$posy = $drawCase(
    'center: the last line of a wrapped fragment is followed by "do" in bold',
    '<div style="text-align:center">Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed '
    . '<b>do</b> eiusmod tempor</div>',
    $posy,
);
$posy = $drawCase(
    'center: italic start, then a wrapped fragment followed by "elit" in bold',
    '<div style="text-align:center"><i>Lorem ipsum</i> dolor sit amet, consectetur adipiscing '
    . '<b>elit</b> sed do</div>',
    $posy,
);
$posy = $drawCase(
    'center: a wrapped fragment followed by a line break, then an inline element',
    '<div style="text-align:center">Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do'
    . '<br />eiusmod <b>tempor</b></div>',
    $posy,
);
$drawCase(
    'justify (reference): every line but the last fills the box',
    '<div style="text-align:justify">Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed '
    . '<b>do</b> eiusmod tempor incididunt ut labore et dolore magna aliqua</div>',
    $posy,
);

// ----------
// Part 2: right-to-left runs with inline elements.
// ----------

$posy = $drawTitle(
    'Alignment of right-to-left runs with inline elements',
    'each line follows text-align as the reference without inline elements; fragments are one space apart.',
);

$hebrew =
    "\u{05D0}\u{05D1}\u{05D2}\u{05D3} \u{05D4}\u{05D5}\u{05D6}\u{05D7} \u{05D8}\u{05D9}\u{05DA}\u{05DB} "
    . "\u{05DC}\u{05DD}\u{05DE}\u{05DF} \u{05E0}\u{05E1}\u{05E2}\u{05E3}";
$mixed = $hebrew . ' <b>' . $hebrew . '</b> ' . $hebrew;
$rtl = '<div dir="rtl" style="font-family:dejavusans;text-align:';

foreach (['center', 'left', 'right', 'justify'] as $align) {
    $posy = $drawCase(
        'Hebrew, ' . $align . ', without inline elements (reference)',
        $rtl . $align . '">' . $hebrew . ' ' . $hebrew . ' ' . $hebrew . '</div>',
        $posy,
        'dejavusans',
    );
    $posy = $drawCase(
        'Hebrew, ' . $align . ', with a bold fragment',
        $rtl . $align . '">' . $mixed . '</div>',
        $posy,
        'dejavusans',
    );
}

$drawCase(
    'Latin text in a right-to-left block, center',
    '<div dir="rtl" style="text-align:center">' . $lorem . '</div>',
    $posy,
);

// ----------
// Part 3: vertical position of sub, sup and vertical-align.
// ----------

// Solid guide on the first-line baseline.
$baselineStyle = [
    'lineWidth' => 0.2,
    'lineCap' => 'butt',
    'lineJoin' => 'miter',
    'dashArray' => [],
    'dashPhase' => 0,
    'lineColor' => '#2266cc',
];

/**
 * Draws a case like $drawCase, with a solid guide on the first-line baseline instead of
 * the center guide. The baseline is at the line top plus the ascent of the tallest font
 * on the line ($family at $size). Returns the ordinate of the next case.
 */
$drawBaselineCase = function (
    string $label,
    string $html,
    float $posy,
    string $family = 'helvetica',
    float $size = 10,
) use ($pdf, $note, $selectFont, $guideStyle, $baselineStyle): float {
    $note($label, 10, $posy, 65);
    $selectFont($family, '', $size);
    $ascent = ((float) $pdf->font->getCurrentFont()['ascent'] * 25.4) / 72;
    $selectFont($family);
    $pdf->addHTMLCell($html, 80, $posy, 60);
    $height = \max(8.0, $pdf->getLastHTMLCellEnd()['y'] - $posy);
    $pdf->page->addContent($pdf->graph->getRect(80, $posy, 60, $height, 'D', ['all' => $guideStyle]));
    $pdf->page->addContent($pdf->graph->getLine(80, $posy + $ascent, 140, $posy + $ascent, $baselineStyle));

    return $posy + $height + 6;
};

$posy = $drawTitle(
    'Vertical position of sub, sup and vertical-align',
    'text outside sub/sup sits on the blue baseline guide; every superscript in a case is raised by the same amount.',
);

$posy = $drawBaselineCase(
    'sup { font-size: 50% } (issue #336)',
    '<style>sup { font-size: 50%; }</style><div>Opening hours 9<sup>00</sup>17<sup>00</sup> daily</div>',
    $posy,
);
$posy = $drawBaselineCase(
    'sup at default size, 50%, 100% and 8pt',
    '<div>x<sup>2/3</sup> x<sup style="font-size:50%">50%</sup> x<sup style="font-size:100%">100</sup>'
    . ' x<sup style="font-size:8pt">8pt</sup> x</div>',
    $posy,
);
$posy = $drawBaselineCase(
    'sup at 150%: taller than the line font',
    '<div>x<sup style="font-size:150%">150%</sup> x<sup style="font-size:150%">150%</sup> x</div>',
    $posy,
    'helvetica',
    15,
);
$posy = $drawBaselineCase(
    'sub at default size, 50% and 100%',
    '<div>H<sub>2</sub>O CO<sub style="font-size:50%">2</sub> x<sub style="font-size:100%">100</sub> x</div>',
    $posy,
);
$posy = $drawBaselineCase(
    'nested: sup in sup, sub in sup, sup in sub',
    '<div>e<sup>x<sup>2</sup>y</sup> a<sup>i<sub>j</sub>k</sup> b<sub>m<sup>n</sup>p</sub> z</div>',
    $posy,
);
$posy = $drawBaselineCase(
    'sup { font-size: 50% } on wrapped lines',
    '<style>sup { font-size: 50%; }</style><div>Open 9<sup>00</sup>-17<sup>00</sup> Monday to Friday,'
    . ' 10<sup>00</sup>-12<sup>30</sup> on Saturday, closed on Sunday</div>',
    $posy,
);
$posy = $drawBaselineCase(
    'an image in sup',
    '<div>image<sup><img src="' . __DIR__ . '/images/200x100_GRAY.jpg" width="30" height="15"/></sup> text</div>',
    $posy,
);
$posy = $drawBaselineCase(
    'Hebrew, right-to-left, with sup and sub',
    '<div dir="rtl" style="font-family:dejavusans">'
    . "\u{05D0}\u{05D1}\u{05D2}<sup>2</sup> \u{05D3}\u{05D4}<sub>3</sub> \u{05D5}\u{05D6}\u{05D7}</div>",
    $posy,
    'dejavusans',
);
$posy = $drawBaselineCase(
    'span with vertical-align: super, sub, 0.3em and -2pt',
    '<div>a<span style="vertical-align:super">sup</span> b<span style="vertical-align:sub">sub</span>'
    . ' c<span style="vertical-align:0.3em">0.3em</span> d<span style="vertical-align:-2pt">-2pt</span></div>',
    $posy,
);
$posy = $drawBaselineCase(
    'sup { vertical-align: baseline }: on the guide',
    '<style>sup { vertical-align: baseline; }</style><div>x<sup>baseline</sup> x<sup>baseline</sup> x</div>',
    $posy,
);
$posy = $drawBaselineCase(
    'normalize.css reset: relative top/bottom',
    '<style>sub, sup { font-size: 75%; line-height: 0; position: relative; vertical-align: baseline; }'
    . ' sup { top: -0.5em; } sub { bottom: -0.25em; }</style><div>x<sup>2</sup> H<sub>2</sub>O x<sup>3</sup></div>',
    $posy,
);
$drawBaselineCase(
    'span with position: relative; top: 1mm',
    '<div>a <span style="position:relative;top:1mm">lowered by 1 mm</span> b</div>',
    $posy,
);

// =============================================================

$rawpdf = $pdf->getOutPDFString();

$pdf->renderPDF(rawpdf: $rawpdf);
