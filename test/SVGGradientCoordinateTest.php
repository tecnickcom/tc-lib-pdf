<?php

/**
 * SVGGradientCoordinateTest.php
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

namespace Test;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * SVG gradient vectors and stop offsets.
 *
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 */
class SVGGradientCoordinateTest extends TestUtil
{
    public static function setUpBeforeClass(): void
    {
        self::setUpFontsPath();
    }

    /**
     * Render a rect filled with a gradient and return the PDF document.
     *
     * @throws \Throwable
     */
    private function render(string $gradient, string $unit = 'mm'): string
    {
        $pdf = new \Com\Tecnick\Pdf\Tcpdf($unit, true, false, false);
        $page = $this->initFontAndPage($pdf);
        $svg =
            '@<svg xmlns="http://www.w3.org/2000/svg" width="120" height="60" viewBox="0 0 120 60">'
            . '<defs>'
            . $gradient
            . '</defs><rect x="10" y="10" width="90" height="40" fill="url(#g)"/></svg>';
        $pdf->page->addContent($pdf->getSetSVG($pdf->addSVG($svg, 0, 0, 120, 60, $page['height'])));

        return $pdf->getOutPDFString();
    }

    /**
     * @throws \Throwable
     */
    public function testBoundingBoxGradientNumbersAreFractions(): void
    {
        $raw = $this->render(
            '<linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
            . '<stop offset="0" stop-color="#2d6a4f"/><stop offset="1" stop-color="#1d3557"/></linearGradient>',
        );

        $this->assertStringContainsString('/Coords [0.000000 1.000000 1.000000 0.000000]', $raw);
    }

    /**
     * @throws \Throwable
     */
    public function testGradientPercentagesKeepTheirValue(): void
    {
        $raw = $this->render(
            '<linearGradient id="g" x1="25%" y1="0%" x2="62.5%" y2="0%">'
            . '<stop offset="0" stop-color="#2d6a4f"/><stop offset="1" stop-color="#f2c14e"/></linearGradient>',
        );

        $this->assertStringContainsString('/Coords [0.250000 0.000000 0.625000 0.000000]', $raw);
    }

    /**
     * @throws \Throwable
     */
    public function testUserSpaceGradientSpansItsVector(): void
    {
        $raw = $this->render(
            '<linearGradient id="g" gradientUnits="userSpaceOnUse" x1="10" y1="30" x2="100" y2="30">'
            . '<stop offset="0" stop-color="#2d6a4f"/><stop offset="1" stop-color="#bc4749"/></linearGradient>',
        );

        $this->assertStringContainsString('/Coords [0.000000 0.500000 1.000000 0.500000]', $raw);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function stopOffsetProvider(): array
    {
        return [
            'number in mm' => ['0.5', 'mm'],
            'number in pt' => ['0.5', 'pt'],
            'number in in' => ['0.5', 'in'],
            'percentage in mm' => ['50%', 'mm'],
            'percentage in pt' => ['50%', 'pt'],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[DataProvider('stopOffsetProvider')]
    public function testStopOffsetDoesNotDependOnTheDocumentUnit(string $offset, string $unit): void
    {
        $raw = $this->render(
            '<linearGradient id="g"><stop offset="0" stop-color="#2d6a4f"/>'
            . '<stop offset="'
            . $offset
            . '" stop-color="#f2e8cf"/>'
            . '<stop offset="1" stop-color="#1d3557"/></linearGradient>',
            $unit,
        );

        $this->assertStringContainsString('/Bounds [0.500000]', $raw);
    }

    /**
     * @throws \Throwable
     */
    public function testStopOffsetsAreClampedAndNotDecreasing(): void
    {
        $raw = $this->render(
            '<linearGradient id="g"><stop offset="0" stop-color="#2d6a4f"/>'
            . '<stop offset="0.6" stop-color="#f2e8cf"/><stop offset="0.3" stop-color="#bc4749"/>'
            . '<stop offset="120%" stop-color="#1d3557"/></linearGradient>',
        );

        $this->assertStringContainsString('/Bounds [0.600000 0.600000]', $raw);
    }
}
