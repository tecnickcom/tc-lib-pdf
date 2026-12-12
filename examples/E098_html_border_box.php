<?php

declare(strict_types=1);

/**
 * E098_html_border_box.php
 *
 * Visual inspection sheet for the borders of HTML boxes: border styles painted inside
 * the border box, the space that borders reserve around the content, the border models
 * of tables, the border slices of a box split over two pages, and the cascade of hidden
 * sides, initial values, currentColor and the border attribute. Each case states the
 * expected result.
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
$pdf->setSubject('tc-lib-pdf example: 098');
$pdf->setTitle('HTML Border Box');
$pdf->setKeywords('TCPDF tc-lib-pdf example html css border double dashed border-collapse table');
$pdf->setPDFFilename('098_html_border_box.pdf');

$selectFont = function (string $family = 'helvetica', string $style = '', float $size = 10) use ($pdf): void {
    $font = $pdf->font->insert($pdf->pon, $family, $style, $size);
    $pdf->page->addContent($font['out']);
};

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

    return 28.0;
};

// Dashed guide drawn over the cases.
$guideStyle = [
    'lineWidth' => 0.2,
    'lineCap' => 'butt',
    'lineJoin' => 'miter',
    'dashArray' => [1, 1],
    'dashPhase' => 0,
    'lineColor' => '#cc2244',
];

/**
 * Draws a case: a label, the HTML in a cell at x = 60 mm and a dashed guide rectangle
 * $guidew wide and as high as the cell, at an inset of $inset from the cell origin.
 * Returns the ordinate of the next case.
 */
$drawCase = function (
    string $label,
    string $html,
    float $posy,
    float $guidew,
    float $inset = 0,
    float $cellw = 140,
) use ($pdf, $note, $selectFont, $guideStyle): float {
    $note($label, 10, $posy, 48);
    $selectFont();
    $pdf->addHTMLCell($html, 60, $posy, $cellw);
    $height = $pdf->getLastHTMLCellEnd()['y'] - $posy;
    $pdf->page->addContent($pdf->graph->getRect(60 + $inset, $posy + $inset, $guidew, $height - (2 * $inset), 'D', [
        'all' => $guideStyle,
    ]));

    return $posy + \max(10.0, $height) + 6;
};

// ----------
// Part 1: border styles painted inside the border box.
// ----------

$posy = $drawTitle(
    'Border styles',
    'each border lies inside the dashed guide, which marks the border box; sides of different'
    . ' colors meet on the diagonal of each corner.',
);

$swatch = 'width:62mm;padding:1mm;';
// Style and left plus right border width of each case.
$cases = [
    'solid, 1 mm' => ['border:1mm solid #2f5d50', 2.0],
    'double, 3 mm: two bands of 1 mm' => ['border:3mm double #1a5c8a', 6.0],
    'dashed, 1 mm' => ['border:1mm dashed #6a1b9a', 2.0],
    'dotted, 1 mm' => ['border:1mm dotted #8d6e63', 2.0],
    'four colors, 3 mm' => ['border-width:3mm;border-style:solid;border-color:#c62828 #2e7d32 #1565c0 #f9a825', 6.0],
    'wide top, thin sides, no bottom' => [
        'border-top:4mm solid #455a64;border-left:1mm solid #90a4ae;border-right:1mm solid #90a4ae',
        2.0,
    ],
    'translucent red over a light background' => ['border:3mm solid rgba(200,30,30,0.4);background-color:#fff3e0', 6.0],
    'double with rounded corners' => ['border:3mm double #00695c;border-radius:5mm', 6.0],
];
foreach ($cases as $label => [$style, $sides]) {
    $posy = $drawCase($label, '<div style="' . $swatch . $style . '">Swatch</div>', $posy, 64 + $sides);
}

// ----------
// Part 2: space reserved by the borders.
// ----------

/**
 * Draws a case of a box with a 2 mm border and a 1 mm padding: a label, the HTML in a
 * cell at x = 60 mm and dashed guides on the left and top edges of the content box,
 * or around the content box when its size is given. Returns the ordinate of the next
 * case.
 */
$drawInsetCase = function (string $label, string $html, float $posy, float $contentw = 0, float $contenth = 0) use (
    $pdf,
    $note,
    $selectFont,
    $guideStyle,
): float {
    $note($label, 10, $posy, 48);
    $selectFont();
    $pdf->addHTMLCell($html, 60, $posy, 140);
    $end = $pdf->getLastHTMLCellEnd()['y'];
    if ($contentw > 0) {
        $pdf->page->addContent($pdf->graph->getRect(63, $posy + 3, $contentw, $contenth, 'D', ['all' => $guideStyle]));
    } else {
        $pdf->page->addContent($pdf->graph->getLine(63, $posy, 63, $end, $guideStyle));
        $pdf->page->addContent($pdf->graph->getLine(60, $posy + 3, 200, $posy + 3, $guideStyle));
    }

    return \max($posy + 10, $end) + 6;
};

$posy = $drawTitle(
    'Space reserved by borders',
    'the text of each box starts at the crossing of the dashed guides, inset by the 2 mm border and the 1 mm'
    . ' padding; the content after each box starts below its bottom border.',
);

$box = 'border:2mm solid #37474f;padding:1mm;';
$posy = $drawInsetCase('block', '<div style="' . $box . '">Bin</div><div>after the block</div>', $posy);
$posy = $drawInsetCase(
    'inline-block',
    '<div style="display:inline-block;width:40mm;' . $box . '">Bin</div> after the box',
    $posy,
);
$posy = $drawInsetCase(
    'float',
    '<div style="float:left;width:40mm;' . $box . '">Bin</div><div style="clear:both">after the float</div>',
    $posy,
);
$posy = $drawInsetCase(
    'table cell',
    '<table cellpadding="0"><tr><td style="' . $box . '">Bin</td><td>Lid</td></tr></table><div>after the table</div>',
    $posy,
);
$posy = $drawInsetCase(
    'explicit width and height: the 50 x 20 mm content box is the dashed rectangle',
    '<div style="width:50mm;height:20mm;' . $box . '">Crate</div>',
    $posy,
    50,
    20,
);
$drawCase(
    'inline span: the border adds space on its left and right only',
    '<div>Loading <span style="border:1mm solid #ef6c00">bay four</span> is open.</div>',
    $posy,
    140,
);

// ----------
// Part 3: table border models.
// ----------

/**
 * Draws a table case: a label and the HTML in a cell at x = 60 mm. Returns the
 * ordinate of the next case.
 */
$drawTable = function (string $label, string $html, float $posy) use ($pdf, $note, $selectFont): float {
    $note($label, 10, $posy, 48);
    $selectFont();
    $pdf->addHTMLCell($html, 60, $posy, 140);

    return \max($posy + 10, $pdf->getLastHTMLCellEnd()['y']) + 6;
};

$posy = $drawTitle(
    'Table border models',
    'separate: the frame is inside the table box and every cell has its own border; collapse: adjacent cells'
    . ' share one edge, the wider edge wins and the cell content is inset by half of it; border="1": a single'
    . ' grid of thin lines.',
);

$rows =
    '<tr><td>Ledger</td><td>Bay</td><td>Weight</td></tr>'
    . '<tr><td>Oats</td><td>4</td><td>120 kg</td></tr>'
    . '<tr><td>Barley</td><td>7</td><td>85 kg</td></tr>';
$cell = 'td { border:0.5mm solid #546e7a; }';

$posy = $drawTable(
    'separate: 1.5 mm frame, 1 mm spacing',
    '<style>'
    . $cell
    . '</style><table cellpadding="2" style="border:1.5mm solid #263238;border-spacing:1mm">'
    . $rows
    . '</table>',
    $posy,
);
$posy = $drawTable(
    'collapse: 1.5 mm frame, 0.5 mm cells',
    '<style>'
    . $cell
    . '</style><table cellpadding="2" style="border-collapse:collapse;border:1.5mm solid #263238">'
    . $rows
    . '</table>',
    $posy,
);
$posy = $drawTable(
    'collapse: a 2 mm red cell edge wins over the 0.5 mm neighbours',
    '<style>'
    . $cell
    . '</style><table cellpadding="2" style="border-collapse:collapse">'
    . '<tr><td>Ledger</td><td style="border:2mm solid #c62828">Bay</td><td>Weight</td></tr>'
    . '<tr><td>Oats</td><td>4</td><td>120 kg</td></tr></table>',
    $posy,
);
$posy = $drawTable(
    'collapse: a cell spanning two columns has no edge between them',
    '<style>'
    . $cell
    . '</style><table cellpadding="2" style="border-collapse:collapse">'
    . '<tr><td colspan="2">Ledger and bay</td><td>Weight</td></tr>'
    . '<tr><td>Oats</td><td>4</td><td>120 kg</td></tr></table>',
    $posy,
);
$posy = $drawTable(
    'border="1": one line on each edge',
    '<table border="1" cellpadding="2">' . $rows . '</table>',
    $posy,
);
$posy = $drawTable(
    'border="1" with a 2 mm bottom edge on one cell',
    '<table border="1" cellpadding="2"><tr><td>Ledger</td><td style="border-bottom:2mm solid #2e7d32">Bay</td>'
    . '<td>Weight</td></tr><tr><td>Oats</td><td>4</td><td>120 kg</td></tr></table>',
    $posy,
);
$drawTable(
    'border="1" with border-collapse: separate',
    '<table border="1" cellpadding="2" style="border-collapse:separate">' . $rows . '</table>',
    $posy,
);

// ----------
// Part 4: a bordered box split over two pages.
// ----------

$posy = $drawTitle(
    'Box split over two pages',
    'the box has no bottom border on this page and no top border on the next one; both parts have the'
    . ' left and right borders.',
);

$lines = '';
for ($idx = 1; $idx <= 60; ++$idx) {
    $lines .= 'Pallet ' . $idx . ': checked in at bay ' . (($idx % 9) + 1) . '<br />';
}

$selectFont();
$pdf->addHTMLCell(
    '<div style="border:2mm solid #4e342e;padding:2mm;background-color:#efebe9">' . $lines . '</div>',
    10,
    $posy + 160,
    190,
);

// ----------
// Part 5: border cascade.
// ----------

$posy = $drawTitle(
    'Border cascade',
    'hidden edges are never painted and win over the neighbour and table edges; a border style without a'
    . ' width is medium (3px) in the text color; a width without a style draws nothing; CSS overrides the'
    . ' border attribute and applies on top of the grid of a border="1" table.',
);

$seeds =
    '<tr><td>Packet</td><td>Variety</td><td>Sown</td></tr>'
    . '<tr><td>A12</td><td>Runner bean</td><td>April</td></tr>'
    . '<tr><td>B07</td><td>Sweet pea</td><td>March</td></tr>';
$seedCell = 'td { border:0.6mm solid #37474f; }';

$posy = $drawTable(
    'collapse: border-left-style:hidden on the second column; no line between the first two columns',
    '<style>'
    . $seedCell
    . ' td.gap { border-left-style:hidden; }</style><table cellpadding="2" style="border-collapse:collapse">'
    . '<tr><td>Packet</td><td class="gap">Variety</td><td>Sown</td></tr>'
    . '<tr><td>A12</td><td class="gap">Runner bean</td><td>April</td></tr></table>',
    $posy,
);
$posy = $drawTable(
    'collapse: border-top-style:hidden on the first cell; no frame above it',
    '<table cellpadding="2" style="border-collapse:collapse;border:1mm solid #1565c0">'
    . '<tr><td style="border-top-style:hidden">Packet</td><td>Variety</td><td>Sown</td></tr>'
    . '<tr><td>A12</td><td>Runner bean</td><td>April</td></tr></table>',
    $posy,
);
$posy = $drawTable(
    'collapse: table border-style:hidden; no outer edges, the inner grid stays',
    '<style>'
    . $seedCell
    . '</style><table cellpadding="2" style="border-collapse:collapse;border-style:hidden">'
    . $seeds
    . '</table>',
    $posy,
);
$posy = $drawTable(
    'border-style:solid alone: a medium (3px) border in the text color',
    '<div style="border-style:solid;color:#00796b;padding:2mm">Seed tray, teal text and border</div>',
    $posy,
);
$posy = $drawTable(
    'border-width:1mm alone: no border',
    '<div style="border-width:1mm;padding:2mm">Seed tray without a border</div>',
    $posy,
);
$posy = $drawTable(
    'currentColor: border without a color and border-left-color:currentColor',
    '<div style="border:1mm solid;color:#8e24aa;padding:2mm;margin-bottom:2mm">Purple text, purple border</div>'
    . '<div style="border:1mm solid #c62828;border-left-color:currentColor;color:#2e7d32;padding:2mm">'
    . 'Red border with a green left side</div>',
    $posy,
);
$posy = $drawTable(
    'border="1" grid: red border-color, 3px border-left-width, 2px blue border-left',
    '<table border="1" cellpadding="2"><tr><td style="border-color:#c62828">Packet</td>'
    . '<td style="border-left-width:3px">Variety</td><td style="border-left:2px solid #1565c0">Sown</td></tr>'
    . '<tr><td>A12</td><td>Runner bean</td><td>April</td></tr></table>',
    $posy,
);
$drawTable(
    'border="1" overridden by a 1 mm green CSS frame',
    '<table border="1" cellpadding="2" style="border:1mm solid #2e7d32">' . $seeds . '</table>',
    $posy,
);

// ----------

$rawpdf = $pdf->getOutPDFString();
$pdf->renderPDF(rawpdf: $rawpdf);
