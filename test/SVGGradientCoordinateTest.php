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
    #[\Override]
    public static function setUpBeforeClass(): void
    {
        self::setUpFontsPath();
    }

    /**
     * Render a gradient and an SVG body, by default a rect filled with the
     * gradient, and return the PDF document.
     *
     * @throws \Throwable
     */
    private function render(
        string $gradient,
        string $unit = 'mm',
        string $body = '<rect x="10" y="10" width="90" height="40" fill="url(#g)"/>',
    ): string {
        $pdf = new \Com\Tecnick\Pdf\Tcpdf($unit, true, false, false);
        $page = $this->initFontAndPage($pdf);
        $svg =
            '@<svg xmlns="http://www.w3.org/2000/svg" width="120" height="60" viewBox="0 0 120 60">'
            . '<defs>'
            . $gradient
            . '</defs>'
            . $body
            . '</svg>';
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

        $this->assertStringContainsString('/Coords [0.000000 0.000000 1.000000 1.000000]', $raw);
        // the unit square maps to the box of the rect, top down
        $this->assertStringContainsString(
            "67.500000 0.000000 0.000000 -30.000000 7.500000 834.390000 cm\n/Sh1 sh",
            $raw,
        );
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

        $this->assertStringContainsString('/Coords [10.000000 30.000000 100.000000 30.000000]', $raw);
        // the SVG user space maps to the page, top down
        $this->assertStringContainsString("0.750000 0.000000 0.000000 -0.750000 0.000000 841.890000 cm\n/Sh1 sh", $raw);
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

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function gradientCoordsProvider(): array
    {
        return [
            'linear defaults' => ['<linearGradient id="g">', '0.000000 0.000000 1.000000 0.000000'],
            'linear vertical band' => [
                '<linearGradient id="g" x1="0" y1="20%" x2="0" y2="40%">',
                '0.000000 0.200000 0.000000 0.400000',
            ],
            'linear percentages outside the box' => [
                '<linearGradient id="g" x1="-50%" x2="150%">',
                '-0.500000 0.000000 1.500000 0.000000',
            ],
            'linear number and percentage' => [
                '<linearGradient id="g" x1="0" x2="50%">',
                '0.000000 0.000000 0.500000 0.000000',
            ],
            'radial defaults' => ['<radialGradient id="g">', '0.500000 0.500000 0 0.500000 0.500000 0.500000'],
            'radial focal point' => [
                '<radialGradient id="g" cx="0.6" cy="0.4" fx="0.25" fy="0.3" r="0.2">',
                '0.250000 0.300000 0 0.600000 0.400000 0.200000',
            ],
            'user space percentage of the viewport' => [
                '<linearGradient id="g" gradientUnits="userSpaceOnUse" x1="0" x2="50%">',
                '0.000000 0.000000 60.000000 0.000000',
            ],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[DataProvider('gradientCoordsProvider')]
    public function testGradientCoordinatesInTheGradientSpace(string $open, string $coords): void
    {
        $close = \str_starts_with($open, '<radial') ? '</radialGradient>' : '</linearGradient>';
        $raw = $this->render(
            $open . '<stop offset="0" stop-color="#2d6a4f"/><stop offset="1" stop-color="#1d3557"/>' . $close,
        );

        $this->assertStringContainsString('/Coords [' . $coords . ']', $raw);
    }

    /**
     * @throws \Throwable
     */
    public function testGradientTransformMovesTheGradientSpace(): void
    {
        $raw = $this->render(
            '<linearGradient id="g" x2="0" y2="1" gradientTransform="translate(0,0.25)">'
            . '<stop offset="0" stop-color="#2d6a4f"/><stop offset="1" stop-color="#1d3557"/></linearGradient>',
        );

        $this->assertStringContainsString('/Coords [0.000000 0.000000 0.000000 1.000000]', $raw);
        $this->assertStringContainsString(
            "67.500000 0.000000 0.000000 -30.000000 7.500000 826.890000 cm\n/Sh1 sh",
            $raw,
        );
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function gradientWithoutLengthProvider(): array
    {
        return [
            'linear with one point' => ['<linearGradient id="g" x1="0.3" y1="0.5" x2="0.3" y2="0.5">'],
            'radial without radius' => ['<radialGradient id="g" r="0">'],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[DataProvider('gradientWithoutLengthProvider')]
    public function testGradientWithoutLengthPaintsItsLastStop(string $open): void
    {
        $close = \str_starts_with($open, '<radial') ? '</radialGradient>' : '</linearGradient>';
        $raw = $this->render(
            $open . '<stop offset="0" stop-color="#2d6a4f"/><stop offset="1" stop-color="#1d3557"/>' . $close,
        );

        $this->assertStringContainsString('/C0 [0.113725 0.207843 0.341176] /C1 [0.113725 0.207843 0.341176]', $raw);
        $this->assertStringNotContainsString('0.176471 0.415686 0.309804', $raw);
    }

    /**
     * @throws \Throwable
     */
    public function testGradientWithASingularTransformIsNotPainted(): void
    {
        $raw = $this->render(
            '<linearGradient id="g" gradientTransform="scale(0)">'
            . '<stop offset="0" stop-color="#2d6a4f"/><stop offset="1" stop-color="#1d3557"/></linearGradient>',
        );

        $this->assertStringNotContainsString(' sh', $raw);
    }

    /**
     * @throws \Throwable
     */
    public function testGroupGradientFillIsPaintedInsideEachShapeOnly(): void
    {
        $raw = $this->render(
            '<linearGradient id="g"><stop offset="0" stop-color="#2d6a4f"/>'
            . '<stop offset="1" stop-color="#1d3557"/></linearGradient>',
            'mm',
            '<g fill="url(#g)"><rect x="10" y="10" width="40" height="40"/><circle cx="80" cy="30" r="15"/></g>',
        );

        $this->assertSame(2, \substr_count($raw, ' sh'));
        $this->assertStringContainsString(
            "30.000000 0.000000 0.000000 -30.000000 7.500000 834.390000 cm\n/Sh1 sh",
            $raw,
        );
        $this->assertStringContainsString(
            "22.500000 0.000000 0.000000 -22.500000 48.750000 830.640000 cm\n/Sh2 sh",
            $raw,
        );
    }
}
