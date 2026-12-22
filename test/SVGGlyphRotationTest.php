<?php

/**
 * SVGGlyphRotationTest.php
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

/**
 * Rotated SVG glyphs: the text rotate attribute and text along a path.
 *
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 */
class SVGGlyphRotationTest extends TestUtil
{
    #[\Override]
    public static function setUpBeforeClass(): void
    {
        self::setUpFontsPath();
    }

    /**
     * Render an SVG body on a 100 mm square and return the content stream.
     *
     * @throws \Throwable
     */
    private function render(string $body): string
    {
        $pdf = new \Com\Tecnick\Pdf\Tcpdf('mm', true, false, false);
        $this->initFont($pdf);
        $pdf->addPage();
        $svg =
            '@<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="0 0 100 100">'
            . $body
            . '</svg>';

        return $pdf->getSetSVG($pdf->addSVG($svg, 0, 0, 100, 100, 297));
    }

    /**
     * Return the glyphs drawn one by one, with the rotation matrix and the
     * origin of each, in page space.
     *
     * @return array<string, array{matrix: array<int, float>, x: float, y: float}>
     */
    private function getGlyphs(string $out): array
    {
        $glyphs = [];
        $matches = [];
        \preg_match_all(
            '/(?:([-0-9.]+) ([-0-9.]+) ([-0-9.]+) ([-0-9.]+) ([-0-9.]+) ([-0-9.]+) cm\n)?'
            . 'BT 0 Tr ([-0-9.]+) ([-0-9.]+) Td \((.)\) Tj ET/',
            $out,
            $matches,
            \PREG_SET_ORDER,
        );
        foreach ($matches as $match) {
            $num = static function (int $idx, float $def) use ($match): float {
                $val = $match[$idx] ?? '';
                return \is_numeric($val) ? (float) $val : $def;
            };
            $tdx = $num(7, 0.0);
            $tdy = $num(8, 0.0);
            $matrix = [$num(1, 1.0), $num(2, 0.0), $num(3, 0.0), $num(4, 1.0), $num(5, 0.0), $num(6, 0.0)];
            $glyphs[$match[9] ?? ''] = [
                'matrix' => $matrix,
                'x' => ($matrix[0] * $tdx) + ($matrix[2] * $tdy) + $matrix[4],
                'y' => ($matrix[1] * $tdx) + ($matrix[3] * $tdy) + $matrix[5],
            ];
        }

        return $glyphs;
    }

    /**
     * Return one glyph of a list returned by getGlyphs().
     *
     * @param array<string, array{matrix: array<int, float>, x: float, y: float}> $glyphs
     *
     * @return array{matrix: array<int, float>, x: float, y: float}
     */
    private function getGlyph(array $glyphs, string $char): array
    {
        if (!isset($glyphs[$char])) {
            $this->fail('Glyph not drawn on its own: ' . $char);
        }

        return $glyphs[$char];
    }

    /**
     * @throws \Throwable
     */
    public function testRotatedGlyphStartsAtItsAdvance(): void
    {
        $plain = $this->getGlyphs($this->render(
            '<text x="20" y="60" font-family="Helvetica" font-size="8" rotate="0 0">Pw</text>',
        ));
        $rotated = $this->getGlyphs($this->render(
            '<text x="20" y="60" font-family="Helvetica" font-size="8" rotate="0 30">Pw</text>',
        ));

        $expected = $this->getGlyph($plain, 'w');
        $actual = $this->getGlyph($rotated, 'w');
        $this->bcAssertEqualsWithDelta($expected['x'], $actual['x'], 0.001);
        $this->bcAssertEqualsWithDelta($expected['y'], $actual['y'], 0.001);
    }

    /**
     * A positive rotate value turns the glyph clockwise on the page.
     *
     * @throws \Throwable
     */
    public function testRotateAttributeTurnsGlyphsClockwise(): void
    {
        $glyphs = $this->getGlyphs($this->render(
            '<text x="20" y="60" font-family="Helvetica" font-size="8" rotate="30">K</text>',
        ));

        $matrix = \array_slice($this->getGlyph($glyphs, 'K')['matrix'], 0, 4);
        $cos = \cos(\deg2rad(30));
        $sin = \sin(\deg2rad(30));
        $this->bcAssertEqualsWithDelta([$cos, -$sin, $sin, $cos], $matrix, 0.0001);
    }

    /**
     * Text along a path drawn upwards reads from the bottom, every glyph on
     * the path.
     *
     * @throws \Throwable
     */
    public function testTextPathGlyphsFollowAnUpwardPath(): void
    {
        $start = $this->getGlyphs($this->render('<text x="50" y="90" font-family="Helvetica" font-size="8">L</text>'));
        $glyphs = $this->getGlyphs($this->render(
            '<defs><path id="up" d="M50,90 L50,10"/></defs>'
            . '<text font-family="Helvetica" font-size="8"><textPath href="#up">Lift</textPath></text>',
        ));

        $this->assertSame(['L', 'i', 'f', 't'], \array_keys($glyphs));
        $origin = $this->getGlyph($start, 'L');
        $prevy = $origin['y'] - 1.0;
        foreach ($glyphs as $glyph) {
            $this->bcAssertEqualsWithDelta([0.0, 1.0, -1.0, 0.0], \array_slice($glyph['matrix'], 0, 4), 0.0001);
            $this->bcAssertEqualsWithDelta($origin['x'], $glyph['x'], 0.001);
            $this->assertGreaterThan($prevy, $glyph['y']);
            $prevy = $glyph['y'];
        }

        $this->bcAssertEqualsWithDelta($origin['y'], $this->getGlyph($glyphs, 'L')['y'], 0.001);
    }
}
