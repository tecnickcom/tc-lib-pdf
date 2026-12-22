<?php

declare(strict_types=1);

/**
 * E101_xobject_template_content.php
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

// Adds the tcpdf tag object "stamp": a 30 x 8 mm template with the named destination
// e101-stamp at its top-left corner.
$pdf = new class(
    unit: \Com\Tecnick\Pdf\Page\Unit::Millimeter,
    isunicode: true,
    subsetfont: false,
    compress: true,
    mode: \Com\Tecnick\Pdf\PdfConformance::None,
    objEncrypt: null,
) extends \Com\Tecnick\Pdf\Tcpdf {
    protected function isAllowedHTMLTcpdfMethod(string $method): bool
    {
        return $method === 'stamp' || parent::isAllowedHTMLTcpdfMethod($method);
    }

    protected function getHTMLTcpdfTagObject(string $method, array $params): ?array
    {
        if ($method !== 'stamp') {
            return parent::getHTMLTcpdfTagObject($method, $params);
        }

        $tid = $this->newXObjectTemplate(30.0, 8.0);
        $this->addXObjectContent($tid, $this->graph->getBasicRect(0.0, 0.0, 30.0, 8.0, 'F', [
            'fillColor' => 'rgb(255,200,120)',
        ]));
        $this->setNamedDestination('e101-stamp', -1, 0.0, 0.0);
        $this->exitXObjectTemplate();

        return [
            'tid' => $tid,
            'width' => 30.0,
            'height' => 8.0,
            'display' => 'inline',
            'valign' => 'bottom',
            'halign' => '',
            'alt' => 'stamp',
        ];
    }
};

$pdf->setCreator('tc-lib-pdf');
$pdf->setAuthor('Nicola Asuni');
$pdf->setSubject('tc-lib-pdf example: 101');
$pdf->setTitle('XObject template content');
$pdf->setKeywords('TCPDF tc-lib-pdf example xobject template empty nested font html size');
$pdf->setPDFFilename('101_xobject_template_content.pdf');
$pdf->setViewerPreferences(['DisplayDocTitle' => true]);
$pdf->enableDefaultPageContent();

$setFont = static function (\Com\Tecnick\Pdf\Tcpdf $pdf, string $family, string $style, int $size): array {
    $font = $pdf->font->insert($pdf->pon, $family, $style, $size, 0.0, 1.0);
    $pdf->page->addContent($font['out']);
    return $font;
};

// Writes a text block on the page.
$note = static function (\Com\Tecnick\Pdf\Tcpdf $pdf, string $text, float $posy): void {
    $pdf->page->addContent($pdf->getTextCell(
        $text,
        15.0,
        $posy,
        180.0,
        0.0,
        drawcell: false,
        valign: \Com\Tecnick\Pdf\TextVAlign::Top,
        halign: \Com\Tecnick\Pdf\TextHAlign::Left,
    ));
};

// Returns a dashed frame.
$frame = static fn(
    \Com\Tecnick\Pdf\Tcpdf $pdf,
    float $posx,
    float $posy,
    float $width,
    float $height,
): string => $pdf->graph->getBasicRect($posx, $posy, $width, $height, 'D', [
    'lineWidth' => 0.3,
    'lineColor' => 'gray',
    'dashArray' => [2, 1],
]);

// Places a template on the current page.
$place = static function (
    \Com\Tecnick\Pdf\Tcpdf $pdf,
    string $tid,
    float $posx,
    float $posy,
    float $width = 0.0,
    float $height = 0.0,
): void {
    $pdf->page->addContent($pdf->getXObjectTemplate($tid, $posx, $posy, $width, $height));
};

$pdf->font->insert($pdf->pon, 'helvetica', '', 10, 0.0, 1.0);
$pdf->addPage();

$setFont($pdf, 'helvetica', 'B', 18);
$pdf->page->addContent($pdf->getTextCell(
    'XObject template content',
    15.0,
    15.0,
    180.0,
    0.0,
    drawcell: false,
    valign: \Com\Tecnick\Pdf\TextVAlign::Top,
    halign: \Com\Tecnick\Pdf\TextHAlign::Center,
));
$setFont($pdf, 'helvetica', '', 9);

// ---------- 1. Empty template

$note(
    $pdf,
    '1. An empty template placed inside the dashed frame. Expected: an empty frame; the document opens without'
    . ' errors in strict viewers.',
    28.0,
);
$tplEmpty = $pdf->newXObjectTemplate(50.0, 15.0);
$pdf->exitXObjectTemplate();
$pdf->page->addContent($frame($pdf, 15.0, 37.0, 50.0, 15.0));
$place($pdf, $tplEmpty, 15.0, 37.0);

// ---------- 2. Empty template inside a template

$note(
    $pdf,
    '2. A template with the text "Outer" painting an empty template. Expected: the text "Outer" inside the frame.',
    57.0,
);
$tplEmptyInner = $pdf->newXObjectTemplate(20.0, 10.0);
$pdf->exitXObjectTemplate();
$tplOuter = $pdf->newXObjectTemplate(50.0, 15.0);
$pdf->addXObjectContent(
    $tplOuter,
    $frame($pdf, 0.3, 0.3, 49.4, 14.4) . $pdf->getTextCell('Outer', 2.0, 2.0, 20.0, 10.0, drawcell: false)
        . $pdf->getXObjectTemplate($tplEmptyInner, 25.0, 2.5),
);
$pdf->exitXObjectTemplate();
$place($pdf, $tplOuter, 15.0, 63.0);

// ---------- 3. Font of the template text

$note(
    $pdf,
    '3. A template with helvetica text in a cell border, placed after the page font is set to courier bold 20.'
    . ' Expected: the text in helvetica, inside its border.',
    83.0,
);
$setFont($pdf, 'helvetica', '', 12);
$tplFont = $pdf->newXObjectTemplate(80.0, 10.0);
$pdf->addXObjectContent($tplFont, $pdf->getTextCell(
    'WWWW helvetica 12',
    0.0,
    0.0,
    50.0,
    8.0,
    valign: \Com\Tecnick\Pdf\TextVAlign::Center,
    halign: \Com\Tecnick\Pdf\TextHAlign::Left,
    styles: ['all' => ['lineWidth' => 0.3, 'lineColor' => 'black', 'dashArray' => []]],
));
$pdf->exitXObjectTemplate();
$setFont($pdf, 'courier', 'B', 20);
$place($pdf, $tplFont, 15.0, 92.0);
$setFont($pdf, 'helvetica', '', 9);

// ---------- 4. HTML inside a template

$note(
    $pdf,
    '4. A template with HTML (bold text, a courier span and a link), placed at scale 1 and at scale 0.5. Expected:'
    . ' the same text in both copies, and the link area on the link text.',
    107.0,
);
$tplHtml = $pdf->newXObjectTemplate(90.0, 20.0);
$pdf->addHTMLCell(
    '<p>HTML with <b>bold text</b>, a <span style="font-family:courier">courier span</span>'
    . ' and a <a href="https://tcpdf.org">link</a> inside a template.</p>',
    0.0,
    0.0,
    90.0,
);
$pdf->exitXObjectTemplate();
$pdf->page->addContent($frame($pdf, 15.0, 115.0, 90.0, 20.0));
$place($pdf, $tplHtml, 15.0, 115.0);
$pdf->page->addContent($frame($pdf, 115.0, 115.0, 45.0, 10.0));
$place($pdf, $tplHtml, 115.0, 115.0, 45.0);

// ---------- 5. Long HTML inside a small template

$tplLong = $pdf->newXObjectTemplate(80.0, 25.0);
$pdf->addHTMLCell(
    \str_repeat('<p>Long HTML text in a small template, clipped at the template box.</p>', 40),
    0.0,
    0.0,
    80.0,
);
$pdf->exitXObjectTemplate();
$note(
    $pdf,
    '5. Forty paragraphs of HTML in an 80 x 25 mm template. Expected: the text clipped at the frame, no page'
    . ' added (pages after the template: '
    . \count($pdf->page->getPages())
    . ').',
    140.0,
);
$pdf->page->addContent($frame($pdf, 15.0, 149.0, 80.0, 25.0));
$place($pdf, $tplLong, 15.0, 149.0);

// ---------- 6. Width of a template larger than the page region

$note(
    $pdf,
    '6. A 400 x 100 mm template with a circle, placed with the width of the page region and with a width of'
    . ' 60 mm. Expected: the aspect ratio kept (round circles), the first copy as wide as the page region.',
    180.0,
);
$tplWide = $pdf->newXObjectTemplate(400.0, 100.0);
$pdf->addXObjectContent($tplWide, $pdf->graph->getBasicRect(0.0, 0.0, 400.0, 100.0, 'F', [
    'fillColor' => 'rgb(230,230,255)',
]) . $pdf->graph->getCircle(200.0, 50.0, 45.0, 0.0, 360.0, 'D', [
    'lineWidth' => 3.0,
    'lineColor' => 'blue',
    'dashArray' => [],
]));
$pdf->exitXObjectTemplate();
$region = $pdf->page->getRegion();
$place($pdf, $tplWide, $region['RX'], 189.0, $region['RW']);
$place($pdf, $tplWide, 15.0, 245.0, 60.0);

// ---------- page 2

$pdf->addPage();
$setFont($pdf, 'helvetica', '', 9);

// ---------- 7. Vertically aligned HTML inside a template

$note(
    $pdf,
    '7. A template with a 30 mm high table cell whose content is aligned to the bottom, with a link. Expected:'
    . ' the link area on the link text at the bottom of the cell, not at its top.',
    20.0,
);
$tplAlign = $pdf->newXObjectTemplate(90.0, 35.0);
$pdf->addHTMLCell(
    '<table border="1" cellpadding="2"><tr><td height="30mm" style="vertical-align:bottom">'
    . 'Cell text aligned to the bottom, with a <a href="https://tcpdf.org">link</a>.</td></tr></table>',
    0.0,
    0.0,
    90.0,
);
$pdf->exitXObjectTemplate();
$place($pdf, $tplAlign, 15.0, 28.0);

// ---------- 8. HTML element id inside a template

$note(
    $pdf,
    '8. A template with a paragraph that has an id, placed at 200 mm. Expected: the link below jumps to the'
    . ' paragraph in the template copy, at 200 mm on this page.',
    75.0,
);
$pdf->addHTMLCell('<p><a href="#e101-target">Go to the paragraph with the id</a></p>', 15.0, 83.0, 180.0);
$tplTarget = $pdf->newXObjectTemplate(90.0, 20.0);
$pdf->addHTMLCell(
    '<p style="background-color:#ffffcc" id="e101-target">Paragraph with the id e101-target.</p>',
    0.0,
    0.0,
    90.0,
);
$pdf->exitXObjectTemplate();
$pdf->page->addContent($frame($pdf, 15.0, 200.0, 90.0, 20.0));
$place($pdf, $tplTarget, 15.0, 200.0);

// ---------- 9. Named destination of an object in a bottom-aligned table cell

$note(
    $pdf,
    '9. A 40 mm high table cell with its content aligned to the bottom and an orange object that holds a named'
    . ' destination at its top-left corner. Expected: the link below jumps to the orange box at the bottom of'
    . ' the cell, not to the top of the cell.',
    120.0,
);
$pdf->addHTMLCell('<p><a href="#e101-stamp">Go to the orange box</a></p>', 15.0, 132.0, 180.0);
$pdf->addHTMLCell(
    '<table border="1" cellpadding="2"><tr><td height="40mm" style="vertical-align:bottom">Orange box: <tcpdf data="'
    . $pdf->serializeHTMLTcpdfTag('stamp')
    . '" /></td></tr></table>',
    15.0,
    140.0,
    90.0,
);

// ---------- 10. Internal link target changed after the link is placed

$note(
    $pdf,
    '10. A template with a link to an internal link created for the top of page 1, placed here; then'
    . ' setInternalLink() moves the target to the green line below. Expected: the link jumps to the green line'
    . ' at 262 mm on this page, not to page 1.',
    226.0,
);
$label = static fn(\Com\Tecnick\Pdf\Tcpdf $pdf, string $text, float $posx, float $posy, float $width): string => (
    $pdf->color->getPdfColor('black')
    . $pdf->getTextCell(
        $text,
        $posx,
        $posy,
        $width,
        8.0,
        drawcell: false,
        valign: \Com\Tecnick\Pdf\TextVAlign::Center,
        halign: \Com\Tecnick\Pdf\TextHAlign::Left,
    )
);
$moved = $pdf->addInternalLink(0, 0.0);
$tplMoved = $pdf->newXObjectTemplate(60.0, 8.0);
$pdf->addXObjectContent($tplMoved, $pdf->graph->getBasicRect(0.0, 0.0, 60.0, 8.0, 'F', [
    'fillColor' => 'rgb(220,220,255)',
]) . $label($pdf, 'Go to the green line', 2.0, 0.0, 56.0));
$pdf->setLink(0.0, 0.0, 60.0, 8.0, $moved);
$pdf->exitXObjectTemplate();
$place($pdf, $tplMoved, 15.0, 240.0);
$pdf->page->addContent($pdf->graph->getBasicRect(15.0, 262.0, 90.0, 8.0, 'F', [
    'fillColor' => 'rgb(200,240,200)',
]) . $label($pdf, 'Green line: target of the link of case 10.', 17.0, 262.0, 86.0));
$pdf->setInternalLink($moved, -1, 262.0);

$rawpdf = $pdf->getOutPDFString();
$pdf->renderPDF(rawpdf: $rawpdf);
