<?php

/**
 * TextLineBBoxTest.php
 *
 * @since       2002-08-03
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 *
 * This file is part of tc-lib-pdf software library.
 */

namespace Test;

use Com\Tecnick\Pdf\Tcpdf;

/**
 * Line bounding boxes recorded by outTextLines().
 *
 * @since       2026-12-05
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 */
class TextLineBBoxTest extends TestUtil
{
    /**
     * Write a wrapping text cell 40 mm wide and return the recorded line boxes.
     *
     * @return list<array{x: float, y: float, w: float, h: float}>
     *
     * @throws \Throwable
     */
    private function getLineBBoxes(
        string $font,
        float $wordspacing,
        string $txt = 'aa bb cc ddddddddddddddddddddddd',
        string $halign = 'L',
    ): array {
        self::setUpFontsPath();
        $pdf = new Tcpdf('mm', true, false, false);
        $pdf->font->insert($pdf->pon, $font, '', 10);
        $pdf->addPage();
        $this->setObjectProperty($pdf, 'textLineBBoxes', []);
        $pdf->getTextCell($txt, 10, 10, 40, 0, 0, 0, 'T', $halign, null, [], 0, $wordspacing);

        /** @var list<array{x: float, y: float, w: float, h: float}> $boxes */
        $boxes = $this->getObjectProperty($pdf, 'textLineBBoxes');
        $this->assertNotEmpty($boxes);

        return $boxes;
    }

    /**
     * @return array<string, array{string}>
     */
    public static function fontProvider(): array
    {
        return [
            'composite font' => ['freesans'],
            'byte font' => ['helvetica'],
        ];
    }

    /**
     * The width of a line written with word spacing includes the spacing of its
     * two inner spaces; the lines after the first are unchanged or justified.
     *
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('fontProvider')]
    public function testLineWidthIncludesTheWordSpacing(string $font): void
    {
        $plain = $this->getLineBBoxes($font, 0.0);
        $spaced = $this->getLineBBoxes($font, 2.0);

        $this->assertCount(3, $plain);
        $this->assertCount(3, $spaced);
        $this->assertEqualsWithDelta(($plain[0]['w'] ?? 0.0) + 4.0, $spaced[0]['w'] ?? 0.0, 0.0001);
        $this->assertEqualsWithDelta($plain[0]['x'] ?? 0.0, $spaced[0]['x'] ?? 1.0, 0.0001);
        $this->assertEqualsWithDelta(40.0, $spaced[1]['w'] ?? 0.0, 0.0001);
        $this->assertEqualsWithDelta($plain[2]['w'] ?? 0.0, $spaced[2]['w'] ?? 1.0, 0.0001);
    }

    /**
     * A right-aligned or centred line written with word spacing is placed with its
     * drawn width: it ends at the right edge of the cell, or has equal margins.
     *
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('fontProvider')]
    public function testAlignedLineWithWordSpacingUsesTheDrawnWidth(string $font): void
    {
        $right = $this->getLineBBoxes($font, 2.0, 'aa bb cc', 'R');
        $this->assertCount(1, $right);
        $this->assertEqualsWithDelta(50.0, ($right[0]['x'] ?? 0.0) + ($right[0]['w'] ?? 0.0), 0.0001);

        $center = $this->getLineBBoxes($font, 2.0, 'aa bb cc', 'C');
        $this->assertCount(1, $center);
        $this->assertEqualsWithDelta(
            ($center[0]['x'] ?? 0.0) - 10.0,
            50.0 - ($center[0]['x'] ?? 0.0) - ($center[0]['w'] ?? 0.0),
            0.0001,
        );
    }
}
