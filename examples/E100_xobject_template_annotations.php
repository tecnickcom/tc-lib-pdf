<?php

declare(strict_types=1);

/**
 * E100_xobject_template_annotations.php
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

$pdf = new \Com\Tecnick\Pdf\Tcpdf(
    unit: \Com\Tecnick\Pdf\Page\Unit::Millimeter,
    isunicode: true,
    subsetfont: false,
    compress: true,
    mode: \Com\Tecnick\Pdf\PdfConformance::None,
    objEncrypt: null,
);

$pdf->setCreator('tc-lib-pdf');
$pdf->setAuthor('Nicola Asuni');
$pdf->setSubject('tc-lib-pdf example: 100');
$pdf->setTitle('XObject template annotations');
$pdf->setKeywords('TCPDF tc-lib-pdf example xobject template annotation link form field radio');
$pdf->setPDFFilename('100_xobject_template_annotations.pdf');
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

// Returns the content of a labelled box drawn in a template.
$box = static function (
    \Com\Tecnick\Pdf\Tcpdf $pdf,
    string $label,
    float $posx,
    float $posy,
    float $width,
    float $height,
    string $color,
): string {
    $fill = $pdf->graph->getBasicRect($posx, $posy, $width, $height, 'F', ['fillColor' => $color]);
    $text = $pdf->getTextCell(
        $label,
        $posx,
        $posy,
        $width,
        $height,
        drawcell: false,
        valign: \Com\Tecnick\Pdf\TextVAlign::Center,
        halign: \Com\Tecnick\Pdf\TextHAlign::Center,
    );

    return $fill . $pdf->color->getPdfColor('black') . $text;
};

// Adds a link annotation with a visible border.
$link = static fn(
    \Com\Tecnick\Pdf\Tcpdf $pdf,
    float $posx,
    float $posy,
    float $width,
    float $height,
    string $target,
    string $color,
): int => $pdf->setAnnotation($posx, $posy, $width, $height, $target, [
    'subtype' => 'Link',
    'bs' => ['w' => 1, 's' => 'S'],
    'c' => $color,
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
    'XObject template annotations',
    15.0,
    15.0,
    180.0,
    0.0,
    drawcell: false,
    valign: \Com\Tecnick\Pdf\TextVAlign::Top,
    halign: \Com\Tecnick\Pdf\TextHAlign::Center,
));
$setFont($pdf, 'helvetica', '', 9);

// ---------- 1. Link and text note, placed at scale 1, at scale 1.5 and on page 2

$note(
    $pdf,
    '1. A template with a link (red border) over the "Link" box and a text note. Placed at scale 1, at scale 1.5'
    . ' and on page 2. Expected: in each copy the red border covers the "Link" box and the note icon sits on'
    . ' the yellow box.',
    28.0,
);
$tplLink = $pdf->newXObjectTemplate(60.0, 20.0);
$pdf->addXObjectContent(
    $tplLink,
    $box($pdf, 'Link', 0.0, 0.0, 40.0, 20.0, 'rgb(255,220,220)')
        . $box($pdf, 'Note', 45.0, 5.0, 10.0, 10.0, 'rgb(255,255,160)'),
);
$link($pdf, 0.0, 0.0, 40.0, 20.0, 'https://tcpdf.org', 'red');
$pdf->setAnnotation(45.0, 5.0, 10.0, 10.0, 'Note inside the template', [
    'subtype' => 'Text',
    'name' => 'Comment',
]);
$pdf->exitXObjectTemplate();
$place($pdf, $tplLink, 15.0, 40.0);
$place($pdf, $tplLink, 95.0, 40.0, 90.0);

// ---------- 2. Links partly and fully outside the template box

$note(
    $pdf,
    '2. A 60 x 20 mm template (dashed frame) with one link crossing its bottom right corner and one link outside'
    . ' it. Expected: one red border, clipped at the frame; nothing outside the frame.',
    75.0,
);
$tplClip = $pdf->newXObjectTemplate(60.0, 20.0);
$pdf->addXObjectContent($tplClip, $pdf->graph->getBasicRect(0.25, 0.25, 59.5, 19.5, 'D', [
    'lineWidth' => 0.5,
    'lineColor' => 'black',
    'dashArray' => [2, 1],
]));
$link($pdf, 45.0, 10.0, 30.0, 15.0, 'https://tcpdf.org/partial', 'red');
$link($pdf, 65.0, 0.0, 10.0, 5.0, 'https://tcpdf.org/outside', 'red');
$pdf->exitXObjectTemplate();
$place($pdf, $tplClip, 15.0, 87.0);

// ---------- 3. Internal link

$note($pdf, '3. A template with an internal link (blue border) to page 2. Expected: the link opens page 2.', 113.0);
$destination = $pdf->addInternalLink(1, 20.0);
$tplInternal = $pdf->newXObjectTemplate(60.0, 10.0);
$pdf->addXObjectContent($tplInternal, $box($pdf, 'Go to page 2', 0.0, 0.0, 60.0, 10.0, 'rgb(220,220,255)'));
$link($pdf, 0.0, 0.0, 60.0, 10.0, $destination, 'blue');
$pdf->exitXObjectTemplate();
$place($pdf, $tplInternal, 15.0, 120.0);

// ---------- 4. Template inside a template

$note(
    $pdf,
    '4. An outer template (green link) painting an inner template (blue link), placed at scale 1 and at scale 1.25.'
    . ' Expected: in each copy the green border covers the "Outer" box and the blue border the "Inner" box.',
    136.0,
);
$tplInner = $pdf->newXObjectTemplate(30.0, 12.0);
$pdf->addXObjectContent($tplInner, $box($pdf, 'Inner', 0.0, 0.0, 30.0, 12.0, 'rgb(220,220,255)'));
$link($pdf, 0.0, 0.0, 30.0, 12.0, 'https://tcpdf.org/inner', 'blue');
$pdf->exitXObjectTemplate();
$tplOuter = $pdf->newXObjectTemplate(70.0, 20.0);
$pdf->addXObjectContent(
    $tplOuter,
    $box($pdf, 'Outer', 0.0, 0.0, 30.0, 20.0, 'rgb(220,255,220)') . $pdf->getXObjectTemplate($tplInner, 36.0, 4.0),
);
$link($pdf, 0.0, 0.0, 30.0, 20.0, 'https://tcpdf.org/outer', 'green');
$pdf->exitXObjectTemplate();
$place($pdf, $tplOuter, 15.0, 148.0);
$place($pdf, $tplOuter, 95.0, 148.0, 87.5);

// ---------- 5. Form fields inside a template

$note(
    $pdf,
    '5. A template with a text field (gray frame) and a button, placed twice. Expected: the text field inside the'
    . ' gray frame and the button next to it; text typed in one field shows in both, as they are one field;'
    . ' the line below stays on this page at 205 mm.',
    177.0,
);
$tplFields = $pdf->newXObjectTemplate(90.0, 10.0);
$pdf->addXObjectContent($tplFields, $pdf->graph->getBasicRect(0.0, 2.0, 50.0, 6.0, 'D', [
    'lineWidth' => 0.3,
    'lineColor' => 'gray',
]));
$pdf->addFFText('tpl_name', 0.0, 2.0, 50.0, 6.0);
$pdf->addFFButton('tpl_send', 55.0, 2.0, 30.0, 6.0, 'Send', 'https://tcpdf.org');
$pdf->exitXObjectTemplate();
$place($pdf, $tplFields, 15.0, 188.0);
$place($pdf, $tplFields, 105.0, 188.0);
$note($pdf, 'This line is drawn at 205 mm on page 1.', 205.0);

// ---------- 6. Radio group inside a template placed twice

$note(
    $pdf,
    '6. A template with the radio buttons A (checked) and B of the group "choice", placed twice. Expected: four'
    . ' radio buttons of one group, A checked in both copies; selecting A or B in one copy selects it in both.',
    215.0,
);
$tplRadio = $pdf->newXObjectTemplate(40.0, 8.0);
$pdf->addXObjectContent(
    $tplRadio,
    $pdf->getTextCell('A', 8.0, 1.0, 6.0, 6.0, drawcell: false)
        . $pdf->getTextCell('B', 28.0, 1.0, 6.0, 6.0, drawcell: false),
);
$pdf->addFFRadioButton('choice', 1.0, 1.0, 6.0, 'A', true);
$pdf->addFFRadioButton('choice', 21.0, 1.0, 6.0, 'B', false);
$pdf->exitXObjectTemplate();
$place($pdf, $tplRadio, 15.0, 227.0);
$place($pdf, $tplRadio, 95.0, 227.0);

// ---------- page 2

$pdf->addPage();
$setFont($pdf, 'helvetica', '', 9);
$note($pdf, 'Page 2: the template of case 1 placed at scale 1 (target of the internal link of case 3).', 20.0);
$place($pdf, $tplLink, 15.0, 30.0);

// ---------- 7. Button inside a template placed at two scales

$note(
    $pdf,
    '7. A template with a 40 x 8 mm button "Scaled", placed at scale 1 and at scale 1.5. Expected: the button face'
    . ' and its caption fill the button area in both copies, 1.5 times larger in the second copy.',
    60.0,
);
$tplScaled = $pdf->newXObjectTemplate(40.0, 8.0);
$pdf->addFFButton('tpl_scaled', 0.0, 0.0, 40.0, 8.0, 'Scaled', "app.alert('Scaled button');");
$pdf->exitXObjectTemplate();
$place($pdf, $tplScaled, 15.0, 72.0);
$place($pdf, $tplScaled, 65.0, 72.0, 60.0);

// ---------- 8. Check boxes sharing a field name

$note(
    $pdf,
    '8. Two check boxes named "lamp" with the export value "amber": the first added unchecked, the second'
    . ' checked. Expected: both checked, as they are one field with one on state; clicking either one toggles'
    . ' both.',
    95.0,
);
$pdf->page->addAnnotRef($pdf->addFFCheckBox('lamp', 15.0, 107.0, 5.0, 'amber', false));
$pdf->page->addAnnotRef($pdf->addFFCheckBox('lamp', 35.0, 107.0, 5.0, 'amber', true));

// ---------- 9. HTML check boxes sharing a name

$note(
    $pdf,
    '9. HTML check boxes: "olive" and "basil" (checked) with the name "topping", and "chive" with the name'
    . ' "topping_2". Expected: three separate fields (topping, topping_2 and topping_2_2), only "basil" checked;'
    . ' each one toggles on its own.',
    120.0,
);
$pdf->addHTMLCell(
    '<p><input type="checkbox" name="topping" value="olive" /> olive'
    . ' <input type="checkbox" name="topping" value="basil" checked="checked" /> basil'
    . ' <input type="checkbox" name="topping_2" value="chive" /> chive</p>',
    15.0,
    132.0,
    180.0,
);

// ---------- 10. Button crossing the edges of a template

$note(
    $pdf,
    '10. A 60 x 20 mm template (dashed frame) with a 30 x 10 mm button "Clipped edge" that starts 10 mm left of'
    . ' the frame and ends 2 mm below it. Expected: only the part of the button inside the frame, with the right'
    . ' end of the caption; the button is not squeezed into the frame.',
    145.0,
);
$tplEdge = $pdf->newXObjectTemplate(60.0, 20.0);
$pdf->addXObjectContent($tplEdge, $pdf->graph->getBasicRect(0.25, 0.25, 59.5, 19.5, 'D', [
    'lineWidth' => 0.5,
    'lineColor' => 'black',
    'dashArray' => [2, 1],
]));
$pdf->addFFButton('tpl_edge', -10.0, 12.0, 30.0, 10.0, 'Clipped edge', "app.alert('Clipped button');");
$pdf->exitXObjectTemplate();
$place($pdf, $tplEdge, 25.0, 157.0);

// ---------- 11. HTML radio buttons without a value

$note(
    $pdf,
    '11. Three HTML radio buttons of the group "lane" with no value attribute. Expected: selecting one clears the'
    . ' others (they are not copies of one button, so they do not turn on together).',
    185.0,
);
$pdf->addHTMLCell(
    '<p><input type="radio" name="lane" /> left <input type="radio" name="lane" /> middle'
    . ' <input type="radio" name="lane" /> right</p>',
    15.0,
    195.0,
    180.0,
);

// ---------- 12. Check boxes sharing a name with different export values

$note(
    $pdf,
    '12. Two check boxes named "mood": "calm" unchecked and "brisk" checked. Expected: only "brisk" checked;'
    . ' checking "calm" clears "brisk", as the field holds one value.',
    205.0,
);
$pdf->page->addAnnotRef($pdf->addFFCheckBox('mood', 15.0, 213.0, 5.0, 'calm', false));
$pdf->page->addContent($pdf->getTextCell(
    'calm',
    22.0,
    213.0,
    20.0,
    5.0,
    drawcell: false,
    halign: \Com\Tecnick\Pdf\TextHAlign::Left,
));
$pdf->page->addAnnotRef($pdf->addFFCheckBox('mood', 45.0, 213.0, 5.0, 'brisk', true));
$pdf->page->addContent($pdf->getTextCell(
    'brisk',
    52.0,
    213.0,
    20.0,
    5.0,
    drawcell: false,
    halign: \Com\Tecnick\Pdf\TextHAlign::Left,
));

$rawpdf = $pdf->getOutPDFString();
$pdf->renderPDF(rawpdf: $rawpdf);
