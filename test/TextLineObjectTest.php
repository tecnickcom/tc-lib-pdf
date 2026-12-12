<?php

/**
 * TextLineObjectTest.php
 *
 * @category  Library
 * @package   Pdf
 * @author    Nicola Asuni <info@tecnick.com>
 * @copyright 2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license   https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link      https://github.com/tecnickcom/tc-lib-pdf
 *
 * This file is part of tc-lib-pdf software library.
 */

namespace Test;

/**
 * Text objects of single text lines with every text state operator.
 *
 * @category  Library
 * @package   Pdf
 * @author    Nicola Asuni <info@tecnick.com>
 * @copyright 2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license   https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link      https://github.com/tecnickcom/tc-lib-pdf
 */
class TextLineObjectTest extends TestUtil
{
    /**
     * @throws \Throwable
     */
    public function testTextLineObjects(): void
    {
        self::setUpFontsPath();
        $pdf = new \Com\Tecnick\Pdf\Tcpdf(unit: 'mm', compress: false);
        $pdf->addPage();
        $font = $pdf->font->insert($pdf->pon, 'freeserif', 'I', 11, 0.2, 0.9);
        $pdf->page->addContent($font['out']);

        $line = $pdf->getTextLine('Plum orbit', 12, 34, 0, 0.3, 0.5, 2, 1.5, true, true, true, true, true);
        $expected =
            'BT /F1 11.000000 Tf 4.251969 Ts 5.669291 TL 90.000000 Tz 0.200000 Tc 1.417323 Tw 2 Tr 0.850394 w'
            . " 34.015748 745.512047 Td (\x003\x00O\x00X\x00P\x00\x03\x00R\x00U\x00E\x00L\x00W) Tj"
            . " 1.000000 w 0 Tw 0 Tc 100 Tz 0 TL 0 Ts ET\n"
            . "34.015748 743.312047 41.962500 0.550000 re f\n"
            . "34.015748 749.362047 41.962500 0.550000 re f\n"
            . "34.015748 755.412047 41.962500 0.550000 re f\n";
        $this->assertSame($expected, $line);

        $pdf->font->insert($pdf->pon, 'helvetica', 'B', 9);
        $line = $pdf->getTextLine('Quiet fern', 5, 6, 60, clip: true);
        $expected =
            'BT 90.000000 Tz 0.200000 Tc 4 Tr 14.173228 824.882126 Td 144.669378 Tw (Quiet fern) Tj'
            . " 0 Tw 0 Tc 100 Tz ET\n";
        $this->assertSame($expected, $line);
    }
}
